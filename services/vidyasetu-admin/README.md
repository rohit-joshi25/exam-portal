# Vidyasetu Admin Service

Admin users, staff listing, admin-requests, and sub-superadmins API.


| Item        | Value                                           |
| ----------- | ----------------------------------------------- |
| Port        | `3005`                                          |
| Consul name | `admin-service`                                 |
| Auth        | RS256 JWT from identity + `X-OEMS-Internal-Key` |


## Run locally

```bash
cp .env.example .env
# set DB_*; copy JWT public key from identity; leave secrets empty in example
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3005
```

## Monolith wiring

```env
ADMIN_SERVICE_NAME=admin-service
ADMIN_SERVICE_FALLBACK_URL=http://3.110.54.199:3005
ADMIN_SERVICE_PREFER_FALLBACK=true
ADMIN_SERVICE_ENABLED=true
ADMIN_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Client: `app/Services/Admin/AdminServiceClient.php`  
Blade mutations and list screens call admin-service only — **no local DB / identity fallback**. If admin-service is down, the UI shows an error.

## Main routes (`api/v1` + internal key)

**Admin JWT**

- `GET /admin/me`
- `GET /staff`, `GET /staff/{id}`
- `GET /admin-requests/targets`, `POST /admin-requests`

**Superadmin JWT**

- `GET /superadmin/me`
- `CRUD /admins`, school-scoped admin create/update
- `GET /admin-requests`, `POST /admin-requests/{id}/action`
- `CRUD /sub-superadmins`

Password create/reset is delegated to identity-service **inside** admin-service.
School sidebar permissions stay on school-service / settings.
Staff onboarding wizard stays on school-service (`StaffRequest`).

## Monolith wiring table


| Flow                              | Micro?                                      |
| --------------------------------- | ------------------------------------------- |
| SuperAdmin admin list / edit      | Yes (no local fallback)                     |
| SuperAdmin create/update admin    | Yes (no local / identity fallback)          |
| School admin wizard create/update | Yes (no local / identity fallback)          |
| Sub-superadmin list/create/update | Yes (no local / identity fallback)          |
| Admin block/unblock requests      | Yes (no local fallback)                     |
| Staff list Blade                  | Yes via `GET /staff` (no local fallback)    |
| Staff request targets / submit    | Yes (no local fallback)                     |
| Requested-staff tab (wizard)      | school `staff_requests` (not admin-service) |
| Role/sidebar permission matrix UI | school-service / settings                   |



