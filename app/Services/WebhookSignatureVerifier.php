<?php

namespace App\Services;

class WebhookSignatureVerifier
{
    public function sign(string $rawPayload, ?string $secret = null): string
    {
        $key = $secret ?? (string) config('supportpulse.webhook_secret', 'dev-webhook-secret');

        return hash_hmac('sha256', $rawPayload, $key);
    }

    public function verify(string $rawPayload, ?string $signatureHeader, ?string $secret = null): bool
    {
        if (blank($signatureHeader)) {
            return false;
        }

        $provided = trim((string) $signatureHeader);
        if (str_starts_with(strtolower($provided), 'sha256=')) {
            $provided = substr($provided, 7);
        }

        $expected = $this->sign($rawPayload, $secret);

        return hash_equals($expected, $provided);
    }
}
