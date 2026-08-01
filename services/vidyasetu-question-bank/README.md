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

## Monolith wiring

```env
QUESTION_BANK_SERVICE_NAME=question-bank-service
QUESTION_BANK_SERVICE_FALLBACK_URL=http://3.110.54.199:3014
QUESTION_BANK_SERVICE_PREFER_FALLBACK=false
QUESTION_BANK_SERVICE_ENABLED=true
QUESTION_BANK_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Client: `app/Services/QuestionBank/QuestionBankServiceClient.php`  
Admin Blade: `QuestionController` / `PassageController` fail-hard via question-bank (no local write fallback).

## Main routes (`api/v1` + internal key)

**Admin JWT**

- `GET/POST /questions`, `GET/PUT/DELETE /questions/{id}`
- `GET /questions/meta`
- `GET /questions/import/sample`, `POST /questions/import`
- `GET/POST/PUT/DELETE /passages`

**Internal (exam-engine)**

- `POST /internal/questions/by-ids`
- `POST /internal/questions/validate`

Exam attachment/shuffle stays on exam-engine; this service owns question content.

## Wiring table

| Flow | Micro? |
|------|--------|
| Question list / create / update / delete | Yes (local fallback) |
| Bulk import | Yes (local Excel fallback) |
| Passage list / create | Yes |
| Form meta (classes/subjects/passages) | Yes |
| Exam attach / evaluation | exam-engine (optional remote by-ids) |
| Deploy `:3014` | Ops |
