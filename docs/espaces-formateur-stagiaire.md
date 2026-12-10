# Extranet EDL+ — espaces formateur et stagiaire, questionnaires

> Extrait du CLAUDE.md le 2026-12-09 (référent allégé). Contenu inchangé ; à tenir à jour ici.

## Espace formateur (phase 3)

Sous `/formateur` (`role:formateur`), layout `<x-formateur.shell>` (accent orange).
Accès limité par `SeancePolicy` / `sessionsPourFormateur()` (référent OU équipe).

- **Tableau de bord** : cartes des sessions, séances récentes/à venir.
- **Sessions** (`formateur.sessions.*`) : liste (carte FPC : nom du premier stagiaire, « + N autre(s) ») + fiche. Pour une session FPC, la fiche
  affiche le **suivi de progression** (séances regroupées par stagiaire). Pas de dépôt de
  ressources au niveau session : les fichiers se déposent uniquement depuis la fiche
  pédagogique (séance) ; la carte « Ressources de la session » reste en lecture/suppression.
- **Fiche pédagogique = séance** (`formateur.seances.*`) : formulaire complet (champs
  auto : stage, formateur, langue ; date, case « Séance en distanciel » (pré-cochée si la session est en
  distanciel, mention « En distanciel » sur le PDF), stagiaire si FPC, objectifs `OptionsSeance`
  + objectifs perso de la session, contenu, outils, sources, modules du référentiel,
  analyse). Fichiers déposés en `fichiers_transmis[]` / `fichiers_internes[]`
  → `Ressource` + pivot `seances_ressources.transmis`.
- À l'enregistrement : `FichePedagogiqueService` génère le **PDF** (`barryvdh/laravel-dompdf`,
  vue `pdf.fiche-pedagogique`) rangé dans `storage/app/private/seances/{id}/`. Régénéré
  à chaque modification. Téléchargement : `formateur.seances.fiche`.
- Formulaire : référentiel en **accordéon** (un `<details>` par module, ouvert d'office si une entrée y est
  cochée, compteur Alpine des cases) ; sous chaque code, liens vers ses documents communs.
- Le **dossier de séance** (page show) réunit résumé, ressources (transmis/travail) et
  fiches du référentiel des modules cochés.

## Espace stagiaire (phase 4)

Sous `/espace` (`role:stagiaire_op,stagiaire_fpc`), `<x-stagiaire.shell>` (accent rose).
Tout est cadré à `User::sessionStagiaire()` (1 accès = 1 session).

- **Tableau de bord** : bienvenue + nom, intitulé de session, formateur (+ présentation),
  bouton Teams si distanciel, **2 blocs documents** (`presentation_structure` communs /
  `mes_documents` de la session), planning (`session_jours` actifs).
- **Ressources pédagogiques** (`stagiaire.ressources.*`) : un dossier par séance
  **réalisée** (`date <= today`), FPC = ses séances individuelles + les séances de groupe.
  Le dossier montre les ressources **transmises** et les fiches du référentiel des modules
  vus (nommées `date.contenu`) ; jamais la fiche pédagogique PDF. Volet de visualisation
  (iframe, `?apercu=1` → `Storage::response`).
- **Téléchargements** : `TelechargementController` vérifie que le document/la ressource
  appartient bien à la session du stagiaire (ou est un document commun structure).
- **Stagiaire OP : consultation seule** (dissuasion, pas un verrou). `TelechargementController`
  ne sert jamais un OP en pièce jointe (même en forçant l'URL) et refuse la navigation directe
  vers le fichier (`Sec-Fetch-Dest` document/iframe/embed/object → 403, `Cache-Control: no-store`) :
  seuls les appels du lecteur passent (fetch, `<video>`, `<img>`). Lecteur
  `<x-stagiaire.apercu-durci>` (pages `stagiaire.documents.apercu` et `stagiaire.ressources.apercu`,
  shell `large`) : les PDF ne passent **pas** par le lecteur natif du navigateur (barre d'outils
  avec enregistrer/imprimer) mais sont dessinés sur canvas par PDF.js
  (`resources/js/lecteur-pdf.js`, entrée Vite dédiée, chargée uniquement sur ces pages), avec
  le filigrane `config('edl.structure.nom')` **incrusté dans le canvas** (jamais le nom de
  l'utilisateur). Durcissement : clic droit/sélection/copie bloqués, Ctrl+S/Ctrl+P bloqués,
  `print:hidden`, contenu flouté si la fenêtre perd le focus ou sur « Impr. écran ». Vidéo :
  `controlsList="nodownload"` ; types non affichables : message. Le volet de visualisation de
  `stagiaire.ressources.show` n'existe plus que pour les FPC (qui peuvent télécharger). Limites
  assumées : rien n'empêche une capture d'écran/photo, et les outils de développement du
  navigateur permettent de récupérer les octets.
- **Émargement** (`stagiaire.emargement`) : FPC distanciel uniquement, une séance réalisée
  → `Emargement` (present + signe_at).

## Questionnaires (phase 5)

Enums `TypeQuestionnaire` (satisfaction_chaud/froid, evaluation_acquis) et `TypeQuestion`
(texte, choix_unique, choix_multiple, echelle).

- **Admin** (`admin.questionnaires.*`) : constructeur (form + repeater de questions Alpine,
  `QuestionnaireRequest::questionsNormalisees()`), portée = session précise ou toutes
  (`session_formation_id` nul), page **résultats** agrégés (moyenne/histogramme échelle,
  comptes choix, liste textes).
- **Stagiaire** (`stagiaire.questionnaires.*`) : `Questionnaire::scopePourSession()`,
  formulaire, un seul envoi (`questionnaire_soumissions`, unique (questionnaire, user)),
  validation par question (obligatoire, échelle 1-5, options).

