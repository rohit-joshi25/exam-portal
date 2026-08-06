# Vidyasetu Notification Service

Email, SMS, and in-app notifications (PDF §5). **No Kafka in app-dev scope** — DevOps owns MSK; this service exposes HTTP ingest until then.

| Item | Value |
|------|-------|
| Port | **3018** (README-extra; not on official `3000–3013` image map — confirm with ops for prod) |
| Consul name | `notification-service` |
| Auth | JWT (student/admin/superadmin) + `X-OEMS-Internal-Key` |

## Run locally

```bash
cp .env.example .env
# set INTERNAL_SERVICE_KEY=… (same as other micros) and PORT=3018
composer install
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=3018
```

Do not put real secrets in `.env.example`.

## Main routes (`api/v1` + internal key)

**Internal write (domain services):**
- `POST /notifications` — create in-app row
- `POST /notifications/email` — send email (SMTP / log mailer)
- `POST /notifications/sms` — accept SMS (provider stub logs until credentials exist)

**Actor inbox (JWT):**
- `GET|POST /student/notifications…` — list, unread, mark read/unread, delete, sound preference
- `GET|POST /admin/notifications…`
- `GET|POST /superadmin/notifications…`

## Owns / does not own

**Owns:** `notifications`, `notification_sound_preferences`, email/SMS dispatch  
**Does not own:** OTP generation (identity), Blade UI (web), Kafka bus (DevOps), exam expiry filtering (exam-engine / BFF)

## Monolith / BFF wiring

```env
NOTIFICATION_SERVICE_URL=http://127.0.0.1:3018
# or via Consul:
NOTIFICATION_SERVICE_NAME=notification-service
NOTIFICATION_SERVICE_FALLBACK_URL=http://3.110.54.199:3018
NOTIFICATION_SERVICE_PREFER_FALLBACK=true
NOTIFICATION_SERVICE_ENABLED=true
NOTIFICATION_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Student/admin/superadmin BFFs proxy inbox to this service (not student-service legacy aggregates).
