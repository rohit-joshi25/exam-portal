# Vidyasetu Admin Service

Admin users, staff, permissions requests, and sub-superadmins API.

- **Port:** `3005`
- **Service name:** `admin-service`
- **Auth:** RS256 JWT from identity + `X-OEMS-Internal-Key`

## Run locally

```bash
cp .env.example .env
# set DB_* to local Docker MySQL; copy JWT public key from identity
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3005
```

## Health

`GET /health`

## Monolith wiring

```
ADMIN_SERVICE_NAME=admin-service
ADMIN_SERVICE_FALLBACK_URL=http://127.0.0.1:3005
ADMIN_SERVICE_TIMEOUT=15
```

## Main routes (`api/v1` + internal key)

**Admin JWT**

- `GET /admin/me`
- `GET /staff`, `GET /staff/{id}`
- `GET /admin-requests/targets`, `POST /admin-requests`

**Superadmin JWT**

- `GET /superadmin/me`
- `CRUD /admins`, school-scoped admin create/update
- `GET /admin-requests`, `POST /admin-requests/{id}/action`
- `CRUD /sub-superadmins`

Password create/reset is delegated to identity-service.
School sidebar permissions stay on school-service.
