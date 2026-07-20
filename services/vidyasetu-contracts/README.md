# Vidyasetu Contracts Service

Thin school contract / subscription APIs (greenfield scaffold).

- **Port:** `3006`
- **Service name:** `contracts-service`
- **Auth:** RS256 JWT (`superadmin`) + `X-OEMS-Internal-Key`

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=3006
```

## Health

`GET /health`

## Monolith wiring

```
CONTRACTS_SERVICE_NAME=contracts-service
CONTRACTS_SERVICE_FALLBACK_URL=http://127.0.0.1:3006
CONTRACTS_SERVICE_TIMEOUT=15
```

## Main routes (`api/v1` + internal key + superadmin JWT)

- `GET/POST /contracts`
- `GET/PUT /contracts/{id}`
- `POST /contracts/{id}/activate|suspend|renew`
- `GET /schools/{school}/contracts`
- `GET /schools/{school}/subscription`

Does not own school payment gateways or olympiad fees.
