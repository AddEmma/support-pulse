@extends('layouts.app')

@section('title', 'Overview')
@section('header', 'Operations & AI Quality Overview')

@section('content')
    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Open Tickets</div>
            <div class="mt-2 text-3xl font-bold text-slate-900">{{ $metrics['open_tickets'] }}</div>
            <div class="mt-1 text-xs text-slate-500">
                L1: {{ $metrics['tickets_by_tier']['l1'] }} · L2: {{ $metrics['tickets_by_tier']['l2'] }} · L3: {{ $metrics['tickets_by_tier']['l3'] }}
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">1h SLA Compliance</div>
            <div class="mt-2 text-3xl font-bold {{ $metrics['sla_compliance_rate'] >= 90 ? 'text-emerald-600' : 'text-amber-600' }}">
                {{ $metrics['sla_compliance_rate'] }}%
            </div>
            <div class="mt-1 text-xs {{ $metrics['sla_breached_count'] > 0 ? 'text-rose-600 font-medium' : 'text-slate-500' }}">
                {{ $metrics['sla_breached_count'] }} breached
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">AI Draft Accuracy</div>
            <div class="mt-2 text-3xl font-bold text-indigo-600">{{ $metrics['ai_approval_rate'] }}%</div>
            <div class="mt-1 text-xs text-slate-500">
                {{ $metrics['ai_approved_drafts'] }} / {{ $metrics['ai_audited_drafts'] }} audited approved
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Human Handoff Rate</div>
            <div class="mt-2 text-3xl font-bold text-slate-900">{{ $metrics['ai_handoff_rate'] }}%</div>
            <div class="mt-1 text-xs text-slate-500">Flagged below {{ config('supportpulse.ai_handoff_threshold') }}% confidence</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Webhook Health</div>
            <div class="mt-2 text-3xl font-bold {{ $metrics['webhook_success_rate'] >= 80 ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ $metrics['webhook_success_rate'] }}%
            </div>
            <div class="mt-1 text-xs text-slate-500">
                {{ $metrics['webhooks_failed'] }} failed of {{ $metrics['webhooks_total'] }}
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        {{-- Open tickets needing attention --}}
        <section class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900">Priority Queue (Soonest SLA)</h2>
                <a href="{{ route('tickets.index') }}" class="text-xs font-medium text-indigo-600 hover:underline">View all →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($urgentTickets as $ticket)
                    <a href="{{ route('tickets.show', $ticket) }}" class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-slate-50 transition">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-slate-500">{{ $ticket->reference }}</span>
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $ticket->tier->badgeClasses() }}">{{ strtoupper($ticket->tier->value) }}</span>
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $ticket->priority->badgeClasses() }}">{{ $ticket->priority->label() }}</span>
                            </div>
                            <div class="text-sm font-medium text-slate-900 truncate mt-1">{{ $ticket->subject }}</div>
                        </div>
                        <span class="shrink-0 text-xs font-semibold {{ $ticket->isSlaBreached() ? 'text-rose-600' : 'text-slate-600' }}">
                            {{ $ticket->slaStatusLabel() }}
                        </span>
                    </a>
                @empty
                    <div class="px-5 py-8 text-sm text-slate-500 text-center">No open tickets right now.</div>
                @endforelse
            </div>
        </section>

        {{-- AI failure breakdown --}}
        <section class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-1">AI Failure Root Causes</h2>
            <p class="text-xs text-slate-500 mb-4">Every flagged AI draft logs a bug tag so prompts & KB stay sharp.</p>
            @php $maxCount = max(1, ...(array_values($metrics['ai_failure_breakdown']) ?: [1])); @endphp
            <div class="space-y-3">
                @forelse ($metrics['ai_failure_breakdown'] as $label => $count)
                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="font-medium text-slate-700">{{ $label }}</span>
                            <span class="font-semibold text-slate-900">{{ $count }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-rose-500" style="width: {{ round(($count / $maxCount) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="text-xs text-slate-500 py-4 text-center">No flagged AI drafts yet.</div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Recent failed webhooks --}}
    <section class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Recent Failed / Invalid Webhooks</h2>
            <a href="{{ route('webhooks.index', ['status' => 'failed']) }}" class="text-xs font-medium text-indigo-600 hover:underline">Inspect logs →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Provider / Event</th>
                        <th class="px-5 py-3">Signature</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Error</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentFailedWebhooks as $event)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <div class="font-medium text-slate-900">{{ $event->event_type }}</div>
                                <div class="text-xs text-slate-500">{{ $event->provider }} · {{ $event->external_id ?? '#'.$event->id }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $event->signature_valid ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $event->signature_valid ? 'Valid' : 'Invalid' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 font-mono text-xs">{{ $event->http_status }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600 max-w-xs truncate">{{ $event->error_message }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('webhooks.show', $event) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Inspect →</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500 text-xs">No failed webhooks.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
