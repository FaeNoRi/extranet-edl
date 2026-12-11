# Extranet EDL+ — guide de contribution

Extranet de suivi pédagogique de l'**École des Langues Grand Calais** (stagiaires FPC/OP,
formateurs, administration). Application **Laravel 13**, front Blade + Alpine + Tailwind CSS v3 (la v4 change la configuration : migration à faire à la main, Dependabot l'ignore).

Le cahier des charges d'origine n'est plus dans le dépôt : les migrations font foi pour le schéma et `tailwind.config.js` pour la palette de marque. Le dossier `CLAUDE/` est un simple dossier de transfert temporaire (ignoré par git, à ne pas utiliser comme stockage permanent ; médias dans `public/img`, polices dans `resources/fonts`).

## Statut

- Feuille de route en 7 phases (voir l'audit initial). **Phases 0 à 4 terminées.**
- **Phase 5 en cours** : questionnaires, conformité, export et registre RGPD, accessibilité, performance, sauvegardes et revue de sécurité faits. Reste l'effacement définitif, en attente des décisions de l'EDL.
- **Phase 6 (mise en production)** : préparation faite (`docs/deploiement.md`).
- Reste à faire :
  - RGPD : effacement/anonymisation définitifs d'un utilisateur (`docs/conformite-rgpd-securite.md`).
  - Accessibilité : test VoiceOver (NVDA fait).
  - Stockage de sauvegarde hors serveur (pCloud envisagé, via WebDAV : à valider avec un compte de test ; sous-traitant à déclarer au registre).
  - Phase 6 : service d'e-mail (Brevo envisagé), déploiement sur OVH (sauvegarde de la base à vérifier sur place : `mysqldump`), test interne EDL (1 session OP + 1 FPC), puis évolutions (familles, fusion plann'EDL, notifications).

## Prérequis d'environnement (Windows / Laragon)

Le PHP par défaut du poste est **8.2** mais les dépendances exigent **PHP ≥ 8.4**.
Utiliser explicitement un binôme 8.4 de Laragon, p. ex. :

```
C:\laragon\bin\php\php-8.4.7-nts-Win32-vs17-x64\php.exe
```

Commandes types :

```sh
"C:\laragon\bin\php\php-8.4.7-nts-Win32-vs17-x64\php.exe" artisan test
"C:\laragon\bin\php\php-8.4.7-nts-Win32-vs17-x64\php.exe" artisan serve --port=8123
"C:\laragon\bin\php\php-8.4.7-nts-Win32-vs17-x64\php.exe" vendor/bin/pint
```

Front : `public/build` est **ignoré par git** et servi tel quel par `php artisan serve` (pas de
`vite dev` lancé). Après tout ajout de classes Tailwind dans les vues, relancer
`npm run build`, sinon les nouvelles classes n'existent pas dans le CSS servi.

> À faire : régler le PHP par défaut de Laragon sur 8.4 pour pouvoir utiliser `php` et les
> scripts Composer (`composer test`, `composer dev`) directement.

Base de données : MySQL `edl_plus` (dev) — **démarrer MySQL via Laragon** (« Démarrer tout »)
avant d'utiliser l'appli. Les tests tournent sur SQLite `:memory:` — garder les migrations
**portables** (pas de `->set()`, pas de type spécifique MySQL non émulé).

> Le `.env` local est en `SESSION_DRIVER=file` / `CACHE_STORE=file` : la page d'accueil, la
> connexion et les pages légales s'affichent même si MySQL est arrêté (utile après un crash
> Laragon). `.env.example` garde `database` (recommandation production). Toute page de données
> a quand même besoin de MySQL.

## Conventions

- **Style** : Laravel Pint (`pint.json`, preset `laravel`). `vendor/bin/pint` avant chaque commit.
- **Tests** : PHPUnit 13. Attributs (`#[DataProvider]`), pas d'annotations. `RefreshDatabase`.
- **Rôles** : enum `App\Enums\Role`. Cast sur `User::role`. Helpers `isAdmin()`, `isStagiaireFpc()`…
  Middleware `role:` (`->middleware('role:admin')`). `Gate::before` : l'admin a tous les droits.
- **Autorisations** : Policies dans `app/Policies` (auto-découvertes). Aucune suppression de
  données hors rôle admin (exigence CDC).
- **Auth** : connexion par **identifiant** (`login`), pas par e-mail. Pas d'inscription publique.
  Mots de passe créés/réinitialisés via `password_reset_tokens` (jeton + expiration + `used`),
  notification `PasswordSetupLink`, commande `edl:acces {login} [--nouveau]`.
