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

## Monolith wiring (what is micro vs not)

| Flow | Micro? | Service | Notes |
| ---- | ------ | ------- | ----- |
| School list / index / analytics **reads** | **Yes** | `vidyasetu-school` | Prefer `GET /api/v1/internal/schools` (+ `/analytics`) with internal key; JWT routes are legacy |
| School suspension list read | **Yes** | `vidyasetu-school` | Same catalog API (`exclude_status=draft&search=...`) |
| School create (wizard Step 1) | **Yes** | `vidyasetu-school` | `POST /api/v1/schools` |
| School edit / update | **Yes** | `vidyasetu-school` | `PUT /api/v1/schools/{id}` |
| School suspend toggle | **Yes** | `vidyasetu-school` | `POST toggle-suspension` |
| School admin create (wizard Step 2) | **Yes** | `vidyasetu-identity` | `POST /api/v1/superadmin/admins` |
| Standalone admin create | **Yes** | `vidyasetu-identity` | Same API |
| Admin edit (profile fields) | No | Monolith DB | Name, email, role, status direct update |
| Admin edit (password only) | **Yes** | `vidyasetu-identity` | `POST .../password/reset` when password changed |
| Role permissions save | **Yes** | `vidyasetu-school` | `PUT admin-sidebar-permissions` |
| Admin school profile update | **Yes** | `vidyasetu-school` | `PUT /api/v1/schools/me` |
| Staff request submit (admin) | **Yes** | `vidyasetu-school` + identity hash | Step 3 calls identity `POST /password/hash` |
| Staff request approve/reject | **Yes** | `vidyasetu-school` | Approve creates admin from pre-hashed password |
| Welcome / notification emails | No | Monolith | Future: `vidyasetu-notification` |
| Logo file upload | **Yes** (path) | media + school | Upload via media-service (`store_admin_upload_or_fail`), then `PUT` school with storage key — no local disk fallback |

---

## Monolith controllers

| Flow | Controller |
| ---- | ---------- |
| SuperAdmin create/update/suspend school | `SuperAdmin\SchoolController` |
| SuperAdmin create/edit school admin | `SuperAdmin\AdminController` |
| Admin school profile | `Admin\SchoolSettingsController` |
| Staff request wizard submit | `Admin\StaffRequestController` |
| Staff request approve/reject | `SuperAdmin\StaffRequestController` |
| Per-school role permissions | `SuperAdmin\RolePermissionController` |

List/index/analytics Blade pages call live `vidyasetu-school` only (fail-hard). Top students/exams come from school-service analytics. Local monolith DB fallback for school list/analytics is removed.

---

## Shared database

Pilot uses the same MySQL database as the monolith (`schools`, `school_settings`, `staff_requests`, `admins` on approve).
