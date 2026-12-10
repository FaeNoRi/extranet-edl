<?php

namespace App\Services;

use App\Models\PasswordResetToken;
use App\Models\SessionFormation;
use App\Models\User;
use App\Notifications\PasswordSetupLink;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Envoi par e-mail du lien de création du mot de passe, déclenché par un
 * administrateur après vérification (retours de test, décembre 2026 : plus
 * aucun envoi automatique à l'import GESCOF).
 *
 * Respecte le verrou des envois aux stagiaires (`edl.envois.stagiaires`) : tant
 * qu'il est fermé, rien ne part et rien n'est noté comme envoyé.
 */
class EnvoiAccesService
{
    public const ENVOYE = 'envoye';

    public const SANS_EMAIL = 'sans_email';

    public const BLOQUE = 'bloque';

    public function envoisStagiairesOuverts(): bool
    {
        return (bool) config('edl.envois.stagiaires');
    }

    public function emailValide(User $user): bool
    {
        return filter_var((string) $user->email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /** @return self::ENVOYE|self::SANS_EMAIL|self::BLOQUE */
    public function envoyer(User $user, ?User $auteur = null): string
    {
        if ($user->isStagiaire() && ! $this->envoisStagiairesOuverts()) {
            return self::BLOQUE;
        }

        if (! $this->emailValide($user)) {
            return self::SANS_EMAIL;
        }

        $premierEnvoi = $user->acces_envoye_at === null;
        $jeton = PasswordResetToken::issueFor($user);
        $user->notify(new PasswordSetupLink($jeton, nouveauCompte: $premierEnvoi));

        $user->forceFill(['acces_envoye_at' => Carbon::now()])->saveQuietly();

        activity('Accès')
            ->performedOn($user)
            ->causedBy($auteur)
            ->log($premierEnvoi ? 'Lien d\'accès envoyé par e-mail' : 'Lien d\'accès renvoyé par e-mail');

        return self::ENVOYE;
    }

    /**
     * Envoie l'accès aux stagiaires de la session qui ne l'ont jamais reçu
     * (inscription active, e-mail exploitable).
     *
     * @return array{envoyes: int, sans_email: int, bloque: bool}
     */
    public function envoyerSession(SessionFormation $session, ?User $auteur = null): array
    {
        $bilan = ['envoyes' => 0, 'sans_email' => 0, 'bloque' => ! $this->envoisStagiairesOuverts()];
        if ($bilan['bloque']) {
            return $bilan;
        }

        foreach ($this->aEnvoyer($session) as $stagiaire) {
            $resultat = $this->envoyer($stagiaire, $auteur);
            $bilan['envoyes'] += $resultat === self::ENVOYE ? 1 : 0;
            $bilan['sans_email'] += $resultat === self::SANS_EMAIL ? 1 : 0;
        }

        return $bilan;
    }

    /**
     * Stagiaires actifs de la session qui n'ont jamais reçu leur accès.
     *
     * @return Collection<int, User>
     */
    public function aEnvoyer(SessionFormation $session): Collection
    {
        return $session->stagiaires()
            ->wherePivotNull('disparu_import_at')
            ->whereNull('users.acces_envoye_at')
            ->orderBy('nom')
            ->get();
    }
}
