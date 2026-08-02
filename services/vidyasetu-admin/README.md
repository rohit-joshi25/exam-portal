# Vidyasetu Admin Service

Admin users, staff, role permissions, admin-requests, and sub-superadmins API (PDF §8).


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
- `GET|POST /staff`, `GET|PUT|DELETE /staff/{id}` — list/create/update/block staff (not school_admin)
- `GET /admin-requests/targets`, `POST /admin-requests`

**Superadmin JWT**

- `GET /superadmin/me`
- `CRUD /admins`, school-scoped admin create/update
- `GET /admin-requests`, `POST /admin-requests/{id}/action`
- `CRUD /sub-superadmins`
- `GET|PUT /schools/{schoolId}/roles-permissions` — role × section matrix (PDF)

Password create/reset is delegated to identity-service **inside** admin-service.
Staff onboarding wizard (`staff_requests`) stays on school-service.
`POST /staff` create needs identity provision rights (same as approve path); school_admin create without SA token should use staff-request wizard.

## PDF coverage


| PDF feature                         | Status |
| ----------------------------------- | ------ |
| School admin CRUD                   | Done   |
| Sub-superadmin                      | Done   |
| Role & section permission matrix    | Done   |
| Admin block/unblock requests        | Done   |
| Staff listing + manage              | Done   |
| Admin profile                       | Done   |
| Login credentials                   | Identity (by design) |


