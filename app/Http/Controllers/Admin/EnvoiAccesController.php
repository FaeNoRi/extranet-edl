<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SessionFormation;
use App\Models\User;
use App\Services\EnvoiAccesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Envoi du lien d'accès aux stagiaires, à l'initiative de l'administrateur
 * (un stagiaire, ou tous ceux d'une session qui ne l'ont pas encore reçu).
 */
class EnvoiAccesController extends Controller
{
    public function stagiaire(Request $request, User $stagiaire, EnvoiAccesService $envois): RedirectResponse
    {
        abort_unless($stagiaire->isStagiaire(), 404);

        return match ($envois->envoyer($stagiaire, $request->user())) {
            EnvoiAccesService::ENVOYE => back()->with('succes', "Lien d'accès envoyé à {$stagiaire->nom_complet} ({$stagiaire->email})."),
            EnvoiAccesService::SANS_EMAIL => back()->with('erreur', "{$stagiaire->nom_complet} n'a pas d'adresse e-mail valide : utilisez « Lien d'accès » pour lui transmettre le lien vous-même."),
            default => back()->with('erreur', self::MESSAGE_BLOQUE),
        };
    }

    public function session(Request $request, SessionFormation $session, EnvoiAccesService $envois): RedirectResponse
    {
        $bilan = $envois->envoyerSession($session, $request->user());

        if ($bilan['bloque']) {
            return back()->with('erreur', self::MESSAGE_BLOQUE);
        }

        $message = $bilan['envoyes']
            ? "Lien d'accès envoyé à {$bilan['envoyes']} stagiaire(s)."
            : ($bilan['sans_email'] ? 'Aucun lien envoyé.' : 'Aucun lien envoyé : tous les stagiaires ont déjà reçu leur accès.');
        if ($bilan['sans_email']) {
            $message .= " {$bilan['sans_email']} stagiaire(s) sans adresse e-mail valide : utilisez « Lien d'accès » sur leur ligne.";
        }

        return back()->with($bilan['envoyes'] ? 'succes' : 'erreur', $message);
    }

    private const MESSAGE_BLOQUE = 'Envois aux stagiaires bloqués (phase de test, EDL_ENVOIS_STAGIAIRES) : aucun e-mail n\'est parti. Utilisez « Lien d\'accès » pour transmettre le lien vous-même.';
}
