# Vidyasetu Student Service

Student roster, profiles, batch/class assignment, e-learning metadata. **Port `3012`** · **`student-service`**.

Auth: RS256 JWT (`student` / `admin` / `superadmin`) + `X-OEMS-Internal-Key`.

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
# mount same jwt-public.pem as identity
php artisan migrate   # creates student_profiles (+ backfill from users)
php artisan serve --host=127.0.0.1 --port=3012
```

## Health

`GET /health`

## Ownership

| Owns | Does not own |
|------|----------------|
| Student profiles (`student_profiles` + dual-write `users` columns) | Login / password hash → **identity** |
| Batch grade, transfer, status, soft-delete | Live exams / attempt terminate → **exam-engine** |
| E-learning metadata; PDF/video via **media** (`media:{uuid}`) | Long-term dashboard/results → BFF; **notifications → notification-service `:3018` via BFF** |

## Downstream

```env
IDENTITY_SERVICE_URL=http://127.0.0.1:3001
MEDIA_SERVICE_URL=http://127.0.0.1:3007
MEDIA_SERVICE_ENABLED=true
STUDENT_LEGACY_AGGREGATES=true   # set false → 501 on dashboard/results/notifications
STUDENT_VIRUS_SCAN_HOOK_URL=     # optional CSV scan
LOG_STACK=stderr,single
LOG_REQUESTS=true
```

## Main routes (`api/v1` + internal key)

**Admin**
- `POST /admin/students` — identity create + profile
- `POST /admin/students/bulk-import` — CSV → identity bulk + profiles (size/row limits + optional virus hook)
- `POST /admin/students/{id}/password/reset` — proxies identity
- `POST /admin/students/{id}/profile`, bulk-profiles, batch-grade
- `GET|PUT|DELETE /admin/students/{id}`
- E-learning CRUD + `GET /admin/elearning/{id}/download-url`

**Student**
- `GET|PUT /student/profile` (self: phone/address/photo only)
- `GET /student/elearning`, `…/classes/{class}`, `…/{id}/download-url`
- Legacy (gate): dashboard, notifications, results — disable with `STUDENT_LEGACY_AGGREGATES=false`

**Superadmin**
- Cross-school list/show, transfer, toggle-status, bulk-action, delete  
- Status change **does not** terminate exam attempts (call exam-engine)

## Logging

Platform parity with school/identity:

- Structured `http.request` (method, path, status, duration_ms, ip, service, actor, school_id)
- `LOG_REQUESTS` / optional `LOG_REQUEST_BODY` with redaction (passwords, aadhar, tokens)
- `docker/php/zz-logging.conf` (FPM stderr + silence access.log)

## Monolith / BFF wiring

```env
STUDENT_SERVICE_NAME=student-service
STUDENT_SERVICE_FALLBACK_URL=http://3.110.54.199:3012
STUDENT_SERVICE_ENABLED=true
AUTH_INTERNAL_SERVICE_KEY=<shared>
```
