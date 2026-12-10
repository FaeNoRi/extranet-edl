# Extranet EDL+ — accessibilité et charte graphique

> Extrait du CLAUDE.md le 2026-12-09 (référent allégé). Contenu inchangé ; à tenir à jour ici.

## Accessibilité (phase 5)

Audit du 2026-10-02 : axe-core (règles WCAG 2.1 A/AA + bonnes pratiques) piloté dans Edge headless sur
50 pages des 4 profils + pages publiques (bureau 1366 px et 375 px), 0 anomalie après correctifs ; clavier,
focus, 320 px et contrastes vérifiés à la main. Test avec NVDA concluant (octobre 2026) ; **VoiceOver pas testé.**
Conventions à garder :

- **Une page = un seul `<h1>`** : le titre du bandeau de `<x-app-layout>` (`<x-slot name="header"><h1>`) ;
  les titres de contenu sont des `<h2>`/`<h3>` sans saut de niveau. `<title>` = texte du bandeau + nom du site.
- **Repères** : lien d'évitement « Aller au contenu » → `<main id="contenu-principal">` (ne pas réutiliser
  l'id `contenu`, pris par des champs). Chaque `<nav>` a un `aria-label` distinct. Pages invité/légales :
  `<header>`/`<main>`/`<footer>`.
- **Couleurs** : texte jamais en `text-gray-400` (2,5:1) ; `text-gray-500` seulement sur fond blanc,
  `text-gray-600` sur le fond gris de la page. Rose (`#CC1966`) et vert foncé (`#177350`) ont été assombris
  par rapport à la charte d'origine (`#E31E73`, `#22A473`) pour atteindre 4,5:1 ; le texte sur fond orange
  est sombre (`text-gray-900`), jamais blanc. Un test (`AccessibiliteTest`) garde ces contrastes.
- **Focus** : `:focus-visible` forcé en bleu 2 px dans `app.css` (prime sur les `focus:outline-none`).
- **Formulaires** : tout champ a un `<label for>` ou un `aria-label` (filtres, champs fichier) ; les erreurs
  sont récapitulées par `<x-form-errors>` (`role="alert"`, dans les 3 shells) ; flashs `role="status"`/`alert`.
- **Boutons à état** : `aria-expanded` (menu utilisateur, « Voir plus » / « Réduire »).
- **Lecteur OP** : PDF dessiné sur canvas → illisible par un lecteur d'écran (compromis assumé avec la
  protection des contenus, signalé dans `/accessibilite`) ; la zone de défilement est focusable et nommée.
- Vues de pagination publiées dans `resources/views/vendor/pagination` (correctif ARIA du pied « Précédent »).

## Charte graphique (refonte d'octobre 2026)

Retour EDL « trop froid » : maquette validée (canevas « Refonte graphique EDL+ »), refonte légère sans changer
la structure des pages.

- **Fond** `bg-edl-fond` (bleu très clair `#EDF4F8`, retenu face au gris : même lisibilité, plus proche du logo ; le crème du
  premier jet a été écarté), bordures `border-edl-sable`, texte `text-edl-marron` (secondaire `text-edl-texte-doux`) ;
  cartes `rounded-xl border border-edl-sable bg-white`, sans ombre.
- **Liseré** `<x-lisere-marque />` (7 couleurs) en haut de toutes les pages. **Barre du haut** réduite au logo (retour au tableau de bord) et au menu utilisateur (Profil, déconnexion ; initiales seules sur mobile) : la navigation passe par le menu latéral. **Bandeau de titre** coloré par espace
  (`AppLayout::espace()` : admin bleu, formateur orange avec texte sombre, stagiaire rose) ; le `<h1>` n'a pas de
  couleur propre ; slot facultatif `sousTitre`.
- **Pictogrammes** : `<x-icone nom="…">` (traits SVG, `aria-hidden`), `<x-pastille icone couleur [plein] [taille]>`
  (picto blanc sur fond plein, de la couleur sur fond teinté).
  Menu latéral `<x-menu-lateral>` (chaque lien : `icone` + `couleur`). `<x-admin.card icone="…" couleur="…">` teinte
  l'en-tête ; sans `icone`, en-tête blanc. `<x-badge-fichier :fichier>` : étiquette PDF/MP3…
- **Texte sur fond teinté** (`bg-edl-*/10` ou `/15`) : teintes `edl-*-fonce` (bleu, bleu-vert, jaune, orange, rose,
  violet), gardées à 4,5:1 par `AccessibiliteTest`.

