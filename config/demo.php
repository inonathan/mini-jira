<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Démonstration publique
    |--------------------------------------------------------------------------
    |
    | Quand elle est activée, le bouton « Essayer la démo » crée pour chaque
    | visiteur un espace temporaire (compte, équipe fictive, tickets d'exemple).
    | La commande `demo:purge` supprime les espaces expirés.
    |
    */

    'enabled' => filter_var(env('DEMO_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    // Durée de vie d'un espace de démonstration, en heures.
    'lifetime_hours' => (int) env('DEMO_LIFETIME_HOURS', 4),

    // Nombre maximal d'espaces actifs en même temps.
    'max_live' => (int) env('DEMO_MAX_LIVE', 30),

    // Nombre maximal d'espaces créés par adresse IP et par heure.
    'per_hour' => (int) env('DEMO_PER_HOUR', 5),

    // Pièces jointes qu'un visiteur peut téléverser dans son espace.
    'max_attachments' => 5,

];
