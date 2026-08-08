# Vidyasetu Reporting Service

Security audit logs + analytics/report APIs (port **3010**).

| Item | Value |
|------|-------|
| Port | `3010` |
| Consul name | `reporting-service` |
| Auth | RS256 JWT (`superadmin` / `admin`) + `X-OEMS-Internal-Key` |

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3010
```

Do not put real secrets in `.env.example`.

## Monolith wiring

```env
REPORTING_SERVICE_NAME=reporting-service
REPORTING_SERVICE_FALLBACK_URL=http://3.110.54.199:3010
REPORTING_SERVICE_PREFER_FALLBACK=true
REPORTING_SERVICE_ENABLED=true
REPORTING_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Identity (optional emit):

```env
REPORTING_SERVICE_URL=http://127.0.0.1:3010
```

Client: `app/Services/Reporting/ReportingServiceClient.php`  
Trait: `InteractsWithReportingService`  
Fail-hard for security logs + report list/analytics pages (no local DB fallback).

## Routes (`api/v1` + internal key)

**Internal writes**
- `POST /events/auth` — identity login events
- `POST /security-logs` — monolith `SecurityLogger`

**Superadmin JWT**
- `GET /security-logs`, `GET /security-logs/export`
- `GET /reports/analytics|exams|schools`
- `GET /reports/violations` — platform-wide violation list (`school_id`, `search`)

**Admin JWT**
- `GET /admin/security-logs`, `GET /admin/security-logs/export`
- `GET /admin/security-logs/students`, `GET /admin/security-logs/students/export`
- `GET /admin/reports/analytics|exams`
- `GET /admin/reports/exams/{id}` — exam detail + attempt ranking payload
- `GET /admin/reports/exams/{id}/export` — CSV
- `GET /admin/reports/exams/{id}/violations` — violation list
- `GET /admin/reports/exams/{id}/violations/export` — CSV
- `GET /admin/reports/violations/{id}/snapshot/{face|screen}` — media proxy by storage_key
- `GET /admin/reports/violation-terminations` — attempts with violations
- `GET /admin/reports/violation-terminations/{attemptId}` — audit detail
- `GET /admin/reports/violation-terminations/{attemptId}/evidence` — ZIP via media

Requires `MEDIA_SERVICE_URL` (default `http://127.0.0.1:3007`).

## Owns / does not own

**Owns:** security/activity logs, auth event ingest, platform/school report analytics, admin exam detail summaries, violation lists/exports  
**Does not own:** Blade UI, violation evidence/media snapshot files (still monolith local disk)

## Wiring table

| Flow | Micro? |
|------|--------|
| SuperAdmin / Admin security logs + CSV export | Yes (no local fallback) |
| Admin student security logs + CSV export | Yes |
| SuperAdmin analytics / exams / schools reports | Yes |
| SuperAdmin platform violations list | Yes |
| Admin analytics + exam list | Yes |
| Admin exam detail + CSV export | Yes |
| Admin exam violations list + CSV export | Yes |
| Violation snapshot images / evidence ZIP | Monolith (media paths) |
| SecurityLogger writes | Yes (fire-and-forget; never breaks auth) |
| Deploy `:3010` | Ops |
