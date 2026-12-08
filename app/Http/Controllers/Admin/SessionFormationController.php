<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CodeProduit;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SessionFormationRequest;
use App\Models\Client;
use App\Models\SessionFormation;
use App\Models\User;
use App\Services\PlanningSessionService;
use App\Services\SessionArchiveService;
use App\Support\CodeStage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SessionFormationController extends Controller
{
    public function index(Request $request): View
    {
        $sessions = SessionFormation::query()
            ->with('client', 'formateur')
            ->withCount(['stagiaires', 'seances'])
            ->when($request->string('produit')->toString(), fn ($q, $p) => $q->where('code_produit', $p))
            ->when($request->string('q')->toString(), fn ($q, $terme) => $q->where(
                fn ($w) => $w->where('nom', 'like', "%$terme%")->orWhere('num_GESCOF', 'like', "%$terme%")
            ))
            ->orderByDesc('gescof_importe_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.sessions.index', compact('sessions'));
    }

    public function create(): View
    {
        return view('admin.sessions.form', [
            'session' => new SessionFormation(['langue' => 'Anglais', 'code_produit' => CodeProduit::Op]),
        ] + $this->options());
    }

    public function store(SessionFormationRequest $request, PlanningSessionService $planning): RedirectResponse
    {
        $session = new SessionFormation;
        $this->remplir($session, $request);

        return redirect()->route('admin.sessions.show', $session)
            ->with('succes', 'Session créée.'.$this->completerPlanning($session, $planning));
    }

    public function show(SessionFormation $session, PlanningSessionService $planning): View
    {
        $session->load([
            'client', 'formateur', 'formateurs',
            'stagiaires' => fn ($q) => $q->orderBy('nom'),
            'jours' => fn ($q) => $q->orderBy('date'),
            'seances' => fn ($q) => $q->orderByDesc('date'),
            'seances.formateur', 'seances.stagiaire',
        ]);

        return view('admin.sessions.show', [
            'session' => $session,
            'joursIntitule' => $planning->libelleJours($session->nom),
            'finAnneeScolaire' => $planning->finAnneeScolaire(),
        ]);
    }

    public function edit(SessionFormation $session): View
    {
        $session->load('formateurs');

        return view('admin.sessions.form', compact('session') + $this->options());
    }

    public function update(SessionFormationRequest $request, SessionFormation $session, PlanningSessionService $planning): RedirectResponse
    {
        $this->remplir($session, $request);

        return redirect()->route('admin.sessions.show', $session)
            ->with('succes', 'Session mise à jour.'.$this->completerPlanning($session, $planning));
    }

    public function destroy(SessionFormation $session): RedirectResponse
    {
        $session->delete();

        return redirect()->route('admin.sessions.index')
            ->with('succes', 'Session supprimée.');
    }

    /**
     * Téléchargement groupé (fiches pédagogiques + ressources) d'une session FPC.
     */
    /** Toutes les fiches pédagogiques de la session (FPC ou OP), en un ZIP. */
    public function fiches(SessionFormation $session, SessionArchiveService $archive): StreamedResponse|RedirectResponse
    {
        if (! $session->seances()->exists()) {
            return back()->with('erreur', 'Cette session n\'a encore aucune fiche pédagogique.');
        }

        return $archive->telechargerFiches($session);
    }

    public function archive(SessionFormation $session, SessionArchiveService $archive): StreamedResponse
    {
        abort_unless($session->isFpc(), 404);

        return $archive->telecharger($session);
    }

    private function remplir(SessionFormation $session, SessionFormationRequest $request): void
    {
        $data = $request->validated();

        if (! empty($data['nouveau_client'])) {
            $data['client_id'] = Client::firstOrCreate(['nom' => $data['nouveau_client']])->id;
        }

        $produit = CodeProduit::from($data['code_produit']);
        $data['rythme_op'] = $produit === CodeProduit::Op ? $data['rythme_op'] : null;
        if ($produit === CodeProduit::Fpc) {
            $data['distanciel'] = $request->boolean('distanciel');
        }

        $formateurs = collect($data['formateurs'] ?? []);
        unset($data['formateurs'], $data['nouveau_client']);

        $session->fill($data)->save();

        // L'équipe inclut toujours le référent.
        if ($session->formateur_id) {
            $formateurs->push($session->formateur_id);
        }
        $session->formateurs()->sync(
            $formateurs->unique()->mapWithKeys(fn ($id) => [$id => ['principal' => $id == $session->formateur_id]])
        );
    }

    /**
     * Reporte dans le planning les dates saisies dans le formulaire et, tant que le
     * planning est vide, génère celles du jour cité dans l'intitulé (jusqu'en juillet).
     * Renvoie la phrase à ajouter au message de confirmation.
     */
    private function completerPlanning(SessionFormation $session, PlanningSessionService $planning): string
    {
        $generees = $session->jours()->exists() ? 0 : $planning->generer($session);
        $saisies = $planning->ajouterDepuisTexte($session, $session->dates_planning);

        return match (true) {
            $generees > 0 => " $generees date(s) générée(s) d'après l'intitulé (".$planning->libelleJours($session->nom).') : décochez les jours sans cours dans le planning.',
            $saisies > 0 => " $saisies date(s) ajoutée(s) au planning.",
            default => '',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'clients' => Client::orderBy('nom')->get(),
            'formateurs' => User::where('role', Role::Formateur->value)->orderBy('nom')->get(),
            'produits' => CodeProduit::cases(),
            'langues' => CodeStage::langues(),
        ];
    }
}
