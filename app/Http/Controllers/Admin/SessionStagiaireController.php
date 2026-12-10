<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\SessionFormation;
use App\Models\User;
use App\Services\LoginGenerator;
use App\Support\Nom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Ajout manuel d'un stagiaire à une session (retours de test, décembre 2026 :
 * nécessaire pour la formation professionnelle, dont les stagiaires ne passent
 * pas toujours par l'import GESCOF). Même règle que l'import : un accès par
 * (stagiaire, session), identifiant généré, aucun e-mail envoyé à la création.
 */
class SessionStagiaireController extends Controller
{
    public function store(Request $request, SessionFormation $session, LoginGenerator $logins): RedirectResponse
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
        ], [], ['prenom' => 'prénom', 'email' => 'e-mail']);

        $nom = mb_strtoupper(trim($data['nom']));
        $prenom = Str::title(trim($data['prenom']));

        $dejaInscrit = $session->stagiaires()->get()
            ->contains(fn (User $u) => Nom::cle($u->nom) === Nom::cle($nom) && Nom::cle($u->prenom) === Nom::cle($prenom));
        if ($dejaInscrit) {
            return back()->withInput()->withErrors(['nom' => "$prenom $nom est déjà inscrit(e) à cette session."]);
        }

        $stagiaire = new User([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $data['email'] ?? '',
            'login' => $logins->generer($prenom, $nom),
            'role' => ($session->isFpc() ? Role::StagiaireFpc : Role::StagiaireOp)->value,
        ]);
        // Mot de passe inconnu de tous : la personne choisit le sien avec le lien d'accès.
        $stagiaire->password = Str::random(40);
        $stagiaire->save();

        $session->stagiaires()->attach($stagiaire->id);

        return back()->with('succes', "$prenom $nom ajouté(e) à la session (identifiant {$stagiaire->login}). Aucun e-mail n'est parti : envoyez l'accès quand vous êtes prêt.");
    }
}
