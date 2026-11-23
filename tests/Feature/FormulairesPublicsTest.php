<?php

namespace Tests\Feature;

use App\Models\Candidature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FormulairesPublicsTest extends TestCase
{
    use RefreshDatabase;

    private function candidature(array $surcharge = []): array
    {
        return array_merge([
            'nom' => 'Houndji',
            'prenom' => 'Koffi',
            'email' => 'koffi@example.com',
            'diplome_obtenu' => 'Master en économie',
            'etablissement_origine' => 'UAC',
            'specialite_souhaitee' => 'Économie du développement',
        ], $surcharge);
    }

    private function contact(): array
    {
        return [
            'nom' => 'Alice',
            'email' => 'alice@example.com',
            'sujet' => 'Question',
            'message' => 'Bonjour, ceci est un message suffisamment long.',
        ];
    }

    public function test_candidature_valide_est_enregistree(): void
    {
        $this->post(route('admission.soumettre'), $this->candidature())
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('candidatures', [
            'email' => 'koffi@example.com',
            'annee_candidature' => date('Y'),
        ]);
    }

    public function test_candidature_email_deja_utilise_est_refusee(): void
    {
        $this->post(route('admission.soumettre'), $this->candidature());
        $this->post(route('admission.soumettre'), $this->candidature())->assertSessionHasErrors('email');

        $this->assertSame(1, Candidature::count());
    }

    public function test_candidature_champs_obligatoires(): void
    {
        $this->post(route('admission.soumettre'), [])
            ->assertSessionHasErrors(['nom', 'prenom', 'email', 'diplome_obtenu', 'etablissement_origine', 'specialite_souhaitee']);

        $this->assertSame(0, Candidature::count());
    }

    public function test_contact_valide_envoie_le_mail(): void
    {
        Mail::shouldReceive('raw')->once();

        $this->post(route('contact.envoyer'), $this->contact())
            ->assertSessionHas('success')
            ->assertSessionMissing('error');
    }

    public function test_contact_echec_mail_est_loggue_et_signale(): void
    {
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('SMTP indisponible'));
        Log::shouldReceive('error')->once()->withArgs(fn ($m) => str_contains($m, 'SMTP indisponible'));

        $this->post(route('contact.envoyer'), $this->contact())
            ->assertSessionHas('error')
            ->assertSessionMissing('success');
    }

    public function test_contact_validation(): void
    {
        $this->post(route('contact.envoyer'), ['message' => 'court'])
            ->assertSessionHasErrors(['nom', 'email', 'sujet', 'message']);
    }
}
