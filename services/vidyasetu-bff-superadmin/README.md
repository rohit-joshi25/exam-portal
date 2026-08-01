# Vidyasetu SuperAdmin BFF (Laravel)

Browser-facing aggregation API for the **superadmin** portal. **No domain DB.** Laravel only (no React/Node required).

| Item | Value |
|------|-------|
| Port | `3017` |
| Consul name | `superadmin-bff` |
| Auth | Superadmin JWT. Internal key outbound only. |

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3017
```

## Main routes

- `GET /health`
- `GET /api/v1/dashboard` — reporting analytics + platform status
- `GET /api/v1/schools...` → school-service
- `GET /api/v1/admins` → admin-service
- `GET /api/v1/settings` → settings-service
- `GET /api/v1/reports/exams|schools` → reporting
- `GET /api/v1/security-logs` → reporting
- `GET /api/v1/platform/status` → platform-service

## Owns / does not own

**Owns:** superadmin UI aggregation  
**Does not own:** domain data, Blade (monolith for now), React
