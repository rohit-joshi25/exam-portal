# Vidyasetu Registration Service

Olympiad / exam registration APIs (public wizard + admin management).

- **Port:** `3009`
- **Service name:** `registration-service`
- **Auth:** Public token routes; admin JWT + `X-OEMS-Internal-Key`

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3009
```

## Health

`GET /health`

## Monolith wiring

```
REGISTRATION_SERVICE_NAME=registration-service
REGISTRATION_SERVICE_FALLBACK_URL=http://127.0.0.1:3009
REGISTRATION_SERVICE_TIMEOUT=15
```

## Main routes (`api/v1` + internal key)

**Public (registration_token)**
- `GET /olympiad/{token}`
- `POST /olympiad/{token}/check|step1|preview/confirm|payment/failed`
- `GET /olympiad/resume/{resumeToken}`
- `POST /olympiad/status/lookup`

**Admin JWT**
- Registrations list/create/from-students/slot/refund/settings
- Slots CRUD

Gateway order/verify stays thin for a later pass; zero-fee auto-marks paid.
Exam start eligibility stays on exam-engine.
