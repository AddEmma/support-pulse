@extends('layouts.app')

@section('title', 'API Docs')
@section('header', 'REST API v1 Reference')

@section('content')
    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h2 class="text-sm font-semibold text-slate-900 mb-2">1. Signed Webhook Ingestion (Public, HMAC-SHA256)</h2>
            <p class="text-xs text-slate-600 mb-3">
                Send raw JSON to <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">POST /api/v1/webhooks/ingest</code> with an
                <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">X-Webhook-Signature</code> header computed from the raw body and
                <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">WEBHOOK_SIGNING_SECRET</code>. Invalid signatures are logged for forensics and return <code class="font-mono">401</code>.
            </p>
            <pre class="rounded-lg bg-slate-900 text-slate-100 p-4 text-xs overflow-x-auto">BODY='{"provider":"fansapi","event_type":"webhook.delivery_timeout","id":"evt_demo_1","status":"failed","error":"Upstream 504","auto_ticket":true}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "dev-webhook-secret" | awk '{print $2}')

curl -X POST http://localhost:8000/api/v1/webhooks/ingest \
  -H "Content-Type: application/json" \
  -H "X-Webhook-Signature: $SIG" \
  -d "$BODY"</pre>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200">
                <h2 class="text-sm font-semibold text-slate-900">2. Protected Endpoints (Laravel Sanctum Bearer Token)</h2>
            </div>
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-medium text-slate-500">
                    <tr>
                        <th class="px-6 py-3">Method & Path</th>
                        <th class="px-6 py-3">Purpose</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-mono">
                    <tr><td class="px-6 py-3">GET /api/v1/tickets</td><td class="px-6 py-3 font-sans text-slate-700">Paginated tickets (filters: status, tier, priority, q)</td></tr>
                    <tr><td class="px-6 py-3">POST /api/v1/tickets</td><td class="px-6 py-3 font-sans text-slate-700">Create a ticket (optional <code class="font-mono">run_triage: true</code>)</td></tr>
                    <tr><td class="px-6 py-3">GET /api/v1/tickets/{id}</td><td class="px-6 py-3 font-sans text-slate-700">Fetch single ticket with message & AI draft thread</td></tr>
                    <tr><td class="px-6 py-3">PATCH /api/v1/tickets/{id}</td><td class="px-6 py-3 font-sans text-slate-700">Update status, priority, tier, category, or assignee</td></tr>
                    <tr><td class="px-6 py-3">POST /api/v1/tickets/{id}/triage</td><td class="px-6 py-3 font-sans text-slate-700">Run AI triage and return newly generated draft</td></tr>
                    <tr><td class="px-6 py-3">POST /api/v1/webhooks/{id}/replay</td><td class="px-6 py-3 font-sans text-slate-700">Replay a logged webhook event and increment counter</td></tr>
                    <tr><td class="px-6 py-3">GET /api/v1/metrics</td><td class="px-6 py-3 font-sans text-slate-700">Live SLA, AI accuracy, handoff rate & webhook health KPIs</td></tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection
