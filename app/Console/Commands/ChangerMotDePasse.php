<?php

namespace App\Console\Commands;

use App\Helpers\Logger;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ChangerMotDePasse extends Command
{
    protected $signature = 'edseg:mot-de-passe {email : Adresse e-mail du compte administrateur}';

    protected $description = 'Change le mot de passe d\'un compte (saisie masquée) et ferme ses sessions « se souvenir de moi »';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Aucun compte avec cette adresse.');

            return self::FAILURE;
        }

        $motDePasse = (string) $this->secret('Nouveau mot de passe (12 caractères minimum)');

        if (mb_strlen($motDePasse) < 12) {
            $this->error('Le mot de passe doit contenir au moins 12 caractères.');

            return self::FAILURE;
        }

        if ($motDePasse !== (string) $this->secret('Confirmez le mot de passe')) {
            $this->error('Les deux saisies sont différentes.');

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => Hash::make($motDePasse),
            'remember_token' => Str::random(60),
        ])->save();

        Logger::log("Mot de passe modifié — {$user->name}", 'User', $user->id);

        $this->info('Mot de passe modifié.');

        return self::SUCCESS;
    }
}
