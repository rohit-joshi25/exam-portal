# Vidyasetu Platform Service

Ops / platform health APIs (port **3008**).

> PDF §17 maps `vidyasetu-platform` primarily to DevOps (Helm/Kong/Terraform). This runtime service fills the **:3008** port with health + microservice status aggregation for the SuperAdmin dashboard. Infra-as-code still belongs here as ops content; domain settings/welcome/flags stay in settings-service.

| Item | Value |
|------|-------|
| Port | `3008` |
| Consul name | `platform-service` |
| Auth | RS256 JWT (`superadmin`) + `X-OEMS-Internal-Key` |

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3008
```

Do not put real secrets in `.env.example`.

## Monolith wiring

```env
PLATFORM_SERVICE_NAME=platform-service
PLATFORM_SERVICE_FALLBACK_URL=http://3.110.54.199:3008
PLATFORM_SERVICE_PREFER_FALLBACK=false
PLATFORM_SERVICE_ENABLED=true
PLATFORM_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Client: `app/Services/Platform/PlatformServiceClient.php`  
Controller: `SuperAdmin\DashboardController` system health (fail-hard — no local fallback).

## Routes

- `GET /health` — liveness
- `GET /api/v1/platform/status` — host metrics + probed microservice catalog (JWT + internal key)
- `GET /api/v1/platform/services` — probed catalog only

## Owns / does not own

**Owns:** platform liveness, host health metrics for this node, microservice `/health` aggregation  
**Does not own:** system KV settings, welcome portal, feature flags (settings), security/audit logs or reports (reporting), Blade UI (web), Helm/Kong/Terraform content (ops repo overlay)

## Wiring table

| Flow | Micro? |
|------|--------|
| SuperAdmin dashboard system health | Yes (no local fallback) |
| Microservice catalog probe | Yes |
| Deploy `:3008` | Ops |
