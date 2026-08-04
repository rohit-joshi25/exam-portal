# Vidyasetu Student BFF (Laravel)

Browser-facing aggregation API for the **student** portal. **No domain DB.** Laravel only (no React/Node required).

| Item | Value |
|------|-------|
| Port | `3015` (not on port-map image; assigned here) |
| Consul name | `student-bff` |
| Auth | Student JWT (RS256 via identity JWKS). Internal key used **only outbound** to micros. |

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3015
```

Set `BFF_CORS_ORIGINS` to include `http://127.0.0.1:3013` when serving vidyasetu-web.

## Main routes

- `GET /health`
- `GET /api/v1/dashboard` — student dashboard + unread count
- `GET /api/v1/profile|instructions|notifications*|elearning|results|exams/history`
- Notifications: mark-all-read, per-id read/unread/delete, sound-preference
- Exams: `GET /exams`, `GET /exams/mock`, `POST /exams/{id}/start|heartbeat|answers|submit`
- Proctoring: `POST /exams/{id}/violations`, `GET /attempts/{id}/livekit-token`, signal poll/post
- `GET /api/v1/results/{attempt}/marksheet`
- `GET /api/v1/live-exam/context` — exam list snippet + LiveKit config

## Owns / does not own

**Owns:** aggregation / proxy for student UI  
**Does not own:** domain tables, Blade UI (`vidyasetu-web`), React (deferred)
