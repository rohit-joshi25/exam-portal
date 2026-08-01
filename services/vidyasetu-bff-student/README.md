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

## Main routes

- `GET /health`
- `GET /api/v1/dashboard` — student dashboard + unread count
- `GET /api/v1/profile|instructions|notifications|elearning|results|exams/history`
- `GET /api/v1/live-exam/context` — exam-engine attempt + proctoring LiveKit

## Owns / does not own

**Owns:** aggregation / proxy for student UI  
**Does not own:** domain tables, Blade UI (stays monolith for now), React web (deferred)

Monolith Blade can keep calling micros directly until you point student routes at this BFF.
