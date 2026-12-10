<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SessionFormation;
use App\Services\PlanningSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SessionJourController extends Controller
{
    /**
     * Synchronise le planning d'une session : met à jour l'état « actif » des
     * jours affichés (décochage fériés/vacances), puis ajoute les dates saisies.
     */
    public function sync(Request $request, SessionFormation $session, PlanningSessionService $planning): RedirectResponse
    {
        $data = $request->validate([
            'nouvelles_dates' => ['nullable', 'string', 'max:5000'],
            'actifs' => ['array'],
            'actifs.*' => ['integer'],
        ]);

        // Mise à jour de l'état actif des jours DÉJÀ présents (ceux que le formulaire
        // affichait). Les dates ajoutées plus bas ne sont pas dans « actifs » : les
        // traiter ici les décochait aussitôt (dates ajoutées affichées barrées).
        //
        // Attention : ne PAS utiliser ->map('intval') ici. Collection::map() appelle
        // le callback avec (valeur, clé), donc la clé (0, 1, 2…) atterrit dans le
        // paramètre $base d'intval() — ce qui corrompt silencieusement tous les
        // éléments sauf le premier (intval('98', 1) === 0). Les valeurs de cases à
        // cocher arrivant toujours en chaînes de caractères, ce bug ne se voyait
        // pas avec des ids déjà typés int (ex. dans les tests via pluck('id')).
        $actifs = collect($data['actifs'] ?? [])->map(fn ($id) => (int) $id);
        foreach ($session->jours()->get() as $jour) {
            $jour->update(['actif' => $actifs->contains($jour->id)]);
        }

        // Ajout des nouvelles dates (actives ; une date décochée ressaisie est réactivée).
        $ajoutees = $planning->ajouterDepuisTexte($session, $data['nouvelles_dates'] ?? null, reactiver: true);

        return back()->with('succes', 'Planning mis à jour.'.($ajoutees ? " $ajoutees date(s) ajoutée(s)." : ''));
    }

    /**
     * Génère une date par semaine pour le ou les jours cités dans l'intitulé,
     * sur la période choisie (par défaut : d'aujourd'hui à la fin de l'année scolaire).
     */
    public function generer(Request $request, SessionFormation $session, PlanningSessionService $planning): RedirectResponse
    {
        $data = $request->validate([
            'debut' => ['required', 'date'],
            'fin' => ['required', 'date', 'after_or_equal:debut', 'before_or_equal:'.Carbon::parse($request->input('debut'))->addYears(2)->toDateString()],
        ], [], ['debut' => 'date de début', 'fin' => 'date de fin']);

        if (! $planning->libelleJours($session->nom)) {
            return back()->with('erreur', 'Aucun jour de la semaine trouvé dans l\'intitulé de la session : ajoutez-le (ex. « Mercredi 14h à 15h ») ou saisissez les dates à la main.');
        }

        $ajoutees = $planning->generer($session, Carbon::parse($data['debut']), Carbon::parse($data['fin']));

        return back()->with('succes', $ajoutees
            ? "$ajoutees date(s) ajoutée(s) au planning. Décochez les jours sans cours (fériés, vacances)."
            : 'Aucune date à ajouter : le planning contient déjà toutes les dates de cette période.');
    }
}
