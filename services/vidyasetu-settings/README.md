# Vidyasetu Settings Service

Platform + school config APIs (backend only).

| Item | Value |
|------|-------|
| Port | `3011` |
| Consul name | `settings-service` |
| Auth | JWT (admin/superadmin) + `X-OEMS-Internal-Key` |

## Run locally

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3011
```

Do not put real secrets in `.env.example`.

## Monolith wiring

```env
SETTINGS_SERVICE_NAME=settings-service
SETTINGS_SERVICE_FALLBACK_URL=http://3.110.54.199:3011
SETTINGS_SERVICE_PREFER_FALLBACK=false
SETTINGS_SERVICE_ENABLED=true
SETTINGS_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Client: `app/Services/Settings/SettingsServiceClient.php`  
Trait: `InteractsWithSettingsService`  
Controllers: SuperAdmin system / exam-rules / welcome-portal; Admin exam-rules / notifications are fail-hard via settings-service (no local fallback).

## Main routes (`api/v1` + internal key)

**Superadmin:** system, default exam rules, proctoring/camera/anti-cheat/templates, welcome portal  
**Admin/Superadmin:** school exam-rules, notification-settings, school_settings KV  
**Internal:** `GET /settings/keys/{key}`

## Wiring table

| Flow | Micro? |
|------|--------|
| SuperAdmin system / keyed buckets / exam rules / welcome portal | Yes (no local fallback) |
| Admin school exam rules / notifications | Yes (no local fallback) |
| Runtime readers (mail, violation limits, camera) | Reads via settings-service keys |
| Sidebar school permissions | school-service (not here) |
| Deploy `:3011` | Ops |
