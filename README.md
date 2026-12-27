# SupportPulse — API & Webhook Support Triage Hub

![Tests](https://github.com/AddEmma/support-pulse/actions/workflows/tests.yml/badge.svg)

A production-structured **Laravel 13** internal developer-support hub built for triaging API/webhook incidents, tracking **1-hour first-response SLAs**, escalating issues across **L1 → L2 → L3**, and **auditing AI-drafted support replies as bugs** so accuracy improves over time.

Built by **[Emmanuel Brenyah Addae](https://emmavit.github.io/emmanuelbaddae-portfolio/)** · [LinkedIn](https://www.linkedin.com/in/emmanuel-addae-756894231) · [GitHub](https://github.com/AddEmma)

---

## Key Features

- **Webhook Ingestion & Debugger** — Verifies inbound `X-Webhook-Signature` headers with constant-time **HMAC-SHA256** (`hash_equals`), logs headers/JSON payload/latency even when signatures fail (for security forensics), supports **one-click replay**, and converts failed events straight into linked support tickets.
- **L1 / L2 / L3 Ticket Queue & 1-Hour SLA Tracking** — Filterable queue with status/priority/tier badges, public customer replies vs internal engineering notes (internal notes never falsely satisfy the customer SLA), tier escalation, and SLA breach indicators.
- **AI Triage & Human-Handoff Quality Audit** — Uses a swappable `TriageProviderInterface`:
  - Default zero-key **`RuleBasedTriageProvider`** (covers HMAC errors, HTTP 429 rate limits, 401/403 auth, Stripe billing, and 5xx timeouts) so anyone cloning this repo can run it and pass all tests immediately.
  - Optional **`HttpAiTriageProvider`** for any OpenAI-compatible JSON endpoint via `.env`, with automatic fallback.
  - Drafts below the confidence threshold (`75%` default) automatically trigger a **Human Handoff Recommended** flag.
  - Engineers can **Approve & Send** or **Flag as Needs Fix** with a root-cause tag (`missing_kb`, `wrong_escalation`, `unclear_steps`, `hallucination`, `tone_issue`), updating live dashboard metrics.
- **Versioned REST API (`/api/v1/*`)** — Protected with **Laravel Sanctum**, Form Requests, API Resources, and PHP 8.4 backed enums.

---

## Architecture

```mermaid
flowchart LR
    Caller["External API / Webhook"] -->|"POST /api/v1/webhooks/ingest (HMAC-SHA256)"| Ingest["WebhookIngestController"]
    Ingest --> Verifier["WebhookSignatureVerifier"]
    Verifier --> Store["WebhookEvent Log"]
    Store -->|"Failed event → Convert"| Triage["TicketTriageService"]

    Engineer["Support Engineer UI / REST API"] --> Tickets["TicketController & Api\\V1\\TicketApiController"]
    Tickets --> Triage
    Triage --> Provider["TriageProviderInterface"]
    Provider --> Rule["RuleBasedTriageProvider (Default)"]
    Provider --> Http["HttpAiTriageProvider (Optional LLM)"]
    Triage --> Metrics["MetricsService (SLA & AI Accuracy)"]
```

---

## Quick Start (Local Setup)

Requires **PHP 8.4+**, **Composer**, and **Node.js 20+**. SQLite is pre-configured for zero-config startup (migrations are MySQL-compatible as well).

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Visit `http://localhost:8000` and sign in with the seeded demo account:
- **Email:** `demo@supportpulse.dev`
- **Password:** `password`

---

## Trying the Signed Webhook API (`curl`)

### Bash / macOS / Linux
```bash
BODY='{"provider":"fansapi","event_type":"webhook.delivery_timeout","id":"evt_demo_1","status":"failed","error":"Upstream 504","auto_ticket":true}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "dev-webhook-secret" | awk '{print $2}')

curl -X POST http://localhost:8000/api/v1/webhooks/ingest \
  -H "Content-Type: application/json" \
  -H "X-Webhook-Signature: $SIG" \
  -d "$BODY"
```

### Protected API Endpoints (`Authorization: Bearer <sanctum-token>`)
| Method & Path | Description |
| --- | --- |
| `GET /api/v1/tickets` | Paginated tickets (`status`, `tier`, `priority`, `q` filters) |
| `POST /api/v1/tickets` | Create a ticket (optional `run_triage: true`) |
| `GET /api/v1/tickets/{id}` | Retrieve ticket + message and AI draft thread |
| `PATCH /api/v1/tickets/{id}` | Update status, priority, tier, category, or assignee |
| `POST /api/v1/tickets/{id}/triage` | Generate a new AI triage draft |
| `POST /api/v1/webhooks/{id}/replay` | Replay a logged webhook event |
| `GET /api/v1/metrics` | Live SLA, AI draft accuracy, handoff rate & webhook health |

---

## Optional: Enable Live LLM Triage
Set these in `.env` to switch from the deterministic rule engine to any OpenAI-compatible chat completions endpoint:

```env
AI_TRIAGE_DRIVER=http
AI_API_URL=https://api.openai.com/v1/chat/completions
AI_API_KEY=your-api-key
AI_MODEL=gpt-4o-mini
```

If the external endpoint is unavailable or unconfigured, `HttpAiTriageProvider` safely falls back to `RuleBasedTriageProvider`.

---

## Tests & Code Style

```bash
php artisan test
./vendor/bin/pint --test
```

GitHub Actions runs both Laravel Pint and the full PHPUnit suite on every push and pull request to `main`.

## License
MIT
