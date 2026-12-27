@extends('layouts.app')

@section('title', $ticket->reference)
@section('header', $ticket->reference.' — '.$ticket->subject)

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Conversation & AI drafts --}}
        <div class="lg:col-span-2 space-y-5">
            @foreach ($ticket->messages as $msg)
                @if ($msg->isAiDraft())
                    <article class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-indigo-900">SupportPulse AI Draft</span>
                                <span class="inline-flex rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
                                    {{ $msg->ai_confidence }}% confidence
                                </span>
                                @if ($msg->requires_human_handoff)
                                    <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                        Human Handoff Recommended
                                    </span>
                                @endif
                            </div>
                            <span class="text-xs font-semibold {{ $msg->audit_verdict?->value === 'approved' ? 'text-emerald-700' : ($msg->audit_verdict?->value === 'needs_fix' ? 'text-rose-700' : 'text-slate-600') }}">
                                {{ $msg->audit_verdict?->label() }}
                                @if ($msg->failure_reason) · {{ $msg->failure_reason->label() }} @endif
                            </span>
                        </div>

                        <div class="text-sm text-slate-800 whitespace-pre-line bg-white rounded-lg border border-indigo-100 p-4">{{ $msg->body }}</div>

                        @if ($msg->audit_notes)
                            <div class="mt-2 text-xs text-slate-600"><strong>Reasoning / Notes:</strong> {{ $msg->audit_notes }}</div>
                        @endif

                        @if ($msg->audit_verdict?->value === 'pending')
                            <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-3 pt-3 border-t border-indigo-200/70">
                                <form method="POST" action="{{ route('tickets.drafts.audit', [$ticket, $msg]) }}">
                                    @csrf
                                    <input type="hidden" name="verdict" value="approved">
                                    <button type="submit" class="w-full rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-500 cursor-pointer">
                                        Approve & Send Reply
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('tickets.drafts.audit', [$ticket, $msg]) }}" class="space-y-2">
                                    @csrf
                                    <input type="hidden" name="verdict" value="needs_fix">
                                    <select name="failure_reason" required class="w-full rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs">
                                        <option value="">Select failure root cause...</option>
                                        @foreach ($failureReasons as $reason)
                                            <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="audit_notes" placeholder="Optional note for KB/prompt fix..."
                                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                    <button type="submit" class="w-full rounded-lg bg-rose-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-rose-500 cursor-pointer">
                                        Flag as Needs Fix
                                    </button>
                                </form>
                            </div>
                        @endif
                    </article>
                @else
                    <article class="rounded-xl border {{ $msg->is_internal ? 'border-amber-200 bg-amber-50' : ($msg->author_type === 'agent' ? 'border-slate-200 bg-white' : 'border-slate-200 bg-white') }} p-5">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="flex items-center gap-2 text-xs">
                                <span class="font-semibold text-slate-900">{{ $msg->author_name }}</span>
                                <span class="text-slate-500">
                                    {{ $msg->is_internal ? 'Internal Engineering Note' : ucfirst($msg->author_type) }}
                                </span>
                            </div>
                            <span class="text-xs text-slate-400">{{ $msg->created_at?->diffForHumans() }}</span>
                        </div>
                        <div class="text-sm text-slate-800 whitespace-pre-line">{{ $msg->body }}</div>
                    </article>
                @endif
            @endforeach

            {{-- Reply / Internal note composer --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <h2 class="text-sm font-semibold text-slate-900 mb-3">Add Reply or Internal Note</h2>
                <form method="POST" action="{{ route('tickets.messages.store', $ticket) }}" class="space-y-3">
                    @csrf
                    <textarea name="body" rows="4" required placeholder="Write a customer reply or internal debugging note..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="flex items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" name="is_internal" value="1" class="rounded border-slate-300 text-amber-600">
                            Internal engineering note (won't notify customer or trigger first-response SLA)
                        </label>
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">
                            Post Message
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Sidebar controls --}}
        <aside class="space-y-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3 text-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-500">Status</span>
                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">{{ $ticket->status->label() }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-500">Tier</span>
                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->tier->badgeClasses() }}">{{ $ticket->tier->label() }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-500">Priority</span>
                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->priority->badgeClasses() }}">{{ $ticket->priority->label() }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-500">1h SLA</span>
                    <span class="text-xs font-semibold {{ $ticket->isSlaBreached() ? 'text-rose-600' : 'text-emerald-700' }}">{{ $ticket->slaStatusLabel() }}</span>
                </div>
                <div class="pt-2 border-t border-slate-100 text-xs text-slate-600 space-y-1">
                    <div><strong>Customer:</strong> {{ $ticket->customer_name }}</div>
                    <div><strong>Email:</strong> {{ $ticket->customer_email }}</div>
                    <div><strong>Channel:</strong> {{ ucfirst($ticket->channel) }}</div>
                    @if ($ticket->category)
                        <div><strong>Category:</strong> {{ $ticket->category }}</div>
                    @endif
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-2.5">
                <form method="POST" action="{{ route('tickets.triage', $ticket) }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                        Run AI Triage Draft
                    </button>
                </form>

                @if ($ticket->tier->next())
                    <form method="POST" action="{{ route('tickets.escalate', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full rounded-lg border border-violet-300 bg-violet-50 px-3 py-2 text-xs font-semibold text-violet-700 hover:bg-violet-100 cursor-pointer">
                            Escalate to {{ $ticket->tier->next()->label() }}
                        </button>
                    </form>
                @endif

                @if ($ticket->status->value !== 'resolved')
                    <form method="POST" action="{{ route('tickets.resolve', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 cursor-pointer">
                            Mark as Resolved
                        </button>
                    </form>
                @endif
            </div>

            @if ($ticket->webhookEvent)
                <div class="bg-white rounded-xl border border-slate-200 p-5 text-xs">
                    <div class="font-semibold text-slate-900 mb-1">Linked Webhook Event</div>
                    <div class="text-slate-600">{{ $ticket->webhookEvent->provider }} · {{ $ticket->webhookEvent->event_type }}</div>
                    <a href="{{ route('webhooks.show', $ticket->webhookEvent) }}" class="mt-2 inline-block font-semibold text-indigo-600 hover:underline">
                        Inspect payload →
                    </a>
                </div>
            @endif
        </aside>
    </div>
@endsection
