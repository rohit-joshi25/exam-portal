# vidyasetu-notification

Laravel 12 API microservice for **email / SMS / in-app notification delivery**.

**Port `3017`** · **`notification-service`**

## Owns

- Outbound email (SMTP) and optional SMS provider calls
- Domain event fan-out: `POST /api/v1/events` (e.g. `registration.paid`)
- Generic send APIs used by school-service: `POST /api/v1/notifications/email` (+ SMS)
- In-app `notifications` + `notification_sound_preferences` (student JWT inbox)

## Does NOT own

- OTP generation / login → identity-service
- Ticket mail → support-service (own SMTP today)
- Blade UI → frontend BFF
- Kafka (HTTP events first; Kafka consumer later)

## Auth

- `X-OEMS-Internal-Key` on all `/api/v1/*`
- JWT issuer `oems-identity` (RS256) for student inbox routes

## Main routes

| Method | Path | Actor |
|--------|------|-------|
| GET | `/health` | public |
| POST | `/api/v1/events` | internal key |
| POST | `/api/v1/notifications/email` | internal key |
| POST | `/api/v1/notifications/sms` | internal key |
| GET | `/api/v1/student/notifications` | student JWT |
| GET | `/api/v1/student/notifications/unread-count` | student JWT |
| POST | `/api/v1/student/notifications/mark-all-read` | student JWT |
| POST | `/api/v1/student/notifications/{id}/read\|unread` | student JWT |
| GET/POST | `/api/v1/student/notifications/sound-preference` | student JWT |

## Callers (already coded)

- **registration** → `POST {NOTIFICATION_SERVICE_URL}/api/v1/events` (`registration.paid`) when `NOTIFICATION_SERVICE_ENABLED=true`
- **school** → `POST {NOTIFICATION_SERVICE_URL}/api/v1/notifications/email`

## Local / deploy

```bash
cp .env.example .env
# APP_KEY, DB_*, INTERNAL_SERVICE_KEY, MAIL_*, mount jwt-public.pem
composer install
php artisan test
./scripts/smoke-notification.sh
```

Docker compose publishes **3017**. Host keys: `/opt/vidyasetu/notification/keys/jwt-public.pem`.

Devops: `devops/project-manifests/vidyasetu-notification/` · Jenkins: `devops/jenkins/jobs/vidyasetu-notification.Jenkinsfile`.

`RUN_MIGRATIONS=false` on shared DB (tables usually already exist). Migrations are `hasTable` no-ops when present.
