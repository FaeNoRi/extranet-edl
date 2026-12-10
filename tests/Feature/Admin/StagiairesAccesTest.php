<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\SessionFormation;
use App\Models\User;
use App\Notifications\PasswordSetupLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Retours de test (décembre 2026, lot 2) : ajout manuel d'un stagiaire à une session
 * et envoi du lien d'accès déclenché par l'administrateur, jamais automatiquement.
 */
class StagiairesAccesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_ajout_manuel_d_un_stagiaire_fpc(): void
    {
        $session = SessionFormation::factory()->fpc()->create();

        $this->post(route('admin.sessions.stagiaires.store', $session), [
            'nom' => 'martin', 'prenom' => 'léa', 'email' => 'lea.martin@example.test',
        ])->assertRedirect()->assertSessionHas('succes');

        $stagiaire = $session->stagiaires()->sole();
        $this->assertSame('MARTIN', $stagiaire->nom);
        $this->assertSame('Léa', $stagiaire->prenom);
        $this->assertSame(Role::StagiaireFpc, $stagiaire->role);
        $this->assertSame('lea.martin', $stagiaire->login);
        $this->assertNull($stagiaire->acces_envoye_at);
        Notification::assertNothingSent();
    }

    public function test_ajout_a_une_session_op_et_sans_email(): void
    {
        $session = SessionFormation::factory()->op()->create();

        $this->post(route('admin.sessions.stagiaires.store', $session), ['nom' => 'Durand', 'prenom' => 'Tom'])
            ->assertSessionHasNoErrors();

        $stagiaire = $session->stagiaires()->sole();
        $this->assertSame(Role::StagiaireOp, $stagiaire->role);
        $this->assertSame('', $stagiaire->email);
    }

    public function test_un_meme_stagiaire_n_est_pas_ajoute_deux_fois(): void
    {
        $session = SessionFormation::factory()->fpc()->create();
        $this->post(route('admin.sessions.stagiaires.store', $session), ['nom' => 'Martin', 'prenom' => 'Léa']);

        $this->post(route('admin.sessions.stagiaires.store', $session), ['nom' => 'MARTIN', 'prenom' => 'Lea'])
            ->assertSessionHasErrors('nom');

        $this->assertSame(1, $session->stagiaires()->count());
    }

    public function test_un_formateur_ne_peut_pas_ajouter_de_stagiaire(): void
    {
        $session = SessionFormation::factory()->fpc()->create();
        $this->actingAs(User::factory()->formateur()->create());

        $this->post(route('admin.sessions.stagiaires.store', $session), ['nom' => 'Martin', 'prenom' => 'Léa'])
            ->assertForbidden();
    }

    public function test_envoi_bloque_tant_que_le_verrou_est_ferme(): void
    {
        $stagiaire = $this->stagiaireDans(SessionFormation::factory()->fpc()->create());

        $this->post(route('admin.stagiaires.envoyer-acces', $stagiaire))->assertSessionHas('erreur');

        Notification::assertNothingSent();
        $this->assertNull($stagiaire->fresh()->acces_envoye_at);
    }

    public function test_envoi_individuel_puis_renvoi(): void
    {
        config(['edl.envois.stagiaires' => true]);
        $stagiaire = $this->stagiaireDans(SessionFormation::factory()->fpc()->create());

        $this->post(route('admin.stagiaires.envoyer-acces', $stagiaire))->assertSessionHas('succes');

        Notification::assertSentTo($stagiaire, PasswordSetupLink::class, fn ($n) => $n->nouveauCompte === true);
        $this->assertNotNull($stagiaire->fresh()->acces_envoye_at);
        $this->assertTrue(Activity::where('log_name', 'Accès')->where('subject_id', $stagiaire->id)
            ->where('causer_id', $this->admin->id)->exists());

        // Un renvoi est formulé comme une réinitialisation, pas comme une création de compte.
        $this->post(route('admin.stagiaires.envoyer-acces', $stagiaire->fresh()));
        Notification::assertSentTo($stagiaire, PasswordSetupLink::class, fn ($n) => $n->nouveauCompte === false);
    }

    public function test_envoi_impossible_sans_email(): void
    {
        config(['edl.envois.stagiaires' => true]);
        $stagiaire = $this->stagiaireDans(SessionFormation::factory()->fpc()->create(), ['email' => '']);

        $this->post(route('admin.stagiaires.envoyer-acces', $stagiaire))->assertSessionHas('erreur');

        Notification::assertNothingSent();
    }

    public function test_le_bouton_d_envoi_ne_vise_que_les_stagiaires(): void
    {
        config(['edl.envois.stagiaires' => true]);

        $this->post(route('admin.stagiaires.envoyer-acces', User::factory()->formateur()->create()))->assertNotFound();
    }

    public function test_envoi_aux_stagiaires_d_une_session_qui_ne_l_ont_pas_recu(): void
    {
        config(['edl.envois.stagiaires' => true]);
        $session = SessionFormation::factory()->op()->create();
        $aEnvoyer = $this->stagiaireDans($session);
        $dejaRecu = $this->stagiaireDans($session, ['acces_envoye_at' => now()->subDay()]);
        $disparu = $this->stagiaireDans($session);
        $session->stagiaires()->updateExistingPivot($disparu->id, ['disparu_import_at' => now()]);
        $sansEmail = $this->stagiaireDans($session, ['email' => '']);
        $autreSession = $this->stagiaireDans(SessionFormation::factory()->op()->create());

        $this->post(route('admin.sessions.envoyer-acces', $session))
            ->assertSessionHas('succes', fn ($m) => str_contains($m, '1 stagiaire(s)') && str_contains($m, 'sans adresse e-mail'));

        Notification::assertSentTo($aEnvoyer, PasswordSetupLink::class);
        Notification::assertNotSentTo([$dejaRecu, $disparu, $sansEmail, $autreSession], PasswordSetupLink::class);

        // Deuxième clic : plus personne à qui envoyer.
        $this->post(route('admin.sessions.envoyer-acces', $session))->assertSessionHas('erreur');
        Notification::assertSentToTimes($aEnvoyer, PasswordSetupLink::class, 1);
    }

    public function test_fiche_de_session_avec_verrou_ferme(): void
    {
        $session = SessionFormation::factory()->fpc()->create();
        $this->stagiaireDans($session);

        $this->get(route('admin.sessions.show', $session))
            ->assertOk()
            ->assertSee('Ajouter un stagiaire')
            ->assertSee('Envoyer les accès (1)')
            ->assertSee('Envois aux stagiaires bloqués')
            ->assertSee('pas encore envoyé');
    }

    public function test_fiche_de_session_avec_verrou_ouvert(): void
    {
        config(['edl.envois.stagiaires' => true]);
        $session = SessionFormation::factory()->fpc()->create();
        $this->stagiaireDans($session, ['acces_envoye_at' => '2026-12-01 10:00:00']);

        $this->get(route('admin.sessions.show', $session))
            ->assertOk()
            ->assertSee('envoyé le 01/12/2026')
            ->assertSee('Renvoyer l&#039;accès', false)
            ->assertDontSee('Envoyer les accès (')
            ->assertDontSee('Envois aux stagiaires bloqués');
    }

    public function test_l_ecran_d_import_annonce_l_absence_d_envoi(): void
    {
        $this->get(route('admin.imports.index'))->assertOk();
        $this->assertStringNotContainsString('envoyer_acces', file_get_contents(resource_path('views/admin/imports/show.blade.php')));
    }

    /** @param array<string, mixed> $attributs */
    private function stagiaireDans(SessionFormation $session, array $attributs = []): User
    {
        $role = $session->isFpc() ? 'stagiaireFpc' : 'stagiaireOp';
        $stagiaire = User::factory()->{$role}()->create($attributs + ['email' => fake()->unique()->safeEmail()]);
        if (array_key_exists('acces_envoye_at', $attributs)) {
            $stagiaire->forceFill(['acces_envoye_at' => $attributs['acces_envoye_at']])->save();
        }
        $session->stagiaires()->attach($stagiaire->id);

        return $stagiaire;
    }
}
