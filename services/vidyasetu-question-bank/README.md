# Vidyasetu Question Bank Service

Questions, passages, and bulk import API.

- **Port:** `3014`
- **Service name:** `question-bank-service`
- **Auth:** RS256 JWT (admin) + `X-OEMS-Internal-Key`

## Run locally

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3014
```

## Health

`GET /health`

## Monolith wiring

```
QUESTION_BANK_SERVICE_NAME=question-bank-service
QUESTION_BANK_SERVICE_FALLBACK_URL=http://127.0.0.1:3014
QUESTION_BANK_SERVICE_TIMEOUT=15
```

## Main routes (`api/v1` + internal key)

**Admin JWT**

- `GET/POST /questions`, `GET/PUT/DELETE /questions/{id}`
- `GET /questions/meta`
- `GET /questions/import/sample`, `POST /questions/import` (CSV/TXT/XLSX/XLSX)
- `GET/POST/PUT/DELETE /passages`

**Internal (exam-engine)**

- `POST /internal/questions/by-ids` — body `{ ids, school_id?, strip_answers? }`
- `POST /internal/questions/validate` — body `{ ids, school_id, class?, subject? }`

Exam attachment/shuffle stays on exam-engine; this service owns question content.
