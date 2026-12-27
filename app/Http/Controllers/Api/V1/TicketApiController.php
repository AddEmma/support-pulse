<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SupportTier;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Http\Resources\TicketMessageResource;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\TicketTriageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TicketApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $tickets = Ticket::query()
            ->with('messages')
            ->filter($request->only(['status', 'tier', 'priority', 'q']))
            ->latest()
            ->paginate((int) min(50, max(1, $request->integer('per_page', 15))));

        return TicketResource::collection($tickets);
    }

    public function store(StoreTicketRequest $request, TicketTriageService $triageService): JsonResponse
    {
        $data = $request->validated();

        $ticket = Ticket::create([
            'subject' => $data['subject'],
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'],
            'channel' => $data['channel'] ?? 'api',
            'body' => $data['body'],
            'priority' => $data['priority'] ?? TicketPriority::Medium->value,
            'tier' => $data['tier'] ?? SupportTier::L1->value,
            'status' => TicketStatus::Open,
            'assigned_to' => $request->user()?->id,
        ]);

        $ticket->messages()->create([
            'author_type' => 'customer',
            'author_name' => $ticket->customer_name,
            'body' => $ticket->body,
            'is_internal' => false,
        ]);

        if ($request->boolean('run_triage', false)) {
            $triageService->triage($ticket);
        }

        return (new TicketResource($ticket->fresh('messages')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Ticket $ticket): TicketResource
    {
        return new TicketResource($ticket->load('messages'));
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): TicketResource
    {
        $data = $request->validated();

        if (($data['status'] ?? null) === TicketStatus::Resolved->value && $ticket->resolved_at === null) {
            $data['resolved_at'] = now();
        }

        $ticket->update($data);

        return new TicketResource($ticket->fresh('messages'));
    }

    public function triage(Ticket $ticket, TicketTriageService $triageService): JsonResponse
    {
        $draft = $triageService->triage($ticket);

        return response()->json([
            'message' => 'AI triage draft generated.',
            'draft' => new TicketMessageResource($draft),
            'ticket' => new TicketResource($ticket->fresh('messages')),
        ], 201);
    }
}
