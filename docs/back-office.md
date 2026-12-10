# Extranet EDL+ — back-office admin

> Extrait du CLAUDE.md le 2026-12-09 (référent allégé). Contenu inchangé ; à tenir à jour ici.

## Back-office admin (phase 2)

Sous `/admin` (`role:admin`), layout `<x-admin.shell active="…">` (barre latérale) +
`<x-admin.card>`.

- **Import** (`admin.imports.*`) : upload → simulation (`GescofImportController@simuler`,
  fichier stocké dans `storage/app/gescof/`) → page rapport → `@appliquer` (réutilise le
  fichier, le supprime ensuite). Historique = table `gescof_imports`.
- **Formateurs** (`resource`, sans `show`) : CRUD, photo (`public` disk), `envoyer_acces`,
  archivage bloqué si rattaché à une session. `FormateurRequest` : FPC ou OP obligatoire.
- **Sessions** (`resource` complet) : CRUD ; le formulaire réconcilie les formateurs
  (référent + équipe, le référent est toujours dans le pivot avec `principal=true`) ;
  `admin.sessions.planning.sync` gère `session_jours` (ajout de dates + cases actif).
  Plus de « rythme (OP) » trimestre / année (décembre 2026 : seules les inscriptions à l'année ont un accès) ; la
  colonne `rythme_op` reste en base, plus saisie ni affichée.
  **Stagiaires de la session** (décembre 2026) : ajout manuel (`admin.sessions.stagiaires.store`,
  `SessionStagiaireController` : nom, prénom, e-mail facultatif ; rôle selon FPC/OP, identifiant `LoginGenerator`, même
  règle « 1 accès = 1 session », doublon de nom refusé, aucun e-mail). **Envoi des accès** par l'admin uniquement
  (`EnvoiAccesService`, `EnvoiAccesController`) : bouton par stagiaire (`admin.stagiaires.envoyer-acces`,
  `<x-admin.bouton-envoi-acces>`, « Renvoyer » après un premier envoi) et « Envoyer les accès (N) » pour les stagiaires
  actifs de la session jamais servis (`admin.sessions.envoyer-acces`). `users.acces_envoye_at` = date du dernier envoi
  par e-mail (colonne « Accès »), journalisé (`activity('Accès')`). Sans e-mail valide : « Lien d'accès ».
- **Stagiaires** (`admin.stagiaires.index` + `destroy`) : liste filtrable (session,
  « absents du dernier import »), suppression (soft delete).
- **Référentiel** (`admin.referentiel.*`, `resource` sans `show`) : CRUD, liste groupée
  par module (filtrable par module et langue). Depuis octobre 2026 (retours de réunion) :
  **niveaux EDL** `essentiel` (≈ A1/A2), `consolidation` (≈ B1/B2), `perfectionnement` (≈ C1/C2),
  plusieurs possibles, clés stockées via `App\Casts\SetCast`, libellés dans `App\Support\NiveauxReferentiel`
  (`depuisCecrl()` a converti les anciennes valeurs A1…C2) ; **langue** (`CodeStage::langues()`, nulle =
  toutes langues ; code unique **par langue**) — le formulaire de séance ne propose que la langue de la
  session + les entrées communes ; **badges multiples** (`badges` JSON, saisis « COM, RH, ORAL », normalisés en
  majuscules, filtrables ; admin + formateurs, jamais le stagiaire) ; **documents communs** du code (`referentiel/{id}/…`, pivot `referentiel_ressources`) :
  déposés une fois sur la fiche de l'entrée, ils apparaissent dans chaque séance qui coche le code
  (dossier formateur, ressources stagiaire ; tout formateur peut les télécharger). Suppression d'une
  entrée bloquée si elle est utilisée dans une séance (`cascadeOnDelete` sur `seances_referentiel`,
  on ne veut pas casser l'historique des fiches pédagogiques).
- **Journal** (`admin.journal.index`) : `activity_log` paginé, filtres objet/événement,
  diff old/new.
- **Purges** (`admin.purges.*`) : `PurgeComptesService` — comptes OP dont les sessions
  se sont terminées avant le 1er septembre ; comptes FPC terminés en N-1.
  `SessionFormation::finLe()` estime la fin (jours > séances > dates_planning > import).
  Soft delete + une entrée `activity_log` (log « Purge »). Commande
  `edl:purge-comptes [--op] [--fpc] [--appliquer]`, planifiée quotidiennement à 3h
  (OP appliquée automatiquement, FPC seulement signalée — validée dans l'UI).
  Config : `config('edl.purges')`.
- **Fiches pédagogiques d'une session** (`admin.sessions.fiches`, FPC et OP) : `SessionArchiveService::telechargerFiches()`,
  ZIP à plat « AAAA-MM-JJ - stagiaire - fiche pedagogique.pdf » (suffixe (2) si même jour), PDF manquants régénérés.
- **Archive session FPC** (`admin.sessions.archive`) : `SessionArchiveService` produit un
  ZIP (un dossier par séance, fiche + ressources `date.RPn`, `MANIFESTE.txt` des fichiers
  attendus mais absents — fiches PDF en phase 3).
- **Séances** (`admin.seances.*`) : consultation/modification d'une fiche pédagogique
  depuis la fiche de session (liste dans une carte « Séances »). Réutilise les mêmes vues
  que l'espace formateur via des partials communs (`resources/views/seances/_show.blade.php`,
  `_form.blade.php`, paramétrées par un `$prefix` de route) et la même logique d'écriture
  (`App\Services\SeanceService`). Pas de création côté admin — la création reste réservée
  au formateur (`formateur.seances.create/store`), qui s'attribue la séance à l'enregistrement ;
  l'admin ne modifie donc jamais le `formateur_id` d'une séance existante.

`x-primary-button` est thématisé EDL (`bg-edl-bleu`).

## Documents (admin, complément phase 2)

`Admin\DocumentController` : `/admin/documents` gère les documents communs
(`presentation_structure`, `session_formation_id` nul) ; la fiche d'une session gère ses
`mes_documents`. Stockage disque privé, `typesStructure()` / `typesMesDocuments()`.

## Structure des espaces

`/tableau-de-bord` redirige vers le tableau de bord du rôle : `/admin`, `/formateur`, `/espace`.

