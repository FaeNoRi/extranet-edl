<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identité de la structure
    |--------------------------------------------------------------------------
    |
    | Coordonnées et informations affichées dans le pied de page de toutes
    | les pages (exigence du cahier des charges, §2). À compléter avec les
    | valeurs réelles fournies par l'École des Langues Grand Calais.
    |
    */

    'structure' => [
        'nom' => 'École des Langues Grand Calais',
        'forme_juridique' => env('EDL_FORME_JURIDIQUE', 'Association loi 1901'),
        'adresse' => env('EDL_ADRESSE', '3 rue Neuve, 62100 Calais'),
        'telephone' => env('EDL_TELEPHONE', '03 91 94 19 01'),
        'email' => env('EDL_EMAIL', 'contact@edl-grandcalais.com'),
        'siret' => env('EDL_SIRET', '830 076 238 00013'),
        'nda' => env('EDL_NDA', ''), // numéro de déclaration d'activité formation — à fournir
        'directeur_publication' => env('EDL_DIRECTEUR_PUBLICATION', ''), // à fournir
    ],

    /*
    |--------------------------------------------------------------------------
    | Mentions légales & RGPD
    |--------------------------------------------------------------------------
    */

    'legal' => [
        'hebergeur' => env('EDL_HEBERGEUR', 'OVH SAS — 2 rue Kellermann, 59100 Roubaix'),
        // Référent RGPD : à renseigner dans le .env de chaque environnement (jamais dans le dépôt public).
        'dpo_nom' => env('EDL_DPO_NOM', ''),
        'dpo_email' => env('EDL_DPO_EMAIL', ''),
        'conservation_op' => 'Comptes supprimés après la fermeture annuelle estivale.',
        'conservation_fpc' => 'Comptes supprimés au 31 décembre de l\'année suivant la fin de la formation.',
        'conservation_journal' => 'Journal des actions conservé 3 ans.',
        'conservation_sauvegardes' => 'Sauvegardes techniques chiffrées conservées 28 jours.',
        // Date (AAAA-MM-JJ) à laquelle le responsable de traitement a validé le registre RGPD.
        // Tant qu'elle est vide, le registre est présenté comme un projet.
        'registre_valide_le' => env('EDL_REGISTRE_VALIDE_LE', ''),
    ],

    /*
    | Fichiers d'import GESCOF téléversés mais non appliqués : supprimés au bout de N jours
    | (ils contiennent des noms et e-mails de stagiaires). Cf. commande edl:purge-imports.
    */
    'imports' => [
        'conservation_fichier_jours' => 7,
    ],

    /*
    | Horaires d'ouverture : jour => plage (ou null si fermé).
    */
    'horaires' => [
        'Lundi' => '08h30 – 12h30 · 13h30 – 18h30',
        'Mardi' => '08h30 – 12h30 · 13h30 – 18h30',
        'Mercredi' => '08h30 – 12h30 · 13h30 – 18h30',
        'Jeudi' => '08h30 – 12h30 · 13h30 – 18h30',
        'Vendredi' => '08h30 – 12h30 · 13h30 – 18h30',
        'Samedi' => '08h30 – 12h30 · 13h30 – 16h30',
        'Dimanche' => null,
    ],

    'liens' => [
        'site' => env('EDL_LIEN_SITE', 'https://ecoledeslangues-grandcalais.com'),
        'facebook' => env('EDL_LIEN_FACEBOOK', 'https://www.facebook.com/ecoledeslanguesgrandcalais/'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Bandeau de certifications / financeurs
    |--------------------------------------------------------------------------
    |
    | Logos affichés sur toutes les pages (cahier des charges §2). Fichiers
    | dans public/img/partenaires/. Chaque logo est encadré sur fond blanc
    | pour respecter sa charte.
    |
    */

    'financeurs' => [
        ['nom' => 'Ville de Calais', 'logo' => 'img/partenaires/ville-de-calais.png', 'url' => 'https://www.calais.fr/'],
        ['nom' => 'Agglomération Grand Calais Terres et Mers', 'logo' => 'img/partenaires/grand-calais.png', 'url' => 'https://www.grandcalais.fr/'],
        ['nom' => 'Dispositif Cités Éducatives', 'logo' => 'img/partenaires/cites-educatives.png', 'url' => 'https://anct.gouv.fr/programmes-dispositifs/politique-de-la-ville/dispositifs/cites-educatives'],
        ['nom' => 'Engagement Quartiers 2030', 'logo' => 'img/partenaires/quartiers-2030.png', 'url' => 'https://www.pas-de-calais.gouv.fr/Actions-de-l-Etat/Cohesion-Sociale-Politique-de-la-Ville/Politique-de-la-Ville/La-politique-de-la-ville-dans-le-Pas-de-Calais/2024-2030-Contrats-de-Ville-engagements-2030'],
        ['nom' => 'Préfecture du Pas-de-Calais', 'logo' => 'img/partenaires/prefet-pas-de-calais.png', 'url' => 'https://www.pas-de-calais.gouv.fr/'],
    ],

    'certifications' => [
        ['nom' => 'Qualiopi', 'logo' => 'img/partenaires/qualiopi.png', 'url' => 'https://travail-emploi.gouv.fr/qualiopi-marque-de-certification-qualite-des-prestataires-de-formation'],
        ['nom' => 'CLOE', 'logo' => 'img/partenaires/cloe.png', 'url' => 'https://certifications-cloe.com/'],
    ],

    'logo' => 'img/logo-edl.png',
    'favicon' => 'favicon.png',

    /*
    |--------------------------------------------------------------------------
    | Purges de comptes (cahier des charges §1.2)
    |--------------------------------------------------------------------------
    |
    | - OP : suppression des comptes après la fermeture annuelle estivale.
    |   `op_apres` = jour à partir duquel la purge OP peut s'exécuter (MM-JJ) ;
    |   sont supprimés les comptes OP dont toutes les sessions se sont terminées
    |   avant le 1er septembre de l'année en cours.
    | - FPC : suppression au 31/12 de l'année N des comptes dont les formations
    |   se sont terminées en N-1 (déclenchement manuel par l'admin ; une tâche
    |   planifiée le propose aussi au 31/12).
    |
    */

    'purges' => [
        'op_apres' => env('EDL_PURGE_OP_APRES', '08-01'),
        'fpc_le' => env('EDL_PURGE_FPC_LE', '12-31'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Planning des sessions
    |--------------------------------------------------------------------------
    |
    | Les dates d'une session sont générées depuis le jour cité dans son
    | intitulé (« … - Mercredi 14h à 15h »), une par semaine jusqu'à la fin de
    | l'année scolaire : ce jour de juillet (« MM-JJ »). Les administrateurs
    | décochent ensuite les jours sans cours.
    |
    */

    'planning' => [
        'fin' => env('EDL_PLANNING_FIN', '07-13'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Téléversements
    |--------------------------------------------------------------------------
    |
    | Extensions autorisées et taille maximale (Ko) pour les documents
    | administratifs et les ressources pédagogiques. Les fichiers exécutables
    | ou scripts sont refusés.
    |
    */

    // Envois aux stagiaires (liens d'accès, réinitialisation de mot de passe). Bloqués par défaut :
    // pendant la phase de test (import GESCOF réel), aucun e-mail ne doit partir vers un stagiaire,
    // quelle que soit l'action ou la configuration du serveur d'e-mail. À passer à true à l'ouverture.
    'envois' => [
        'stagiaires' => (bool) env('EDL_ENVOIS_STAGIAIRES', false),
    ],

    'uploads' => [
        'extensions' => [
            'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt',
            'ppt', 'pptx', 'odp', 'xls', 'xlsx', 'ods', 'csv',
            'jpg', 'jpeg', 'png', 'gif', 'webp',
            'mp3', 'wav', 'm4a', 'ogg',
            'mp4', 'webm', 'mov', 'avi',
            'zip',
        ],
        'taille_max_ko' => (int) env('EDL_UPLOAD_MAX_KO', 51200),
    ],

];
