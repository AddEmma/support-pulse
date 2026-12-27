@extends('layouts.app')

@section('title', 'Webhook #'.$event->id)
@section('header', 'Webhook #'.$event->id.' — '.$event->event_type)

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-5">
            <section class="bg-white rounded-xl border border-slate-200 p-5">
                <h2 class="text-sm font-semibold text-slate-900 mb-3">Payload (JSON)</h2>
                <pre class="rounded-lg bg-slate-900 text-slate-100 p-4 text-xs overflow-x-auto">{{ json_encode($event->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </section>

            <section class="bg-white rounded-xl border border-slate-200 p-5">
                <h2 class="text-sm font-semibold text-slate-900 mb-3">Request Headers</h2>
                <pre class="rounded-lg bg-slate-900 text-slate-100 p-4 text-xs overflow-x-auto">{{ json_encode($event->headers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </section>
        </div>

        <aside class="space-y-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 text-xs space-y-2.5">
                <div class="flex justify-between">
                    <span class="text-slate-500">Status</span>
                    <span class="font-semibold {{ $event->isFailed() ? 'text-rose-600' : 'text-emerald-700' }}">{{ $event->statusLabel() }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Provider</span>
                    <span class="font-medium text-slate-900">{{ $event->provider }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">HTTP Code</span>
                    <span class="font-mono font-semibold">{{ $event->http_status }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Processing</span>
                    <span>{{ $event->processing_ms }} ms</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Replays</span>
                    <span>{{ $event->replay_count }}</span>
                </div>
                @if ($event->error_message)
                    <div class="pt-2 border-t border-slate-100 text-rose-700">
                        <strong>Error:</strong> {{ $event->error_message }}
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-2.5">
                <form method="POST" action="{{ route('webhooks.replay', $event) }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                        Replay Webhook Event
                    </button>
                </form>

                <form method="POST" action="{{ route('webhooks.create-ticket', $event) }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 cursor-pointer">
                        Create Support Ticket from Event
                    </button>
                </form>
            </div>

            @if ($event->tickets->isNotEmpty())
                <div class="bg-white rounded-xl border border-slate-200 p-5 text-xs space-y-2">
                    <div class="font-semibold text-slate-900">Linked Tickets</div>
                    @foreach ($event->tickets as $ticket)
                        <a href="{{ route('tickets.show', $ticket) }}" class="block text-indigo-600 hover:underline">
                            {{ $ticket->reference }} — {{ $ticket->subject }}
                        </a>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
@endsection
