# Vidyasetu Question Bank Service

Questions, passages, and bulk import API.

| Item | Value |
|------|-------|
| Port | `3014` |
| Consul name | `question-bank-service` |
| Auth | RS256 JWT (admin) + `X-OEMS-Internal-Key` |

## Run locally

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3014
```

Do not put real secrets in `.env.example`.

## Monolith / BFF wiring

```env
QUESTION_BANK_SERVICE_NAME=question-bank-service
QUESTION_BANK_SERVICE_FALLBACK_URL=http://3.109.154.89:3014
QUESTION_BANK_SERVICE_PREFER_FALLBACK=true
QUESTION_BANK_SERVICE_ENABLED=true
QUESTION_BANK_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

## Main routes (`api/v1` + internal key)

**Admin JWT**

- `GET/POST /questions`, `GET/PUT/DELETE /questions/{id}`
- `GET /questions/{id}/preview`
- `POST /questions/bulk-delete`
- `GET /questions/meta`
- `GET /questions/import/sample`, `POST /questions/import` (max size/rows enforced)
- `GET/POST/PUT/DELETE /passages`

**Internal (exam-engine)**

- `POST /internal/questions/by-ids` — requires `school_id`; strips answer keys unless `include_answers=true`
- `POST /internal/questions/validate`

Exam attachment/shuffle stays on exam-engine; this service owns question content.

## Security / ops notes

- Multi-tenant: admin writes scoped by JWT `school_id`
- Import: `QUESTION_IMPORT_MAX_KB` (default 5120), `QUESTION_IMPORT_MAX_ROWS` (default 2000)
- Batch: `QUESTION_BATCH_MAX_IDS` (default 500)
- Audit logs: `question.bulk_import`, `question.bulk_deleted`, `question.deleted`, `question.updated`
- Logging: `LOG_STACK=stderr,single`, structured `http.request`, `zz-logging.conf`
- Shared DB tables assumed from monolith (`questions`, `passages`); options are columns on `questions` (no separate `question_options` table in this extract)
- `RUN_MIGRATIONS=false` on shared DB (stock Laravel migrations only in repo)

## Wiring table

| Flow | Owner |
|------|--------|
| Question / passage CRUD + import | question-bank-service |
| Exam attach / shuffle / evaluation | exam-engine-service |
| Deploy `:3014` | Ops (compose under `~/backend/vidyasetu-question-bank/`) |
