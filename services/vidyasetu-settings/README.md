# Vidyasetu Settings Service

Platform + school config APIs (backend only).

- **Port:** `3011`
- **Service name:** `settings-service`

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3011
```

## Health

`GET /health`

## Monolith wiring

```
SETTINGS_SERVICE_NAME=settings-service
SETTINGS_SERVICE_FALLBACK_URL=http://127.0.0.1:3011
SETTINGS_SERVICE_TIMEOUT=15
```

## Main routes (`api/v1` + internal key)

**Superadmin:** system settings, default exam rules, proctoring/camera/anti-cheat/templates, welcome portal  
**Admin/Superadmin:** school exam-rules, notification-settings, generic school_settings KV  
**Internal:** `GET /settings/keys/{key}`

Sidebar permissions for schools stay on **school-service** for now (not duplicated here).
