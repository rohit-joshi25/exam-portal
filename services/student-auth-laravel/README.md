# OEMS Student Auth Microservice (Laravel)

Laravel 12 API-only microservice for student login. Replaces the earlier Node.js pilot.

## Quick start

```bash
cd services/student-auth-laravel
cp .env.example .env
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3001
```

See also: [`../student-auth/README.md`](../student-auth/README.md) for monolith integration.

## Environment

| Variable | Purpose |
|----------|---------|
| `DB_*` | Shared OEMS MySQL (`users` table) |
| `JWT_SECRET` | Must match monolith `AUTH_JWT_SECRET` |
| `INTERNAL_SERVICE_KEY` | Must match monolith `AUTH_INTERNAL_SERVICE_KEY` |
| `PORT` | Default `3001` |
| `CONSUL_REGISTER` | `true` to register with Consul on boot |

## API

Same contract as `docs/student-auth-microservice-pilot.md`:

- `GET /health` (public — no internal key)
- `POST /api/v1/student/login` (requires `X-OEMS-Internal-Key` header)
- `POST /api/v1/student/otp/send` (requires internal key)
- `POST /api/v1/student/otp/verify` (requires internal key)
- `GET /api/v1/student/me` (internal key + Bearer JWT)
- `POST /api/v1/student/logout` (internal key + Bearer JWT)

Login rate limit: 5 requests/minute per IP.
