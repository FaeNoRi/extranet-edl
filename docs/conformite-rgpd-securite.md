# Extranet EDL+ — conformité, RGPD et sécurité

> Extrait du CLAUDE.md le 2026-12-09 (référent allégé). Contenu inchangé ; à tenir à jour ici.

## Conformité (phase 5, socle)

- **En-têtes de sécurité** : `App\Http\Middleware\SecurityHeaders` (append au groupe web) —
  X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, HSTS en prod.
- **Pages légales** publiques : `/mentions-legales`, `/politique-de-confidentialite`,
  `/accessibilite` (`PageLegaleController`, `<x-legal.page>`), liens en pied de page.
  Contenu piloté par `config('edl.structure')` + `config('edl.legal')` — **à compléter par
  l'EDL** (SIRET, hébergeur, DPO…).
- **Uploads** : `App\Rules\FichierAutorise::regles()` (allowlist d'extensions +
  `config('edl.uploads')`), appliqué aux documents et ressources.

## RGPD (phase 5)

Sous `/admin/rgpd` (`Admin\RgpdController`, entrée « RGPD » de la barre latérale).

- **Registre des traitements** (`admin.rgpd.registre` + `.pdf`) : contenu dans
  `App\Support\RegistreTraitements` (7 traitements établis d'après le fonctionnement réel de
  l'appli ; durées reprises de `config('edl.legal')`). Présenté comme **projet à valider** tant que
  `EDL_REGISTRE_VALIDE_LE` est vide. Chaque traitement porte des « points d'attention » (décisions
  ouvertes : durée des comptes formateurs, émargements vs effacement, etc.). Garder ce fichier à jour
  quand l'appli collecte une nouvelle donnée ou ajoute un destinataire/sous-traitant.
- **Export des données d'un utilisateur** (`admin.rgpd.export`, bouton « Exporter » dans les listes
  Stagiaires et Formateurs) : `ExportDonneesUtilisateurService`, JSON téléchargeable (droit d'accès
  et portabilité). Sans secrets (mot de passe, jetons) ni données de tiers ; les modifications du
  journal ne sont reprises que si l'utilisateur est l'*objet* de l'action, pas son auteur. Fonctionne
  aussi pour un compte supprimé logiquement. Chaque export est journalisé (`activity('RGPD')`).
  **À étendre** à chaque nouvelle table portant une donnée personnelle.
- **Journal des actions** : purgé après 3 ans (`activitylog.clean_after_days` = 1095, commande
  `activitylog:clean` planifiée à 3h30) — c'est ce que promet la politique de confidentialité.
- **Référent RGPD** : `EDL_DPO_NOM` / `EDL_DPO_EMAIL` dans le `.env` de **chaque environnement**
  (volontairement absents du dépôt public) ; sans eux, la politique de confidentialité renvoie
  vers l'adresse générale de la structure. Les tests utilisent un référent fictif.
- **Imports GESCOF non appliqués** : `edl:purge-imports` (planifiée à 3h15) supprime les fichiers
  téléversés de plus de `edl.imports.conservation_fichier_jours` (7) jours, y compris orphelins ;
  la simulation reste consultable mais ne peut plus être appliquée.
- **Police** : Abel hébergée dans `resources/fonts` (aucun service tiers appelé par les pages).
- Reste (non fait) : effacement/anonymisation **définitifs** (la purge actuelle est un soft delete).

## Sécurité (revue du 2026-10-07)

Revue du code (autorisations, uploads, authentification, en-têtes, dépendances). Garde-fous dans `SecuriteTest`.

- **Fiches pédagogiques** (`SeanceRequest` / `SeanceService`) : une ressource réutilisée doit appartenir à la **même
  session** (sinon un formateur pouvait exposer aux stagiaires les fichiers d'une autre formation en devinant un
  id) ; le stagiaire d'une fiche FPC doit être **inscrit à la session** ; réenregistrer une fiche **conserve le
  statut transmis / non transmis** des fichiers déjà rattachés (avant : les documents de travail devenaient
  visibles des stagiaires à chaque modification).
- **Fichiers affichés à l'écran** (`App\Support\ReponseFichier::enLigne`, aperçu FPC + lecteur OP) : seul un PDF,
  une image, un son ou une vidéo **détecté dans le contenu** est servi en ligne (415 sinon) ; un HTML renommé en
  `.jpg` ne devient plus une page de l'extranet. `nosniff` ; hors PDF, `Content-Security-Policy: sandbox`
  (pas pour les PDF : le visualiseur du navigateur refuse un document sandboxé).
- **CSP** (`SecurityHeaders::POLITIQUE_CONTENU`) : tout en `'self'`, aucun hôte tiers. `'unsafe-eval'` pour Alpine,
  `'wasm-unsafe-eval'` pour PDF.js. Vérifiée dans Edge (visionneuse OP, Alpine, constructeur de questionnaires).
  **Toute nouvelle ressource externe (CDN, police, analytics) sera bloquée** : l'ajouter consciemment à la CSP **et**
  à la politique de confidentialité. Ni `<script>` ni gestionnaire en ligne (`onclick`, `onsubmit`, `onchange`…) dans les vues : ils sont bloqués en silence (déconnexion cassée, suppressions sans confirmation). Utiliser Alpine (`x-data @submit="if (! confirm(…)) $event.preventDefault()"`, `x-on:click.prevent`) ; un test de `SecuriteTest` le vérifie.
- **Pages connectées** : `Cache-Control: no-store, private` sur le HTML (poste partagé : le bouton « Précédent »
  après déconnexion ne ré-affiche rien).
- **Authentification** : mots de passe **10 caractères minimum, lettres + chiffres** (`Password::defaults()`) ;
  demandes de lien limitées **par compte** (3 / 30 min) en plus de l'IP (5 / min) ; cookie de session `Secure`
  par défaut en production ; `TRUSTED_PROXIES` (env, lu par `config/trustedproxy.php`) pour un hébergeur derrière un
  reverse proxy ; https forcé en production.
- **`env()` uniquement dans `config/`** : après `php artisan optimize` (configuration en cache), le `.env` n'est plus
  chargé et `env()` renvoie null ailleurs (`bootstrap/app.php`, services). Passer par une clé de configuration.
- Questionnaires : réponses texte plafonnées (5000), choix unique/multiple validés contre les options.
- **Dépendances** : `composer audit` / `npm audit` dans la CI (job `audit`) + Dependabot hebdomadaire.
- Vérifié sans objet : aucun `{!! !!}`, aucun SQL brut, `$request->all()` jamais passé au modèle.

