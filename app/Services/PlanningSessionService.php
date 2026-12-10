<?php

namespace App\Services;

use App\Models\SessionFormation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Planning jour par jour d'une session (`session_jours`).
 *
 * Règle EDL : l'intitulé de chaque session porte son jour de cours
 * (« Anglais : Session enfants 12/13 ans - Mercredi 14h à 15h »). On repère ce
 * ou ces jours et on crée une date par semaine jusqu'à la fin de l'année
 * scolaire (juillet). Les administrateurs décochent ensuite les jours sans cours
 * (fériés, vacances). La génération n'ajoute que les dates manquantes : elle ne
 * réactive jamais un jour décoché à la main.
 */
class PlanningSessionService
{
    /** Jours reconnus dans un intitulé, numérotés comme Carbon::dayOfWeekIso (1 = lundi). */
    public const JOURS = [
        'lundi' => 1, 'mardi' => 2, 'mercredi' => 3, 'jeudi' => 4,
        'vendredi' => 5, 'samedi' => 6, 'dimanche' => 7,
    ];

    /**
     * Jours de la semaine cités dans l'intitulé (« mercredi », « Mercredis »…),
     * dans l'ordre de la semaine.
     *
     * @return list<int>
     */
    public function joursDepuisIntitule(?string $intitule): array
    {
        $texte = Str::lower(Str::ascii((string) $intitule));
        $trouves = [];

        foreach (self::JOURS as $nom => $numero) {
            if (preg_match('/\b'.$nom.'s?\b/', $texte)) {
                $trouves[] = $numero;
            }
        }

        return $trouves;
    }

    /** Libellés des jours repérés (« mercredi », « lundi et jeudi »). */
    public function libelleJours(?string $intitule): ?string
    {
        $noms = array_map(
            fn (int $numero) => array_search($numero, self::JOURS, true),
            $this->joursDepuisIntitule($intitule)
        );

        return $noms === [] ? null : Str::of(implode(', ', $noms))->replaceLast(', ', ' et ')->toString();
    }

    /**
     * Fin de l'année scolaire en cours à la date donnée : le jour configuré
     * (`edl.planning.fin`, « MM-JJ ») de juillet qui suit. Après cette date
     * (en août), c'est celle de l'année suivante.
     */
    public function finAnneeScolaire(?Carbon $reference = null): Carbon
    {
        $reference = ($reference ?? Carbon::today())->copy()->startOfDay();
        [$mois, $jour] = array_map('intval', explode('-', (string) config('edl.planning.fin', '07-13')));

        $fin = Carbon::create($reference->year, $mois, $jour)->startOfDay();

        return $reference->gt($fin) ? $fin->addYear() : $fin;
    }

    /**
     * Crée les dates des jours repérés dans l'intitulé, de $debut (aujourd'hui
     * par défaut) à $fin (fin de l'année scolaire par défaut). Renvoie le nombre
     * de dates ajoutées.
     */
    public function generer(SessionFormation $session, ?Carbon $debut = null, ?Carbon $fin = null): int
    {
        $jours = $this->joursDepuisIntitule($session->nom);
        if ($jours === []) {
            return 0;
        }

        $debut = ($debut ?? Carbon::today())->copy()->startOfDay();
        $fin = ($fin ?? $this->finAnneeScolaire($debut))->copy()->startOfDay();

        $dates = [];
        for ($date = $debut->copy(); $date->lte($fin); $date->addDay()) {
            if (in_array($date->dayOfWeekIso, $jours, true)) {
                $dates[] = $date->toDateString();
            }
        }

        return $this->ajouter($session, $dates);
    }

    /**
     * Ajoute les dates jj/mm/aaaa (ou aaaa-mm-jj) trouvées dans un texte libre.
     * Une date déjà présente mais décochée est réactivée seulement si $reactiver
     * (saisie explicite de l'administrateur).
     */
    public function ajouterDepuisTexte(SessionFormation $session, ?string $texte, bool $reactiver = false): int
    {
        $dates = $this->datesDansTexte($texte);

        if ($reactiver && $dates !== []) {
            // Comparaison en PHP : selon la base, la colonne date peut revenir avec ou sans heure.
            $ids = $session->jours()->where('actif', false)->get()
                ->filter(fn ($jour) => in_array($jour->date->toDateString(), $dates, true))
                ->modelKeys();
            if ($ids !== []) {
                $session->jours()->whereKey($ids)->update(['actif' => true]);
            }
        }

        return $this->ajouter($session, $dates);
    }

    /**
     * @return list<string> dates au format Y-m-d, sans doublon
     */
    public function datesDansTexte(?string $texte): array
    {
        $dates = [];
        preg_match_all('/\b(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})\b|\b(\d{4})-(\d{2})-(\d{2})\b/', (string) $texte, $correspondances, PREG_SET_ORDER);

        foreach ($correspondances as $m) {
            [$annee, $mois, $jour] = ($m[4] ?? '') !== ''
                ? [(int) $m[4], (int) $m[5], (int) $m[6]]
                : [(int) $m[3], (int) $m[2], (int) $m[1]];

            if (checkdate($mois, $jour, $annee)) {
                $dates[] = sprintf('%04d-%02d-%02d', $annee, $mois, $jour);
            }
        }

        return array_values(array_unique($dates));
    }

    /**
     * Insère en une requête les dates absentes du planning (actives).
     *
     * @param  list<string>  $dates  Y-m-d
     */
    private function ajouter(SessionFormation $session, array $dates): int
    {
        if ($dates === []) {
            return 0;
        }

        $existantes = $session->jours()->pluck('date')->map(fn ($d) => Carbon::parse($d)->toDateString())->all();
        $maintenant = Carbon::now();

        $lignes = collect($dates)
            ->diff($existantes)
            ->map(fn (string $date) => [
                'session_formation_id' => $session->id,
                'date' => $date,
                'actif' => true,
                'created_at' => $maintenant,
                'updated_at' => $maintenant,
            ])
            ->values();

        foreach ($lignes->chunk(200) as $paquet) {
            $session->jours()->getRelated()->newQuery()->insert($paquet->all());
        }

        return $lignes->count();
    }
}
