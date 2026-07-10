# Vidyasetu School Service (`vidyasetu-school`)

API-only Laravel microservice for OEMS school management: **schools**, **school profile**, **school settings**, and **staff requests**.

| Item            | Value                                              |
| --------------- | -------------------------------------------------- |
| Repo path       | `services/vidyasetu-school/`                       |
| Consul name     | `school-service` (`SERVICE_NAME`)                  |
| Default port    | `3002`                                             |
| API prefix      | `/api/v1`                                          |
| Monolith client | `app/Services/School/SchoolServiceClient.php`      |

---

## Quick start

```bash
cd services/vidyasetu-school
cp .env.example .env
php artisan key:generate
composer install
# Shared DB + Redis + identity JWT public key
php artisan serve --host=127.0.0.1 --port=3002
```

Monolith `.env`:

```env
SCHOOL_SERVICE_NAME=school-service
SCHOOL_SERVICE_FALLBACK_URL=http://127.0.0.1:3002
SCHOOL_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

JWT verification uses the **identity-service public key** (`JWT_PUBLIC_KEY`) — school-service does not issue tokens.

---

## Authentication

- **Internal key** — all `/api/v1/*` routes require `X-OEMS-Internal-Key`
- **JWT** — admin/superadmin routes require `Authorization: Bearer <token>` from identity-service

---

## Endpoints (Phase 1)

| Method | Path | Actor |
| ------ | ---- | ----- |
| GET | `/health` | None |
| GET | `/api/v1/schools/{school}/is-active` | Internal key |
| GET | `/api/v1/schools` | SuperAdmin JWT |
| POST | `/api/v1/schools` | SuperAdmin JWT |
| GET | `/api/v1/schools/{school}` | SuperAdmin JWT |
| PUT | `/api/v1/schools/{school}` | SuperAdmin JWT |
| POST | `/api/v1/schools/{school}/toggle-suspension` | SuperAdmin JWT |
| GET | `/api/v1/schools/analytics` | SuperAdmin JWT |
| GET/PUT | `/api/v1/schools/{school}/settings/admin-sidebar-permissions` | SuperAdmin JWT |
| GET/PUT | `/api/v1/schools/me` | Admin JWT |
| GET/POST | `/api/v1/staff-requests` | Admin JWT |
| GET | `/api/v1/superadmin/staff-requests` | SuperAdmin JWT |
| POST | `/api/v1/superadmin/staff-requests/{id}/approve` | SuperAdmin JWT |
| POST | `/api/v1/superadmin/staff-requests/{id}/reject` | SuperAdmin JWT |

---

## Monolith wiring

| Flow | Controller |
| ---- | ---------- |
| SuperAdmin create/update/suspend school | `SuperAdmin\SchoolController` |
| Admin school profile | `Admin\SchoolSettingsController` |
| Staff request wizard submit | `Admin\StaffRequestController` |
| Staff request approve/reject | `SuperAdmin\StaffRequestController` |
| Per-school role permissions | `SuperAdmin\RolePermissionController` |

List/index Blade pages still read shared MySQL directly; **writes** go through this service.

---

## Shared database

Pilot uses the same MySQL database as the monolith (`schools`, `school_settings`, `staff_requests`, `admins` on approve).
