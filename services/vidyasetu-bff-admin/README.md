# Vidyasetu Admin BFF (Laravel)

Browser-facing aggregation API for the **admin** portal. **No domain DB.** Laravel only (no React/Node required).

| Item | Value |
|------|-------|
| Port | `3016` |
| Consul name | `admin-bff` |
| Auth | Admin JWT. Internal key outbound only. |

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3016
```

## Main routes

- `GET /health`
- `GET /api/v1/dashboard` — reporting analytics + recent exams
- `GET|PUT /api/v1/students...` → student-service
- `GET /api/v1/exams` → exam-engine
- `GET /api/v1/questions` → question-bank
- `GET /api/v1/reports/exams...` → reporting
- `GET /api/v1/exams/{id}/registrations` → registration
- `GET /api/v1/exams/{id}/live` — proctoring + exam-engine aggregate

## Owns / does not own

**Owns:** admin UI aggregation  
**Does not own:** domain data, Blade (monolith for now), React
