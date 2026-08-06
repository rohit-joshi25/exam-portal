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

## Monolith wiring

```env
REGISTRATION_SERVICE_NAME=registration-service
REGISTRATION_SERVICE_FALLBACK_URL=http://3.110.54.199:3009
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
- `POST /olympiad/{token}/check|step1|preview/confirm|payment/failed|payment/paid`
- `GET /olympiad/resume/{resumeToken}`
- `POST /olympiad/status/lookup`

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
| Payment mark-paid / mark-failed after gateway verify | Yes (`payment/paid`, `payment/failed`) |
| Payment order / verify (olympiad) | Yes (`payment/order`, `payment/verify`, …) |
| School payment credentials (SA) | Yes (`superadmin/schools/{id}/payment-credentials`) |
| Excel export | Monolith local |
| Form show / success pages | Local Eloquent read model (shared DB) |
| Deploy `:3009` | Ops |
