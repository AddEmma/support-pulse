@extends('layouts.app')

@section('title', 'Tickets')
@section('header', 'Support Ticket Queue')

@section('content')
    <form method="GET" action="{{ route('tickets.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search reference, subject, email..."
               class="rounded-lg border border-slate-300 px-3 py-2 text-sm lg:col-span-2">

        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">All statuses</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>

        <select name="tier" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">All tiers</option>
            @foreach ($tiers as $t)
                <option value="{{ $t->value }}" @selected(($filters['tier'] ?? '') === $t->value)>{{ $t->label() }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <select name="priority" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Priority</option>
                @foreach ($priorities as $p)
                    <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">Filter</button>
        </div>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Ticket</th>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Tier / Priority</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">SLA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tickets as $ticket)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('tickets.show', $ticket) }}" class="font-medium text-slate-900 hover:text-indigo-600">
                                    <span class="font-mono text-xs text-slate-500 mr-1.5">{{ $ticket->reference }}</span>
                                    {{ $ticket->subject }}
                                </a>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ ucfirst($ticket->channel) }}
                                    @if ($ticket->category) · {{ str_replace('_', ' ', $ticket->category) }} @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <div class="font-medium text-slate-800">{{ $ticket->customer_name }}</div>
                                <div class="text-slate-500">{{ $ticket->customer_email }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $ticket->tier->badgeClasses() }}">{{ strtoupper($ticket->tier->value) }}</span>
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $ticket->priority->badgeClasses() }}">{{ $ticket->priority->label() }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                                    {{ $ticket->status->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs font-semibold {{ $ticket->isSlaBreached() ? 'text-rose-600' : 'text-slate-600' }}">
                                {{ $ticket->slaStatusLabel() }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500 text-sm">No matching tickets found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <div class="px-5 py-3 border-t border-slate-200">{{ $tickets->links() }}</div>
        @endif
    </div>
@endsection
