<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\WebhookEventResource;
use App\Models\WebhookEvent;
use App\Services\TicketTriageService;
use App\Services\WebhookSignatureVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookIngestController extends Controller
{
    public function ingest(
        Request $request,
        WebhookSignatureVerifier $verifier,
        TicketTriageService $triageService,
    ): JsonResponse {
        $started = hrtime(true);
        $rawPayload = $request->getContent();
        $signatureHeader = $request->header('X-Webhook-Signature');
        $signatureValid = $verifier->verify($rawPayload, $signatureHeader);

        $decoded = json_decode($rawPayload, true);
        if (! is_array($decoded)) {
            $decoded = ['raw' => $rawPayload];
        }

        $provider = (string) ($decoded['provider'] ?? $request->header('X-Webhook-Provider', 'fansapi'));
        $eventType = (string) ($decoded['event_type'] ?? $decoded['type'] ?? 'unknown.event');
        $externalId = isset($decoded['id']) ? (string) $decoded['id'] : null;

        $isFailurePayload = ($decoded['status'] ?? null) === 'failed'
            || str_ends_with($eventType, '.failed')
            || str_ends_with($eventType, '.timeout');

        $httpStatus = ! $signatureValid ? 401 : ($isFailurePayload ? 500 : 201);
        $errorMessage = ! $signatureValid
            ? 'Invalid HMAC-SHA256 webhook signature.'
            : (isset($decoded['error']) ? (string) $decoded['error'] : null);

        $elapsedMs = (int) round((hrtime(true) - $started) / 1_000_000);

        $event = WebhookEvent::create([
            'provider' => $provider,
            'event_type' => $eventType,
            'external_id' => $externalId,
            'signature_header' => $signatureHeader,
            'signature_valid' => $signatureValid,
            'headers' => collect($request->headers->all())
                ->map(fn (array $values) => implode(', ', $values))
                ->except(['authorization', 'cookie'])
                ->all(),
            'payload' => $decoded,
            'http_status' => $httpStatus,
            'processing_ms' => max(1, $elapsedMs),
            'replay_count' => 0,
            'error_message' => $errorMessage,
        ]);

        if (! $signatureValid) {
            return response()->json([
                'message' => 'Invalid webhook signature.',
                'event' => new WebhookEventResource($event),
            ], 401);
        }

        $createdTicket = null;
        if ($isFailurePayload && ($request->boolean('auto_ticket') || ($decoded['auto_ticket'] ?? false))) {
            $createdTicket = $triageService->createTicketFromWebhook($event);
        }

        return response()->json([
            'message' => 'Webhook event ingested.',
            'event' => new WebhookEventResource($event),
            'ticket_reference' => $createdTicket?->reference,
        ], 201);
    }

    public function replay(WebhookEvent $webhookEvent): JsonResponse
    {
        $webhookEvent->update([
            'replay_count' => $webhookEvent->replay_count + 1,
            'last_replayed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Webhook event replayed.',
            'event' => new WebhookEventResource($webhookEvent->fresh()),
        ]);
    }
}
