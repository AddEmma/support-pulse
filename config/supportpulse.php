<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Webhook Signing Secret
    |--------------------------------------------------------------------------
    | Shared secret used for constant-time HMAC-SHA256 verification of inbound
    | webhook payloads sent to POST /api/v1/webhooks/ingest.
    */
    'webhook_secret' => env('WEBHOOK_SIGNING_SECRET', 'dev-webhook-secret'),

    /*
    |--------------------------------------------------------------------------
    | First-Response SLA Target (Minutes)
    |--------------------------------------------------------------------------
    | Default target for first customer-facing engineer response.
    */
    'sla_minutes' => (int) env('SUPPORTPULSE_SLA_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | AI Human-Handoff Confidence Threshold
    |--------------------------------------------------------------------------
    | AI drafts scoring below this percentage (0-100) are automatically flagged
    | for human review before sending.
    */
    'ai_handoff_threshold' => (int) env('AI_HANDOFF_THRESHOLD', 75),

    /*
    |--------------------------------------------------------------------------
    | AI Triage Driver
    |--------------------------------------------------------------------------
    | Supported: "rule" (zero-key deterministic analyzer), "http" (OpenAI/
    | Gemini-compatible chat completions endpoint with rule fallback).
    */
    'ai_driver' => env('AI_TRIAGE_DRIVER', 'rule'),

    'ai_http' => [
        'url' => env('AI_API_URL'),
        'key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('AI_TIMEOUT_SECONDS', 8),
    ],
];
