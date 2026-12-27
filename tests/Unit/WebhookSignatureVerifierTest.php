<?php

namespace Tests\Unit;

use App\Services\WebhookSignatureVerifier;
use PHPUnit\Framework\TestCase;

class WebhookSignatureVerifierTest extends TestCase
{
    public function test_verifies_valid_hmac_signature(): void
    {
        $verifier = new WebhookSignatureVerifier;
        $payload = '{"event_type":"invoice.payment_failed","id":"evt_1"}';
        $secret = 'test-secret-key';
        $sig = $verifier->sign($payload, $secret);

        $this->assertTrue($verifier->verify($payload, $sig, $secret));
        $this->assertTrue($verifier->verify($payload, 'sha256='.$sig, $secret));
    }

    public function test_rejects_invalid_or_missing_signature(): void
    {
        $verifier = new WebhookSignatureVerifier;
        $payload = '{"event_type":"invoice.payment_failed","id":"evt_1"}';

        $this->assertFalse($verifier->verify($payload, null, 'test-secret-key'));
        $this->assertFalse($verifier->verify($payload, '', 'test-secret-key'));
        $this->assertFalse($verifier->verify($payload, 'bad-signature', 'test-secret-key'));
        $this->assertFalse($verifier->verify($payload.' ', $verifier->sign($payload, 'test-secret-key'), 'test-secret-key'));
    }
}
