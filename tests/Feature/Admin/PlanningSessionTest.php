<?php

namespace Tests\Feature\Admin;

use App\Models\SessionFormation;
use App\Models\User;
use App\Services\Gescof\GescofImporter;
use App\Services\PlanningSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Planning des sessions (retours de test, lot 1) : dates générées d'après le jour
 * cité dans l'intitulé, dates ajoutées à la main qui restent actives, dates du
 * formulaire de session reportées dans le planning.
 */
class PlanningSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-08 10:00:00'); // un mardi
        $this->actingAs(User::factory()->admin()->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array<string, array{string, list<int>}> */
    public static function intitules(): array
    {
        return [
            'mercredi' => ['Anglais : Session enfants 12/13 ans - Mercredi 14h à 15h', [3]],
            'samedi' => ['Anglais : Session enfants 4/5 ans - Samedi 9h à 9h45', [6]],
            'pluriel et majuscules' => ['ANGLAIS ADULTES - LES MERCREDIS', [3]],
            'deux jours' => ['Espagnol - Lundi et Jeudi 18h', [1, 4]],
            'aucun jour' => ['Formation professionnelle Anglais CLOE', []],
            'mot qui contient un jour' => ['Atelier Lundigras', []],
        ];
    }

    /** @param list<int> $attendus */
    #[DataProvider('intitules')]
    public function test_jours_reperes_dans_l_intitule(string $intitule, array $attendus): void
    {
        $this->assertSame($attendus, app(PlanningSessionService::class)->joursDepuisIntitule($intitule));
    }

    public function test_fin_de_l_annee_scolaire(): void
    {
        $planning = app(PlanningSessionService::class);

        $this->assertSame('2027-07-13', $planning->finAnneeScolaire(Carbon::parse('2026-12-08'))->toDateString());
        $this->assertSame('2027-07-13', $planning->finAnneeScolaire(Carbon::parse('2026-08-25'))->toDateString());
        $this->assertSame('2027-07-13', $planning->finAnneeScolaire(Carbon::parse('2027-07-13'))->toDateString());
        $this->assertSame('2028-07-13', $planning->finAnneeScolaire(Carbon::parse('2027-07-14'))->toDateString());

        config(['edl.planning.fin' => '07-31']);
        $this->assertSame('2027-07-31', $planning->finAnneeScolaire(Carbon::parse('2026-12-08'))->toDateString());
    }

    public function test_generation_un_mercredi_par_semaine_jusqu_en_juillet(): void
    {
        $session = SessionFormation::factory()->op()->create(['nom' => 'Anglais : Session enfants 12/13 ans - Mercredi 14h à 15h']);

        $ajoutees = app(PlanningSessionService::class)->generer($session);

        $dates = $session->jours()->orderBy('date')->get()->map(fn ($j) => $j->date->toDateString());
        $this->assertSame(31, $ajoutees);
        $this->assertSame('2026-12-09', $dates->first());
        $this->assertSame('2027-07-07', $dates->last());
        $this->assertTrue($session->jours->every(fn ($j) => $j->actif && $j->date->isWednesday()));
    }

    public function test_regenerer_ne_reactive_pas_un_jour_decoche(): void
    {
        $session = SessionFormation::factory()->op()->create(['nom' => 'Anglais - Mercredi 14h']);
        $planning = app(PlanningSessionService::class);
        $planning->generer($session);

        $noel = $session->jours()->get()->first(fn ($j) => $j->date->toDateString() === '2026-12-23');
        $noel->update(['actif' => false]);

        $this->assertSame(0, $planning->generer($session));
        $this->assertFalse($noel->fresh()->actif);
        $this->assertSame(31, $session->jours()->count());
    }

    public function test_bouton_generer_sur_la_periode_choisie(): void
    {
        $session = SessionFormation::factory()->op()->create(['nom' => 'Anglais - Samedi 9h']);

        $this->post(route('admin.sessions.planning.generer', $session), ['debut' => '2027-01-01', 'fin' => '2027-01-31'])
            ->assertRedirect()->assertSessionHas('succes');

        $this->assertSame(5, $session->jours()->count()); // 2, 9, 16, 23 et 30 janvier 2027
    }

    public function test_bouton_generer_sans_jour_dans_l_intitule(): void
    {
        $session = SessionFormation::factory()->fpc()->create(['nom' => 'Formation professionnelle Anglais CLOE']);

        $this->post(route('admin.sessions.planning.generer', $session), ['debut' => '2027-01-01', 'fin' => '2027-01-31'])
            ->assertRedirect()->assertSessionHas('erreur');

        $this->assertSame(0, $session->jours()->count());
    }

    public function test_dates_ajoutees_a_la_main_restent_actives(): void
    {
        // Bug signalé : les dates ajoutées depuis la fiche de session s'affichaient barrées
        // (elles étaient désactivées dans la même requête que leur création).
        $session = SessionFormation::factory()->op()->create(['nom' => 'Sans jour']);
        $existant = $session->jours()->create(['date' => '2027-01-06', 'actif' => true]);

        $this->post(route('admin.sessions.planning.sync', $session), [
            'actifs' => [(string) $existant->id],
            'nouvelles_dates' => '13/01/2027, 20/01/2027',
        ])->assertRedirect();

        $this->assertSame(3, $session->jours()->actifs()->count());
    }

    public function test_ressaisir_une_date_decochee_la_reactive(): void
    {
        $session = SessionFormation::factory()->op()->create(['nom' => 'Sans jour']);
        $jour = $session->jours()->create(['date' => '2027-01-06', 'actif' => false]);

        $this->post(route('admin.sessions.planning.sync', $session), ['nouvelles_dates' => '06/01/2027']);

        $this->assertTrue($jour->fresh()->actif);
        $this->assertSame(1, $session->jours()->count());
    }

    public function test_creation_de_session_genere_le_planning_et_reprend_les_dates_saisies(): void
    {
        // Bug signalé : les dates saisies dans le formulaire n'apparaissaient pas dans la session.
        $this->post(route('admin.sessions.store'), [
            'num_GESCOF' => '260900A', 'nom' => 'Anglais : Session enfants 12/13 ans - Mercredi 14h à 15h',
            'code_produit' => 'OP', 'langue' => 'Anglais', 'rythme_op' => 'annee',
            'dates_planning' => '12/12/2026',
        ])->assertRedirect()->assertSessionHas('succes', fn ($m) => str_contains($m, '31 date(s) générée(s)'));

        $session = SessionFormation::where('num_GESCOF', '260900A')->firstOrFail();
        $this->assertSame(32, $session->jours()->count());
        $this->assertTrue($session->jours()->get()->contains(fn ($j) => $j->date->toDateString() === '2026-12-12'));
    }

    public function test_modification_ne_regenere_pas_un_planning_existant(): void
    {
        $session = SessionFormation::factory()->fpc()->create(['nom' => 'Anglais FPC']);
        $session->jours()->create(['date' => '2027-01-06', 'actif' => true]);

        $this->put(route('admin.sessions.update', $session), [
            'num_GESCOF' => $session->num_GESCOF, 'nom' => 'Anglais FPC - Mercredi 18h',
            'code_produit' => 'FPC', 'langue' => 'Anglais',
            'dates_planning' => '07/01/2027',
        ])->assertRedirect();

        $this->assertSame(2, $session->jours()->count());
    }

    public function test_import_gescof_genere_le_planning_des_sessions(): void
    {
        $importer = app(GescofImporter::class);
        $rapport = $importer->appliquer(base_path('tests/Fixtures/gescof/inscriptions.csv'));

        $mercredi = SessionFormation::where('num_GESCOF', '260070A')->firstOrFail();
        $this->assertSame(31, $mercredi->jours()->count());
        $this->assertTrue($mercredi->jours()->get()->every(fn ($j) => $j->date->isWednesday()));

        // Les sessions dont l'intitulé ne porte pas de jour sont signalées dans le rapport.
        $this->assertContains('planning_sans_jour', array_column($rapport->anomalies, 'type'));

        // Un ré-import ne touche pas au planning géré par l'administrateur.
        $mercredi->jours()->orderBy('date')->first()->update(['actif' => false]);
        $importer->appliquer(base_path('tests/Fixtures/gescof/inscriptions.csv'));
        $this->assertSame(31, $mercredi->jours()->count());
        $this->assertSame(30, $mercredi->jours()->actifs()->count());
    }
}
