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
| `PORT` | Default `3001` |
| `CONSUL_REGISTER` | `true` to register with Consul on boot |

## API

Same contract as `docs/student-auth-microservice-pilot.md`:

- `GET /health`
- `POST /api/v1/student/login`
- `GET /api/v1/student/me`
- `POST /api/v1/student/logout`

Login rate limit: 5 requests/minute per IP.
