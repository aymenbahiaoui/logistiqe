<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Anthropic (couche IA narrative — App\Services\Narrative)
    |--------------------------------------------------------------------------
    |
    | `enabled` is the "désactivé" half of Prompt 15's fallback contract:
    | when false (or when the key is missing), NarrativeService never
    | attempts an HTTP call and goes straight to the gabarit fallback — see
    | App\Services\Narrative\NarrativeService.
    |
    */
    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5'),
        'enabled' => env('ANTHROPIC_NARRATIVE_ENABLED', true),

        // Optional, in centimes per million tokens. Left null (unset) by
        // default rather than hardcoding a published rate that would
        // silently go stale — see App\Services\Narrative\CoutEstimator.
        'prix_entree_par_million_centimes' => env('ANTHROPIC_PRIX_ENTREE_PAR_MILLION_CENTIMES'),
        'prix_sortie_par_million_centimes' => env('ANTHROPIC_PRIX_SORTIE_PAR_MILLION_CENTIMES'),
    ],

];
