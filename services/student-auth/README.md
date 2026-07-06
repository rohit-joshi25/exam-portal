# OEMS Student Auth Microservice (Laravel)

Student login API for the OEMS microservices pilot. Registers with Consul on startup.

**Location:** `services/student-auth-laravel/`

## Setup

```bash
cd services/student-auth-laravel
cp .env.example .env
php artisan key:generate
# Set DB_* and JWT_SECRET (must match monolith AUTH_JWT_SECRET)
php artisan serve --host=127.0.0.1 --port=3001
```

Service runs at `http://127.0.0.1:3001`.

## Laravel monolith

In project root `.env` only (not in this micro):

```env
AUTH_USE_MICROSERVICE=true
AUTH_JWT_SECRET=same-as-JWT_SECRET-below
AUTH_SERVICE_FALLBACK_URL=http://127.0.0.1:3001
CONSUL_HTTP_ADDR=http://127.0.0.1:8500
```

- `AUTH_USE_MICROSERVICE=false` → monolith login only
- `AUTH_USE_MICROSERVICE=true` → microservice only (no automatic fallback)

If Consul is not running, the monolith uses `AUTH_SERVICE_FALLBACK_URL` for discovery.

## Endpoints

| Method | Path | Description |
|--------|------|-------------|
| GET | `/health` | Health check |
| POST | `/api/v1/student/login` | Email + password login |
| GET | `/api/v1/student/me` | Bearer token validation |
| POST | `/api/v1/student/logout` | Logout (stateless JWT) |

## Consul

Set `CONSUL_REGISTER=false` in `.env` to skip registration (local dev without Consul).

## Stack

Laravel 12 API-only app — same `users` table and bcrypt hashes as the monolith.
