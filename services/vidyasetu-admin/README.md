# Vidyasetu Admin Service1

Admin users, staff, role permissions, admin-requests, and sub-superadmins API (PDF §8).

**Hardening:** 2026-08-02 — structured logging, SchoolClient school-active checks, `admin.role` least privilege, admin-request audit columns, Aadhaar masking.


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
ADMIN_SERVICE_FALLBACK_URL=http://3.109.154.89:3005
ADMIN_SERVICE_PREFER_FALLBACK=true
ADMIN_SERVICE_ENABLED=true
ADMIN_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Client: `app/Services/Admin/AdminServiceClient.php`  
Blade mutations and list screens call admin-service only — **no local DB / identity fallback**. If admin-service is down, the UI shows an error.

## Main routes (`api/v1` + internal key)

**Admin JWT** (`admin.role:school_admin` on staff + admin-request create/targets; profile is any active admin)

- `GET /admin/me`
- `GET|POST /staff`, `GET|PUT|DELETE /staff/{id}` — list/update/block staff (not school_admin). `POST /staff` returns 403 for school_admin (use school-service wizard).
- `GET /admin-requests/targets`, `POST /admin-requests`

**Superadmin JWT**

- `GET /superadmin/me`
- `CRUD /admins`, school-scoped admin create/update (school-service `is-active` checked when `school_id` set)
- `GET /admin-requests`, `POST /admin-requests/{id}/action` (sets `acted_by` / `acted_at`; local status flip only — identity has no disable API)
- `CRUD /sub-superadmins`
- `GET|PUT /schools/{schoolId}/roles-permissions` — role × section matrix (PDF)

Password create/reset is delegated to identity-service **inside** admin-service.
Staff onboarding wizard (`staff_requests`) stays on school-service.

### Role permissions matrix ownership

`RolePermissionController` remains for BFF compatibility. Storage on `school_settings` is **transitional** (same surface as school-service). Settings-service owns global settings; this matrix may move — coordinate before changing ownership.

## PDF coverage / gaps fixed (2026-08-02)


| PDF feature                         | Status |
| ----------------------------------- | ------ |
| School admin CRUD                   | Done (+ SchoolClient active check) |
| Sub-superadmin                      | Done   |
| Role & section permission matrix    | Done (transitional `school_settings`; documented) |
| Admin block/unblock requests        | Done (+ `acted_by`/`acted_at`; local status only) |
| Staff listing + manage              | Done (`school_admin` gate; create → wizard) |
| Admin profile                       | Done (Aadhaar masked) |
| Login credentials                   | Identity (by design) |
| Structured request logging          | Done (`http.request`, stderr, redaction) |
| Least privilege on staff APIs       | Done (`admin.role:school_admin`) |


### Remaining known gaps

- No identity admin disable/enable API (approve block flips local `admins.status` only).
- Sub-superadmin section permission gates not enforced on SA routes.
- Shared-DB default Laravel `users`/cache/jobs migrations — do not `RUN_MIGRATIONS=true` on shared `vidyasetu` blindly.
- Role matrix still dual-homed with school-service until settings-service owns it.
