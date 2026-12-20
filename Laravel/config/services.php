<?php

return [
    // AI assistant and AI translation of DB content (OpenAI-compatible API; default Google Gemini free tier)
    // Google Search Console verification code (meta tag), empty = none
    'google' => ['verification' => env('GOOGLE_SITE_VERIFICATION')],
    // IndexNow (Bing, Yandex): key served at /indexnow.txt, php artisan de:indexnow sends the sitemap pages
    'indexnow' => env('INDEXNOW_KEY'),

    'ai' => [
        'key' => env('AI_API_KEY'),
        'base_url' => env('AI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta/openai/'),
        'model' => env('AI_MODEL', 'gemini-3.8-flash'),
        'max_tokens' => (int)env('AI_MAX_TOKENS', 900),
        'temperature' => (float)env('AI_TEMPERATURE', 0.4),
        // Gemini "thinking": none = short direct answers (otherwise drafts can leak into the reply); empty = not sent (e.g. OpenAI gpt-4.1)
        'reasoning_effort' => env('AI_REASONING_EFFORT', 'none'),
        // used when the main model is overloaded (503) or fails; faster, a bit simpler answers
        'fallback_model' => env('AI_FALLBACK_MODEL', 'gemini-3.5-flash-lite'),
        'daily_per_user' => (int)env('AI_DAILY_PER_USER', 20),
        'daily_per_ip' => (int)env('AI_DAILY_PER_IP', 60),
        'per_minute' => (int)env('AI_PER_MINUTE', 5),
        'daily_limit' => (int)env('AI_DAILY_LIMIT', 900),
    ],

    // WebRTC calls: STUN + TURN relay (see SiteController::iceServers)
    'call' => [
        'ice_servers' => env('CALL_ICE_SERVERS'),
        'cf_turn_key_id' => env('CF_TURN_KEY_ID'),
        'cf_turn_api_token' => env('CF_TURN_API_TOKEN'),
        'turn_urls' => env('TURN_URLS'),
        'turn_username' => env('TURN_USERNAME'),
        'turn_credential' => env('TURN_CREDENTIAL'),
    ],

    // Web push for the chat (VAPID)
    'push' => [
        'public_key' => env('PUSH_PUBLIC_KEY'),
        'private_key' => env('PUSH_PRIVATE_KEY'),
        'subject' => env('PUSH_SUBJECT', 'mailto:info@doctorengine.az'),
    ],

    // Mobile push (FCM HTTP v1 / APNs) — optional
    'mobile_push' => [
        'fcm_project_id' => env('FCM_PROJECT_ID'),
        'fcm_service_account' => env('FCM_SERVICE_ACCOUNT'),   // path to the JSON key
        'apns_key_id' => env('APNS_KEY_ID'),
        'apns_team_id' => env('APNS_TEAM_ID'),
        'apns_bundle_id' => env('APNS_BUNDLE_ID'),
        'apns_key' => env('APNS_KEY'),                         // path to the .p8 file
        'apns_production' => (bool)env('APNS_PRODUCTION', true),
    ],
];
