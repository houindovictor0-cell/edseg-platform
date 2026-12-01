<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class UserSeeder extends Seeder
{
    /**
     * Compte administrateur initial. Aucun mot de passe n'est écrit dans le code :
     * il vient de ADMIN_PASSWORD, sinon il est tiré au hasard et affiché une seule fois.
     * Un compte existant n'est jamais modifié.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $email = 'ecoledoctoraleseguac@gmail.com';

        if (User::where('email', $email)->exists()) {
            return;
        }

        $motDePasse = env('ADMIN_PASSWORD') ?: Str::password(20);

        $admin = User::create([
            'name' => 'Pr. Cossi Emmanuel HOUNKOU',
            'email' => $email,
            'password' => Hash::make($motDePasse),
            'email_verified_at' => now(),
            'is_approved' => true,
            'approved_at' => now(),
        ]);
        $admin->assignRole('admin');

        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Compte {$email} créé. Mot de passe (notez-le, il ne sera plus affiché) : {$motDePasse}");
        }
    }
}