- **Langue** : tout en français (UI, commentaires, libellés). `lang/fr/*`, `lang/fr.json`.
- **Config structure** : coordonnées / horaires / liens dans `config/edl.php`.
- **Couleurs** : classes Tailwind `edl-*` (`bg-edl-bleu`, `text-edl-rose`, …).
- **Journal des actions** : `spatie/laravel-activitylog`. Trait `App\Models\Concerns\Journalisable`
  (surcharger `$journalAttributs` pour restreindre les champs). Actif sur User, SessionFormation,
  Seance, Referentiel, Document.
- **Enums** : `App\Enums\Role`, `App\Enums\CodeProduit`.

## Pièges à connaître avant de coder

- **CSP stricte** (`SecurityHeaders::POLITIQUE_CONTENU`, tout en `'self'`) : ni `<script>` ni gestionnaire en ligne (`onclick`, `onsubmit`…) dans les vues, ils sont bloqués en silence. Utiliser Alpine. Toute ressource externe (CDN, police, analytics) doit être ajoutée consciemment à la CSP **et** à la politique de confidentialité.
- **`env()` uniquement dans `config/`** : après `php artisan optimize`, `env()` renvoie null ailleurs.
- **Pas de N+1** : `Model::preventLazyLoading()` est actif hors production ; charger les relations avec `with()` / `withCount()`.
- **Accessibilité** : un seul `<h1>` par page (bandeau de `<x-app-layout>`) ; jamais de texte en `text-gray-400` ; contrastes gardés par `AccessibiliteTest`.
- **Verrou des envois aux stagiaires** : `EDL_ENVOIS_STAGIAIRES` (défaut false) annule toute notification vers un stagiaire. L'import GESCOF n'envoie jamais d'e-mail.
- **Données personnelles** : toute nouvelle table qui en porte doit être ajoutée à l'export RGPD (`ExportDonneesUtilisateurService`) et au registre (`App\Support\RegistreTraitements`).
- Séances : pas de création côté admin ; l'admin ne modifie jamais le `formateur_id` d'une séance existante.
- Garde-fous testés : `SecuriteTest`, `AccessibiliteTest`, `PerformanceTest`, `SauvegardeTest`.

## Déploiement

OVH mutualisé, **sans SSH**, envoi FTP fait par l'utilisateur. Procédures : `docs/deploiement-ovh.md` (paquet `scripts/paquet-ovh.sh <tag> --htpasswd <chemin>` : `--htpasswd` obligatoire jusqu'à l'ouverture réelle, sinon le site de test devient public), `docs/deploiement.md`, `.env.production.example`.

- Mise à jour par fichiers modifiés seulement : `bash C:/Users/ClementDeloison/.claude/tools/livraison-ftp.sh extranet-edl --version <tag v…> [--htpasswd <chemin>]` produit `_livraisons/<AAAA-MM-JJ>/` (ignoré par git ; `public/build` recompilé si une vue, un CSS ou un JS change ; `.htaccess` pris dans le paquet complet). Comparaison avec le tag local `livraison-AAAA-MM-JJ` posé après chaque envoi. Si `composer.lock` change : paquet complet.
- Contrôle préflight (`edl:preflight`) bloquant avant ouverture et après chaque déploiement : sur OVH (sans SSH), il se lance par **Admin > Serveur** ; en local, `php artisan edl:preflight` ne contrôle que le poste.
- **Ne jamais lancer `UserSeeder` ni `DemoSeeder` en production** (compte `admin` / `password`).
- Pas de `migrate:rollback` en production : restaurer la sauvegarde.
- Détail (cron OVH, comptes, préflight, performance, sauvegardes) : `docs/exploitation.md`.

## Où trouver l'information (lire à la demande)

| Fichier | Contenu | Quand le lire |
|---|---|---|
| `docs/donnees-et-import.md` | Modèle de données, référentiel, import GESCOF | Migration, modèle, import |
| `docs/back-office.md` | Back-office admin : import, formateurs, sessions, stagiaires, référentiel, journal, purges, archives, documents | Toute page `/admin` |
| `docs/espaces-formateur-stagiaire.md` | Espaces formateur et stagiaire, fiche pédagogique et PDF, lecteur OP durci, émargement, questionnaires | Pages `/formateur`, `/espace` |
| `docs/conformite-rgpd-securite.md` | En-têtes, pages légales, uploads, RGPD, revue de sécurité du 2026-10-07 | Données personnelles, fichiers, authentification, CSP |
| `docs/accessibilite-charte.md` | Conventions d'accessibilité, charte graphique et composants visuels | Toute vue ou composant Blade |
| `docs/exploitation.md` | Performance, sauvegardes, déploiement détaillé | Exploitation, mise en production |
| `docs/sauvegardes.md`, `docs/deploiement.md`, `docs/deploiement-ovh.md` | Procédures complètes | Avant une sauvegarde, une restauration ou un déploiement |
