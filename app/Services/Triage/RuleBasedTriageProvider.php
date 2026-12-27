<?php

namespace App\Services\Triage;

use App\Contracts\TriageProviderInterface;
use App\Data\TriageResult;
use App\Enums\SupportTier;
use App\Enums\TicketPriority;
use App\Models\Ticket;

class RuleBasedTriageProvider implements TriageProviderInterface
{
    public function analyze(Ticket $ticket): TriageResult
    {
        $threshold = (int) config('supportpulse.ai_handoff_threshold', 75);
        $webhook = $ticket->webhookEvent;
        $haystack = strtolower(implode(' ', array_filter([
            $ticket->subject,
            $ticket->body,
            $webhook?->event_type,
            $webhook?->error_message,
        ])));

        if ($this->matchesAny($haystack, ['hmac', 'signature', 'x-webhook-signature', 'invalid signature'])) {
            return $this->makeResult(
                category: 'webhook',
                priority: TicketPriority::High,
                tier: SupportTier::L2,
                confidence: 88,
                threshold: $threshold,
                reasoning: 'Detected webhook signature / HMAC verification keywords.',
                draftReply: "Hi {$ticket->customer_name},\n\nThanks for reaching out about webhook signature verification. Please double-check that you compute the HMAC-SHA256 digest over the exact raw HTTP request body (before JSON parsing) using your active signing secret, and compare it with the `X-Webhook-Signature` header in constant time.\n\nIf you rotated your secret recently, please re-send a test event from the Webhooks panel and share the failing event ID so we can inspect the exact delivery log together.\n\nBest,\nSupportPulse Team",
            );
        }

        if ($this->matchesAny($haystack, ['429', 'rate limit', 'too many requests', 'throttle'])) {
            return $this->makeResult(
                category: 'rate_limit',
                priority: TicketPriority::Medium,
                tier: SupportTier::L1,
                confidence: 90,
                threshold: $threshold,
                reasoning: 'Detected HTTP 429 / rate-limiting issue with clear remediation path.',
                draftReply: "Hi {$ticket->customer_name},\n\nHTTP 429 responses indicate your integration briefly exceeded the per-minute API rate limit. We recommend adding exponential backoff with jitter whenever you receive a `429`, honoring the `Retry-After` header, and batching polling requests where possible.\n\nIf your workload legitimately needs higher burst capacity, reply with your target requests/minute and we can review your tier limits.\n\nBest,\nSupportPulse Team",
            );
        }

        if ($this->matchesAny($haystack, ['401', '403', 'api key', 'bearer', 'token', 'unauthorized', 'forbidden'])) {
            return $this->makeResult(
                category: 'auth',
                priority: TicketPriority::High,
                tier: SupportTier::L1,
                confidence: 86,
                threshold: $threshold,
                reasoning: 'Detected API authentication / authorization issue.',
                draftReply: "Hi {$ticket->customer_name},\n\nA 401/403 response typically means the API token is missing, expired, or scoped to a different environment. Please confirm you are sending `Authorization: Bearer <token>` over HTTPS, verify the token has not been revoked, and check that the requested resource belongs to the same account.\n\nNever paste your full secret token here—sharing the first 6 characters and timestamp of the failing request is enough for us to verify server-side logs.\n\nBest,\nSupportPulse Team",
            );
        }

        if ($this->matchesAny($haystack, ['stripe', 'invoice', 'payment', 'subscription', 'refund', 'past_due', 'billing'])) {
            return $this->makeResult(
                category: 'billing',
                priority: TicketPriority::High,
                tier: SupportTier::L1,
                confidence: 82,
                threshold: $threshold,
                reasoning: 'Detected billing/Stripe subscription inquiry.',
                draftReply: "Hi {$ticket->customer_name},\n\nThanks for flagging this billing issue. I'm checking the latest Stripe invoice and subscription webhook status on your account now. If a renewal payment failed (`past_due`), updating the default payment method in your billing settings will automatically trigger a retry.\n\nPlease share the invoice ID or charge date if you'd like us to verify a specific transaction immediately.\n\nBest,\nSupportPulse Team",
            );
        }

        if ($this->matchesAny($haystack, ['500', '502', '503', '504', 'timeout', 'exception', 'crash', 'stack trace', 'outage'])) {
            return $this->makeResult(
                category: 'bug',
                priority: TicketPriority::Urgent,
                tier: SupportTier::L3,
                confidence: 62,
                threshold: $threshold,
                reasoning: 'Server error / timeout requires L3 engineering log verification before sending.',
                draftReply: "Hi {$ticket->customer_name},\n\nWe're investigating the server error/timeout you reported and have escalated this to our engineering team for priority review. Could you share the failing endpoint URL, approximate UTC timestamp, and any request ID from the response headers?\n\nWe'll follow up as soon as we pinpoint the root cause.\n\nBest,\nSupportPulse Team",
            );
        }

        return $this->makeResult(
            category: 'general',
            priority: TicketPriority::Medium,
            tier: SupportTier::L2,
            confidence: 58,
            threshold: $threshold,
            reasoning: 'Ambiguous or custom integration request — human engineer review recommended.',
            draftReply: "Hi {$ticket->customer_name},\n\nThanks for reaching out—we've reviewed your note and routed it to a technical support engineer so we can give you an accurate answer tailored to your setup. If you have a sample request payload or error response handy, feel free to reply with it (removing any API keys).\n\nBest,\nSupportPulse Team",
        );
    }

    /**
     * @param  array<int, string>  $needles
     */
    private function matchesAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function makeResult(
        string $category,
        TicketPriority $priority,
        SupportTier $tier,
        int $confidence,
        int $threshold,
        string $reasoning,
        string $draftReply,
    ): TriageResult {
        return new TriageResult(
            category: $category,
            priority: $priority,
            tier: $tier,
            confidence: $confidence,
            requiresHumanHandoff: $confidence < $threshold,
            draftReply: $draftReply,
            reasoning: $reasoning,
        );
    }
}
