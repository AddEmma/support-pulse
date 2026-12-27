<?php

namespace Database\Seeders;

use App\Enums\AiAuditVerdict;
use App\Enums\AiFailureReason;
use App\Enums\SupportTier;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\WebhookSignatureVerifier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $engineer = User::firstOrCreate(
            ['email' => 'demo@supportpulse.dev'],
            [
                'name' => 'Emmanuel Brenyah Addae',
                'password' => Hash::make('password'),
            ],
        );

        $verifier = app(WebhookSignatureVerifier::class);

        $webhookData = [
            ['provider' => 'fansapi', 'event_type' => 'webhook.delivery_timeout', 'external_id' => 'evt_fa_9001', 'valid' => true, 'status' => 504, 'ms' => 5012, 'error' => 'Upstream endpoint timed out after 5000ms', 'payload' => ['status' => 'failed', 'endpoint' => 'https://agency.example/hooks/fansapi', 'attempt' => 3]],
            ['provider' => 'stripe', 'event_type' => 'invoice.payment_failed', 'external_id' => 'evt_st_4412', 'valid' => true, 'status' => 402, 'ms' => 148, 'error' => 'Card declined (insufficient_funds)', 'payload' => ['status' => 'failed', 'invoice' => 'in_1Q9xDemo', 'customer_email' => 'billing@creatorlab.io']],
            ['provider' => 'fansapi', 'event_type' => 'api.rate_limit_exceeded', 'external_id' => 'evt_fa_9002', 'valid' => true, 'status' => 429, 'ms' => 34, 'error' => 'Exceeded 120 req/min burst quota', 'payload' => ['status' => 'failed', 'limit' => 120, 'window' => '60s']],
            ['provider' => 'fansapi', 'event_type' => 'webhook.signature_probe', 'external_id' => 'evt_fa_9003', 'valid' => false, 'status' => 401, 'ms' => 7, 'error' => 'Invalid HMAC-SHA256 webhook signature.', 'payload' => ['source_ip' => '203.0.113.42', 'note' => 'Bad signature header']],
            ['provider' => 'stripe', 'event_type' => 'invoice.payment_succeeded', 'external_id' => 'evt_st_4413', 'valid' => true, 'status' => 200, 'ms' => 86, 'error' => null, 'payload' => ['status' => 'ok', 'amount_paid' => 19900, 'currency' => 'usd']],
            ['provider' => 'fansapi', 'event_type' => 'creator.media_synced', 'external_id' => 'evt_fa_9004', 'valid' => true, 'status' => 200, 'ms' => 112, 'error' => null, 'payload' => ['status' => 'ok', 'items_synced' => 24]],
            ['provider' => 'fansapi', 'event_type' => 'api.token_rotated', 'external_id' => 'evt_fa_9005', 'valid' => true, 'status' => 200, 'ms' => 61, 'error' => null, 'payload' => ['status' => 'ok', 'token_prefix' => 'fapi_live_']],
            ['provider' => 'stripe', 'event_type' => 'customer.subscription.updated', 'external_id' => 'evt_st_4414', 'valid' => true, 'status' => 200, 'ms' => 94, 'error' => null, 'payload' => ['status' => 'ok', 'plan' => 'growth_monthly']],
        ];

        $events = [];
        foreach ($webhookData as $index => $row) {
            $raw = json_encode($row['payload']) ?: '{}';
            $events[] = WebhookEvent::create([
                'provider' => $row['provider'],
                'event_type' => $row['event_type'],
                'external_id' => $row['external_id'],
                'signature_header' => $row['valid'] ? $verifier->sign($raw) : 'deadbeef_invalid_sig',
                'signature_valid' => $row['valid'],
                'headers' => [
                    'content-type' => 'application/json',
                    'x-webhook-provider' => $row['provider'],
                    'user-agent' => ucfirst($row['provider']).'-Dispatcher/2.1',
                ],
                'payload' => $row['payload'],
                'http_status' => $row['status'],
                'processing_ms' => $row['ms'],
                'replay_count' => $index === 0 ? 2 : 0,
                'last_replayed_at' => $index === 0 ? now()->subMinutes(18) : null,
                'error_message' => $row['error'],
                'created_at' => now()->subMinutes(15 * (count($webhookData) - $index)),
            ]);
        }

        $ticketSpecs = [
            [
                'ref' => 'SUP-1001', 'subject' => 'Webhook signature check fails after secret rotation', 'name' => 'Maya Lin', 'email' => 'maya@pulsemedia.dev',
                'channel' => 'telegram', 'status' => TicketStatus::AiDrafted, 'priority' => TicketPriority::High, 'tier' => SupportTier::L2, 'category' => 'webhook',
                'body' => 'After rotating our signing secret, every X-Webhook-Signature comparison returns false on our Node server.',
                'webhook_id' => $events[3]->id, 'sla_offset' => 28, 'responded' => false,
                'ai' => ['confidence' => 88, 'verdict' => AiAuditVerdict::Pending, 'reason' => null, 'notes' => 'Matched HMAC signature troubleshooting playbook.', 'body' => "Hi Maya,\n\nPlease make sure you compute HMAC-SHA256 over the exact raw request body buffer (before express.json parses it) using the newly rotated secret, and compare with `X-Webhook-Signature` via `crypto.timingSafeEqual`.\n\nIf it still fails, share the latest failing event ID and we'll inspect the delivery header together.\n\nBest,\nSupportPulse Team"],
            ],
            [
                'ref' => 'SUP-1002', 'subject' => '504 timeout on webhook deliveries to EU endpoint', 'name' => 'Jonas Berg', 'email' => 'jonas@nordicagency.io',
                'channel' => 'webhook', 'status' => TicketStatus::EscalatedL3, 'priority' => TicketPriority::Urgent, 'tier' => SupportTier::L3, 'category' => 'bug',
                'body' => 'Our webhook receiver has timed out 3 times in the past hour with HTTP 504 on creator.media_synced events.',
                'webhook_id' => $events[0]->id, 'sla_offset' => -18, 'responded' => false,
                'ai' => ['confidence' => 62, 'verdict' => AiAuditVerdict::NeedsFix, 'reason' => AiFailureReason::UnclearSteps, 'notes' => 'AI draft omitted timeout retry window details.', 'body' => "Hi Jonas,\n\nWe're looking into the 504 timeouts and have escalated to L3 Engineering. Can you share your endpoint region?\n\nBest,\nSupportPulse Team"],
            ],
            [
                'ref' => 'SUP-1003', 'subject' => 'HTTP 429 rate limit during bulk creator sync', 'name' => 'Priya Patel', 'email' => 'priya@starlightcrm.com',
                'channel' => 'email', 'status' => TicketStatus::AwaitingCustomer, 'priority' => TicketPriority::Medium, 'tier' => SupportTier::L1, 'category' => 'rate_limit',
                'body' => 'Our nightly sync job hits 429 Too Many Requests after about 120 calls.',
                'webhook_id' => $events[2]->id, 'sla_offset' => 45, 'responded' => true,
                'ai' => ['confidence' => 91, 'verdict' => AiAuditVerdict::Approved, 'reason' => null, 'notes' => 'Clean, accurate Retry-After guidance.', 'body' => "Hi Priya,\n\nHTTP 429 means your sync job hit the 120 req/min burst quota. Please add exponential backoff respecting the `Retry-After` header, or reply with your target throughput so we can discuss a higher tier.\n\nBest,\nSupportPulse Team"],
            ],
            [
                'ref' => 'SUP-1004', 'subject' => 'Stripe invoice.payment_failed did not downgrade workspace', 'name' => 'David Ortiz', 'email' => 'david@creatorops.co',
                'channel' => 'email', 'status' => TicketStatus::Resolved, 'priority' => TicketPriority::High, 'tier' => SupportTier::L1, 'category' => 'billing',
                'body' => 'Customer card failed on renewal (in_1Q9xDemo), but their API token remained active.',
                'webhook_id' => $events[1]->id, 'sla_offset' => 30, 'responded' => true, 'resolved' => true,
                'ai' => ['confidence' => 84, 'verdict' => AiAuditVerdict::Approved, 'reason' => null, 'notes' => 'Verified Stripe grace-period policy.', 'body' => "Hi David,\n\nBy design, subscriptions enter a 72-hour grace period after `invoice.payment_failed` so live integrations don't break instantly while customers update their card.\n\nBest,\nSupportPulse Team"],
            ],
            [
                'ref' => 'SUP-1005', 'subject' => '401 Unauthorized using newly generated Bearer token', 'name' => 'Liam O’Connor', 'email' => 'liam@devstudio.ie',
                'channel' => 'api', 'status' => TicketStatus::AiDrafted, 'priority' => TicketPriority::High, 'tier' => SupportTier::L1, 'category' => 'auth',
                'body' => 'Created a fresh token in staging and getting 401 when calling the production endpoint.',
                'webhook_id' => null, 'sla_offset' => 39, 'responded' => false,
                'ai' => ['confidence' => 87, 'verdict' => AiAuditVerdict::Pending, 'reason' => null, 'notes' => 'Likely staging/production env mismatch.', 'body' => "Hi Liam,\n\nStaging tokens aren't valid against the production API base URL. Please generate a live token under Production Settings and retry with `Authorization: Bearer <token>`.\n\nBest,\nSupportPulse Team"],
            ],
            [
                'ref' => 'SUP-1006', 'subject' => 'Need custom pagination cursor example for PHP/Laravel', 'name' => 'Sara Kim', 'email' => 'sara@kpopdata.kr',
                'channel' => 'email', 'status' => TicketStatus::Open, 'priority' => TicketPriority::Low, 'tier' => SupportTier::L2, 'category' => 'general',
                'body' => 'Do you have a Laravel Http::pool snippet showing cursor pagination without duplicates?',
                'webhook_id' => null, 'sla_offset' => 52, 'responded' => false,
                'ai' => ['confidence' => 56, 'verdict' => AiAuditVerdict::NeedsFix, 'reason' => AiFailureReason::MissingKb, 'notes' => 'No Laravel cursor pagination doc in KB yet.', 'body' => "Hi Sara,\n\nWe'll send over a Laravel snippet shortly.\n\nBest,\nSupportPulse Team"],
            ],
            [
                'ref' => 'SUP-1007', 'subject' => 'Duplicate webhook events received after 502 spike', 'name' => 'Alex Novak', 'email' => 'alex@agencystack.de',
                'channel' => 'telegram', 'status' => TicketStatus::Resolved, 'priority' => TicketPriority::Medium, 'tier' => SupportTier::L2, 'category' => 'webhook',
                'body' => 'We saw the same event ID twice during your retry window. Are deliveries idempotent?',
                'webhook_id' => null, 'sla_offset' => 25, 'responded' => true, 'resolved' => true,
                'ai' => ['confidence' => 89, 'verdict' => AiAuditVerdict::Approved, 'reason' => null, 'notes' => 'Accurate idempotency explanation.', 'body' => "Hi Alex,\n\nYes—webhooks follow at-least-once delivery. Store each event `id` (e.g., `evt_...`) and skip duplicates on replay for clean idempotent processing.\n\nBest,\nSupportPulse Team"],
            ],
            [
                'ref' => 'SUP-1008', 'subject' => 'Refund request for duplicate May seat charge', 'name' => 'Hannah Brooks', 'email' => 'hannah@talentflow.uk',
                'channel' => 'email', 'status' => TicketStatus::Resolved, 'priority' => TicketPriority::Medium, 'tier' => SupportTier::L1, 'category' => 'billing',
                'body' => 'We removed a seat before renewal and got charged twice on the Stripe invoice.',
                'webhook_id' => null, 'sla_offset' => 35, 'responded' => true, 'resolved' => true,
                'ai' => ['confidence' => 64, 'verdict' => AiAuditVerdict::NeedsFix, 'reason' => AiFailureReason::WrongEscalation, 'notes' => 'AI should escalate billing refunds to L2/finance review.', 'body' => "Hi Hannah,\n\nYour refund has been automatically processed.\n\nBest,\nSupportPulse Team"],
            ],
            [
                'ref' => 'SUP-1009', 'subject' => 'Cursor returns empty page after filtering by date', 'name' => 'Kenji Sato', 'email' => 'kenji@mediaflow.jp',
                'channel' => 'api', 'status' => TicketStatus::EscalatedL3, 'priority' => TicketPriority::High, 'tier' => SupportTier::L3, 'category' => 'bug',
                'body' => 'Passing `created_after` in UTC+9 offset returns 0 results even though records exist.',
                'webhook_id' => null, 'sla_offset' => 14, 'responded' => false,
                'ai' => ['confidence' => 60, 'verdict' => AiAuditVerdict::NeedsFix, 'reason' => AiFailureReason::Hallucination, 'notes' => 'AI invented a non-existent query param `timezone=`.', 'body' => "Hi Kenji,\n\nTry adding `&timezone=Asia/Tokyo` to your query string.\n\nBest,\nSupportPulse Team"],
            ],
            [
                'ref' => 'SUP-1010', 'subject' => 'How to verify webhook payloads inside Laravel middleware', 'name' => 'Chidi Eze', 'email' => 'chidi@naijacloud.ng',
                'channel' => 'email', 'status' => TicketStatus::AwaitingCustomer, 'priority' => TicketPriority::Low, 'tier' => SupportTier::L1, 'category' => 'webhook',
                'body' => 'Is there a simple middleware example using hash_equals in Laravel?',
                'webhook_id' => null, 'sla_offset' => 42, 'responded' => true,
                'ai' => ['confidence' => 92, 'verdict' => AiAuditVerdict::Approved, 'reason' => null, 'notes' => 'Matched exact Laravel HMAC guide.', 'body' => "Hi Chidi,\n\nRead `\$request->getContent()` (raw body), compute `hash_hmac('sha256', \$raw, config('supportpulse.webhook_secret'))`, and compare against `\$request->header('X-Webhook-Signature')` using `hash_equals`.\n\nBest,\nSupportPulse Team"],
            ],
            [
                'ref' => 'SUP-1011', 'subject' => 'API response latency jumped on /creator/stats', 'name' => 'Elena Rossi', 'email' => 'elena@socialhub.it',
                'channel' => 'telegram', 'status' => TicketStatus::Open, 'priority' => TicketPriority::High, 'tier' => SupportTier::L2, 'category' => 'bug',
                'body' => 'P95 response time went from ~220ms to 1.8s since 14:00 UTC.',
                'webhook_id' => null, 'sla_offset' => 19, 'responded' => false,
                'ai' => null,
            ],
            [
                'ref' => 'SUP-1012', 'subject' => 'Onboarding checklist for new agency developer team', 'name' => 'Tom Harris', 'email' => 'tom@brighttalent.us',
                'channel' => 'email', 'status' => TicketStatus::Resolved, 'priority' => TicketPriority::Low, 'tier' => SupportTier::L1, 'category' => 'general',
                'body' => 'We just signed up—can you send a quick checklist for our two devs starting Monday?',
                'webhook_id' => null, 'sla_offset' => 40, 'responded' => true, 'resolved' => true,
                'ai' => ['confidence' => 83, 'verdict' => AiAuditVerdict::Approved, 'reason' => null, 'notes' => 'Clear onboarding steps.', 'body' => "Hi Tom,\n\nWelcome aboard! Start by creating a staging token, registering one test webhook endpoint, and running our signed health-check event.\n\nBest,\nSupportPulse Team"],
            ],
        ];

        foreach ($ticketSpecs as $spec) {
            $isResponded = $spec['responded'] ?? false;
            $isResolved = $spec['resolved'] ?? false;

            $ticket = Ticket::create([
                'reference' => $spec['ref'],
                'subject' => $spec['subject'],
                'customer_name' => $spec['name'],
                'customer_email' => $spec['email'],
                'channel' => $spec['channel'],
                'body' => $spec['body'],
                'status' => $spec['status'],
                'priority' => $spec['priority'],
                'tier' => $spec['tier'],
                'category' => $spec['category'],
                'assigned_to' => $engineer->id,
                'webhook_event_id' => $spec['webhook_id'],
                'first_responded_at' => $isResponded ? now()->subMinutes(12) : null,
                'sla_due_at' => now()->addMinutes($spec['sla_offset']),
                'resolved_at' => $isResolved ? now()->subMinutes(5) : null,
            ]);

            $ticket->messages()->create([
                'author_type' => 'customer',
                'author_name' => $ticket->customer_name,
                'body' => $ticket->body,
                'is_internal' => false,
            ]);

            if ($spec['ai'] !== null) {
                $ticket->messages()->create([
                    'author_type' => 'ai_draft',
                    'author_name' => 'SupportPulse AI',
                    'body' => $spec['ai']['body'],
                    'is_internal' => false,
                    'ai_confidence' => $spec['ai']['confidence'],
                    'requires_human_handoff' => $spec['ai']['confidence'] < (int) config('supportpulse.ai_handoff_threshold', 75),
                    'audit_verdict' => $spec['ai']['verdict'],
                    'failure_reason' => $spec['ai']['reason'],
                    'audit_notes' => $spec['ai']['notes'],
                ]);

                if ($isResponded && $spec['ai']['verdict'] === AiAuditVerdict::Approved) {
                    $ticket->messages()->create([
                        'author_type' => 'agent',
                        'author_name' => $engineer->name,
                        'body' => $spec['ai']['body'],
                        'is_internal' => false,
                    ]);
                }
            }
        }
    }
}
