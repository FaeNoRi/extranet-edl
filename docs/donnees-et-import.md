# Extranet EDL+ — modèle de données et import GESCOF

> Extrait du CLAUDE.md le 2026-12-09 (référent allégé). Contenu inchangé ; à tenir à jour ici.

## Modèle de données (phase 1)

Schéma refondu — migrations `2026_09_02_1200xx`. Après `git pull` : `php artisan migrate:fresh --seed`.

- `users` : e-mail **non unique** (1 accès = 1 session), `softDeletes`, champs formateur
  (`photo_path`, `presentation`, `formateur_fpc`, `formateur_op`).
- `session_formations` : `client_id`, `formateur_id`, `code_produit`, `rythme_op`, `distanciel`,
  `objectifs` (FPC), `dates_planning` (export brut) ; `session_jours` = planning jour par jour
  avec `actif` (décochage fériés/vacances).
- `seances` = fiche pédagogique : `session_formation_id`, `formateur_id`, `user_id` (rempli pour
  les fiches FPC individuelles, nul pour une séance de groupe OP), `objectifs`/`outils` en JSON,
  `fiche_pdf_path`. Pivots : `seances_referentiel` (modules), `seances_ressources`
  (`transmis` = visible par le stagiaire).
- `documents` : `categorie` (`presentation_structure` / `mes_documents`), `session_formation_id`
  nul = document commun structure.
- `emargements` (FPC distanciel), `questionnaires` + `questionnaire_questions` +
  `questionnaire_reponses` (formulaires en ligne — UI en phase 4).
- `referentiel` : **trame v3** (octobre 2026, fichier client « Update Référentiel v3 ») dans `ReferentielSeeder`
  (108 entrées en anglais, 8 modules `Referentiel::MODULES`, badges JUNIOR/ORAL/COM/RH/LOG/TOUR/DEPL ; corrections
  du fichier documentées dans le seeder). `module` est une chaîne (plus d'enum). `archive_le` : entrée d'une trame
  précédente, gardée car cochée dans des fiches, mais plus proposée (scope `actives()`). Nouvelle version de la
  trame → mettre à jour le seeder puis `php artisan edl:referentiel-charger [--simuler]` : crée/met à jour la trame,
  archive les entrées hors trame utilisées (séances ou documents), supprime les autres.

## Import GESCOF (phase 2)

- Lecteur `App\Support\SpreadsheetReader` : `.xlsx` (sans dépendance) et `.csv`, en-têtes
  normalisées (sans accents/casse).
- `App\Support\CodeStage::analyser()` : dérive langue + FPC/OP + « stage -ST » depuis le
  code (`AN-OP-8-9`, `ES-FPC-AIS`, `AN-CLSH`…).
- `App\Services\Gescof\GescofImporter` : `simuler()` / `appliquer()` (transaction +
  rollback en simulation). Règles : exclut `AccesPlateforme≠Oui`, codes `-ST`, hors
  FPC/OP ; 1 login par (stagiaire, session) ; e-mail non unique ; « pas de suppression »
  → `session_formation_user.disparu_import_at`.
- Formateurs : `session_formations.formateur_id` (référent) + pivot
  `session_formation_formateur` (équipe). Appariement souple par nom ; non-reconnus =
  anomalie, à compléter dans le formulaire admin. `intervenants_import` conserve la
  chaîne brute (colonne libre, saisie humaine).
- **Verrou des envois aux stagiaires** : `EDL_ENVOIS_STAGIAIRES` (défaut **false**, `config('edl.envois.stagiaires')`).
  Tant qu'il est à false, un écouteur `NotificationSending` (`AppServiceProvider`) annule toute notification vers
  un compte stagiaire (envoi d'accès depuis la fiche de session, mot de passe oublié, `edl:acces`) et la journalise ;
  les boutons « Envoyer l'accès » sont inactifs ; `edl:preflight` le signale. Mis en place pour le test avec un export
  GESCOF réel : à passer à true à l'ouverture aux stagiaires. Les formateurs et administrateurs ne sont pas concernés.
- **L'import n'envoie aucun e-mail** (retours de test, décembre 2026 : l'EDL valide avant tout envoi). Les accès
  s'envoient depuis la fiche de session (voir « Sessions » ci-dessous).
- Chaque exécution (simulation comprise) est tracée dans `gescof_imports` (rapport JSON).
- Commande : `php artisan edl:import-gescof <fichier> [--appliquer]`.
- Colonnes attendues : `Nom, Prenom, NomClient, CodeProduit, LibelleStage, NumSession,
  Email, ListeItv, AccesPlateforme` (compat. ancien `NomParticipant` unique). L'export réel (octobre 2026)
  porte `NomStagiaire`, `PrenomStagiaire`, `AccesPlatforme` et pas de `NomClient` : accepté aussi.

