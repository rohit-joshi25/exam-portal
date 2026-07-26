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
Blade mutations try admin-service first, then identity/local fallback.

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

Password create/reset is delegated to identity-service.
School sidebar permissions stay on school-service / settings.
Staff onboarding wizard stays on school-service (`StaffRequest`).

## Monolith wiring table


| Flow                              | Micro?                           |
| --------------------------------- | -------------------------------- |
| SuperAdmin create/update admin    | Yes (fallback identity + local)  |
| School admin wizard create/update | Yes                              |
| Sub-superadmin create/update      | Yes                              |
| Admin block/unblock requests      | Yes                              |
| Staff list Blade                  | Shared DB (API available)        |
| Role/sidebar permission matrix UI | Still monolith / school-settings |


