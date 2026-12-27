@extends('layouts.app')

@section('title', 'Webhooks')
@section('header', 'Webhook Event Debugger')

@section('content')
    <form method="GET" action="{{ route('webhooks.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 mb-5 flex flex-wrap items-center gap-3">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">All statuses</option>
            <option value="valid" @selected($status === 'valid')>Verified / Healthy</option>
            <option value="failed" @selected($status === 'failed')>Failed / Invalid Signature</option>
        </select>

        <select name="provider" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">All providers</option>
            @foreach ($providers as $p)
                <option value="{{ $p }}" @selected($provider === $p)>{{ ucfirst($p) }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">Filter</button>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Event</th>
                        <th class="px-5 py-3">Signature</th>
                        <th class="px-5 py-3">HTTP</th>
                        <th class="px-5 py-3">Latency</th>
                        <th class="px-5 py-3">Replays</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($events as $event)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('webhooks.show', $event) }}" class="font-medium text-slate-900 hover:text-indigo-600">
                                    {{ $event->event_type }}
                                </a>
                                <div class="text-xs text-slate-500">
                                    {{ $event->provider }} · {{ $event->external_id ?? '#'.$event->id }}
                                    @if ($event->tickets_count > 0) · {{ $event->tickets_count }} ticket(s) @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $event->signature_valid ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $event->signature_valid ? 'Valid HMAC' : 'Invalid' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs {{ $event->http_status >= 400 ? 'text-rose-600 font-semibold' : 'text-slate-700' }}">
                                {{ $event->http_status }}
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $event->processing_ms }} ms</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $event->replay_count }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('webhooks.show', $event) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Inspect →</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500 text-sm">No webhook events logged yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($events->hasPages())
            <div class="px-5 py-3 border-t border-slate-200">{{ $events->links() }}</div>
        @endif
    </div>
@endsection
