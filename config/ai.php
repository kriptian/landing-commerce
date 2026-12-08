<?php

return [
    'enabled' => (bool) env('AI_ENABLED', false),
    'provider' => env('AI_PROVIDER', 'gemini'),
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'endpoint' => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 45),
    ],
    'credits' => [
        'plans' => [
            'emprendedor' => (int) env('AI_CREDITS_EMPRENDEDOR', 20),
            'negociante' => (int) env('AI_CREDITS_NEGOCIANTE', 150),
            'creador_pdf' => (int) env('AI_CREDITS_CREADOR_PDF', 0),
        ],
        'features' => [
            'product_draft_text' => 1,
            'product_draft_image' => 3,
            'report_insight' => 5,
            'ondi_help' => 0,
        ],
    ],
    'costs' => [
        'input_micros_per_million_tokens' => (int) env('GEMINI_INPUT_COST_MICROS_PER_MILLION', 0),
        'output_micros_per_million_tokens' => (int) env('GEMINI_OUTPUT_COST_MICROS_PER_MILLION', 0),
    ],
];
