# Vidyasetu Registration Service

Olympiad / exam registration APIs (public wizard + admin management).

| Item | Value |
|------|-------|
| Port | `3009` |
| Consul name | `registration-service` |
| Auth | Public token routes; admin JWT + `X-OEMS-Internal-Key` |

## Run locally

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3009
```

Do not put real secrets in `.env.example`.

## Logging

```env
LOG_CHANNEL=stack
LOG_STACK=stderr,single
LOG_LEVEL=debug
LOG_REQUESTS=true
LOG_REQUEST_BODY=false
LOG_REDACT_OTP=false
```

- Structured `http.request` (method, path, status, duration_ms, ip, service, actor, school_id)
- `LOG_REQUESTS` / optional `LOG_REQUEST_BODY` with redaction (passwords, gateway secrets, signatures, tokens)
- Skips `/health` and `/up`
- `docker/php/zz-logging.conf` (FPM stderr + silence access.log) — required for Portainer/`docker logs`

## Monolith wiring

```env
REGISTRATION_SERVICE_NAME=registration-service
REGISTRATION_SERVICE_FALLBACK_URL=http://3.109.154.89:3009
REGISTRATION_SERVICE_PREFER_FALLBACK=false
REGISTRATION_SERVICE_ENABLED=true
REGISTRATION_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Client: `app/Services/Registration/RegistrationServiceClient.php`  
Controllers: `OlympiadRegistrationController`, `Admin\ExamRegistrationController` are micro-first and fail-hard (no local fallback).  
`ExamSlotController` uses microservices only (exam-engine primary, registration fallback), no local DB fallback.

## Main routes (`api/v1` + internal key)

**Public (registration_token)**
- `GET /olympiad/{token}`
- `POST /olympiad/{token}/check|step1|preview/confirm|payment/failed|payment/order|payment/verify`
- `GET /olympiad/resume/{resumeToken}`
- `POST /olympiad/status/lookup`

**Webhooks (no JWT / no internal key — gateway signature only)**
- `POST /api/v1/webhooks/razorpay`
- `POST /api/v1/webhooks/cashfree`

**Admin JWT**
- Registrations list/create/from-students/slot/refund/settings
- Slots CRUD

**SuperAdmin JWT**
- `GET|PUT /superadmin/schools/{id}/payment-credentials` (gateway creds + active gateway)

## Wiring table

| Flow | Micro? |
|------|--------|
| Public wizard writes / status lookup | Yes (no local fallback) |
| Admin list / create / bulk / slot / refund / settings | Yes (no local fallback) |
| Payment mark-paid / mark-failed after gateway verify | Yes (`payment/verify`, webhooks, resume capture) — **`payment/paid` removed** |
| Payment order / verify (olympiad) | Yes (`payment/order`, `payment/verify`, …) |
| School payment credentials (SA) | Yes (`superadmin/schools/{id}/payment-credentials`) |
| Student provision on paid | Yes → identity `POST /api/v1/internal/students/ensure` |
| Confirmation notify | Emits `registration.paid` (HTTP when `NOTIFICATION_SERVICE_ENABLED`, else structured log without password) |
| Excel export | Monolith local |
| Form show / success pages | Local Eloquent read model (shared DB) |
| Deploy `:3009` | Host files ready: `~/backend/vidyasetu-registration/` + `/opt/vidyasetu/registration/keys`; set `IMAGE_NAME` after build |

## Deploy (dev host)

```bash
# On server (after image build / ECR pull)
cd ~/backend/vidyasetu-registration
# edit IMAGE_NAME in .env
docker compose up -d --force-recreate
curl -s http://127.0.0.1:3009/health
```

`APP_KEY` must match **oems-main** (shared Crypt key for payment credentials).
JWT public key: `/opt/vidyasetu/registration/keys/jwt-public.pem` (copy of identity).

