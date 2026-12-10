<?php

return [
    // The assistant inside the mail (write, reply, improve, translate, summarize). The provider and
    // its key live in Settings → AI; these are only the fixed endpoints.
    'oryksa_url' => env('OPENMERU_ORYKSA_AI_URL', 'https://app.oryksa.com/api/v1/openmeru/ai'),
    'oryksa_me_url' => env('OPENMERU_ORYKSA_ME_URL', 'https://app.oryksa.com/api/v1/openmeru/me'),
    'oryksa_signup' => env('OPENMERU_ORYKSA_SIGNUP_URL', 'https://app.oryksa.com/signup?from=openmeru'),
    // Optional overrides of the provider endpoints (a proxy, a compatible gateway, a test double).
    'endpoints' => [
        'openai' => env('OPENMERU_AI_OPENAI_URL'),
        'anthropic' => env('OPENMERU_AI_ANTHROPIC_URL'),
        'xai' => env('OPENMERU_AI_XAI_URL'),
        'openrouter' => env('OPENMERU_AI_OPENROUTER_URL'),
    ],
    'timeout' => 60,
];
