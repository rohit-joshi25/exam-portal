# Vidyasetu Contracts Service

School contract / subscription APIs (port **3006**).

> Note: PDF §18 “vidyasetu-contracts” describes an OpenAPI/Kafka specs repo. This service is the **runtime school-contracts API** used by OEMS on `:3006`.

| Item | Value |
|------|-------|
| Port | `3006` |
| Consul name | `contracts-service` |
| Auth | RS256 JWT (`superadmin`) + `X-OEMS-Internal-Key` |

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=3006
```

Do not put real secrets in `.env.example` — set keys only in local `.env`.

## Monolith wiring

```env
CONTRACTS_SERVICE_NAME=contracts-service
CONTRACTS_SERVICE_FALLBACK_URL=http://3.110.54.199:3006
CONTRACTS_SERVICE_PREFER_FALLBACK=false
CONTRACTS_SERVICE_ENABLED=true
CONTRACTS_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Client: `app/Services/Contracts/ContractsServiceClient.php`  
Controller: `SuperAdmin\ContractController` (try micro → local fallback).

## Routes (`api/v1` + internal key + superadmin JWT)

- `GET/POST /contracts`
- `GET/PUT /contracts/{id}`
- `POST /contracts/{id}/activate|suspend|renew`
- `GET /schools/{school}/contracts`
- `GET /schools/{school}/subscription`

## Owns / does not own

**Owns:** school contracts CRUD + lifecycle + active subscription lookup  
**Does not own:** payment gateways, olympiad fees, OpenAPI/Kafka shared specs repo

## Wiring table

| Flow | Micro? |
|------|--------|
| Contract list / show / create / update | Yes (no local fallback) |
| Activate / suspend / renew | Yes (no local fallback) |
| School-filtered list | Yes (`schoolContracts`) |
| Active subscription on create form | Yes (`schoolSubscription`) |
| Blade UI | Monolith (future web) |
| Deploy `:3006` | Ops |
