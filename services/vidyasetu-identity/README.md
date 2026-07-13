# Vidyasetu Identity Service (`vidyasetu-identity`)

API-only Laravel microservice for OEMS authentication. Handles **student**, **admin**, and **superadmin** login, OTP, JWT issuance (access + refresh), logout, JWT revocation, password provisioning, and password reset.


| Item            | Value                                                |
| --------------- | ---------------------------------------------------- |
| Repo path       | `services/vidyasetu-identity/`                       |
| Consul name     | `identity-service` (configurable via `SERVICE_NAME`) |
| Default port    | `3001`                                               |
| API prefix      | `/api/v1`                                            |
| Monolith client | `app/Services/Auth/IdentityAuthClient.php`           |


---



## What is built (pilot complete)


| Area                                             | Status |
| ------------------------------------------------ | ------ |
| Student password login                           | Done   |
| Student phone OTP (send / verify)                | Done   |
| Student force password change (JWT)              | Done   |
| Admin password login → email OTP → JWT           | Done   |
| Admin email OTP (standalone send)                | Done   |
| Admin mobile OTP (send / verify)                 | Done   |
| Student profile password change (OTP)            | Done   |
| Admin / SuperAdmin profile password change (OTP) | Done   |
| Admin → student password reset (edit)          | Done   |
| SuperAdmin → admin password reset (edit)         | Done   |
| SuperAdmin → sub-superadmin create + reset       | Done   |
| SuperAdmin → admin create (provision password)   | Done   |
| Admin → student create + bulk CSV provision      | Done   |
| Password hash API (staff request wizard)         | Done   |
| JWT refresh + introspect                         | Done   |
| RS256 signing + refresh tokens (phase-2)         | Done   |
| SuperAdmin password login → email OTP → JWT      | Done   |
| SuperAdmin email / mobile OTP                    | Done   |
| JWT + `jti` blacklist on logout (Redis)          | Done   |
| Internal API key (`X-OEMS-Internal-Key`)         | Done   |
| Rate limiting per actor                          | Done   |
| Health check (`/health`)                         | Done   |
| Consul registration (optional)                   | Done   |
| Monolith thin proxy (Blade UI unchanged)         | Done   |
| OTP hashed in Redis, anti-enumeration            | Done   |
| Async OTP email (non-blocking SMTP)              | Done   |


---



## Quick start

```bash
cd services/vidyasetu-identity
cp .env.example .env
php artisan key:generate
composer install
# Configure DB, Redis, JWT_SECRET, INTERNAL_SERVICE_KEY, MAIL_*, SMS_*
php artisan serve --host=127.0.0.1 --port=3001
```

Monolith `.env` (must match):

```env
AUTH_SERVICE_NAME=identity-service
AUTH_SERVICE_FALLBACK_URL=http://127.0.0.1:3001
AUTH_JWT_SECRET=<same as micro JWT_SECRET when HS256>
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
AUTH_SERVICE_TIMEOUT=15
CONSUL_HTTP_ADDR=          # empty for local = use fallback URL directly
```

---



## Authentication



### Internal service key (all `/api/v1/*` routes)

Every API request **except** `GET /health` must include:

```http
X-OEMS-Internal-Key: <INTERNAL_SERVICE_KEY>
Content-Type: application/json
Accept: application/json
```

Only the Laravel monolith should hold this key. Returns `401` if missing or invalid.

### JWT (protected routes)

```http
Authorization: Bearer <token>
```

Actor in JWT must match the route (`student`, `admin`, or `superadmin`).

### cURL variables

```bash
export BASE_URL="http://127.0.0.1:3001"
export INTERNAL_KEY="change-me-shared-internal-key"
```

PowerShell:

```powershell
$BASE_URL = "http://127.0.0.1:3001"
$INTERNAL_KEY = "change-me-shared-internal-key"
```

---



## Health



### `GET /health`

No internal key required.

```bash
curl -s "$BASE_URL/health"
```

**Response** `200`**:**

```json
{
  "status": "ok",
  "service": "identity-service",
  "version": "1.1.0",
  "cache": "redis",
  "redis": "ok"
}
```

---



## Student API



### `POST /api/v1/student/login`

Password login → JWT immediately.

```bash
curl -s -X POST "$BASE_URL/api/v1/student/login" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "student@example.com",
    "password": "your-password"
  }'
```

**Response** `200`**:**

```json
{
  "success": true,
  "token": "<jwt>",
  "token_type": "Bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "name": "Student Name",
    "email": "student@example.com",
    "school_id": 1,
    "must_change_password": false
  }
}
```

**Response** `401`**:** invalid credentials.

---



### `POST /api/v1/student/otp/send`

Send OTP to registered phone (10 digits).

```bash
curl -s -X POST "$BASE_URL/api/v1/student/otp/send" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "phone": "9876543210"
  }'
```

**Response** `200`**:**

```json
{
  "message": "If this number is registered, an OTP has been sent to your phone."
}
```

---



### `POST /api/v1/student/otp/verify`

Verify phone OTP → JWT.

```bash
curl -s -X POST "$BASE_URL/api/v1/student/otp/verify" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "phone": "9876543210",
    "otp": "123456"
  }'
```

**Response** `200`**:** same shape as student login (token + user).

**Response** `401`**:** invalid/expired OTP.

---



### `GET /api/v1/student/me`

Requires student JWT.

```bash
curl -s "$BASE_URL/api/v1/student/me" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $STUDENT_TOKEN"
```

**Response** `200`**:**

```json
{
  "id": 1,
  "name": "Student Name",
  "email": "student@example.com",
  "role": "student",
  "school_id": 1,
  "status": "active",
  "must_change_password": false
}
```

---



### `POST /api/v1/student/password/force-change`

Requires student JWT. Used when `must_change_password` is true.

```bash
curl -s -X POST "$BASE_URL/api/v1/student/password/force-change" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $STUDENT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "password": "NewPassword@123",
    "password_confirmation": "NewPassword@123"
  }'
```

**Response** `200`**:**

```json
{
  "success": true,
  "message": "Password updated successfully."
}
```

---



### `POST /api/v1/student/logout`

Revokes JWT (`jti` blacklisted in Redis). Requires student JWT.

```bash
curl -s -o /dev/null -w "%{http_code}" -X POST "$BASE_URL/api/v1/student/logout" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $STUDENT_TOKEN"
```

**Response** `204`**:** no body.

---



## Admin API

Admin login is **two-step**: password → email OTP challenge → JWT.

### `POST /api/v1/admin/login`

Validates password, sends email OTP, returns `challenge_id`.

```bash
curl -s -X POST "$BASE_URL/api/v1/admin/login" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@school.com",
    "password": "your-password"
  }'
```

**Response** `200`**:**

```json
{
  "success": true,
  "message": "If this account is registered, an OTP has been sent.",
  "challenge_id": "550e8400-e29b-41d4-a716-446655440000"
}
```

**Response** `401`**:** wrong email/password or inactive admin.

---



### `POST /api/v1/admin/otp/send`

Email-only OTP (no password). Same response shape as login OTP step.

```bash
curl -s -X POST "$BASE_URL/api/v1/admin/otp/send" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@school.com"
  }'
```

---



### `POST /api/v1/admin/otp/verify`

Verify email OTP → JWT.

```bash
curl -s -X POST "$BASE_URL/api/v1/admin/otp/verify" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "challenge_id": "550e8400-e29b-41d4-a716-446655440000",
    "otp": "123456"
  }'
```

**Response** `200`**:**

```json
{
  "success": true,
  "token": "<jwt>",
  "token_type": "Bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "name": "Admin Name",
    "email": "admin@school.com",
    "mobile": "9876543210",
    "role": "school_admin",
    "school_id": 1
  }
}
```

---



### `POST /api/v1/admin/otp/mobile/send`

```bash
curl -s -X POST "$BASE_URL/api/v1/admin/otp/mobile/send" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "mobile": "9876543210"
  }'
```

**Response** `200`**:**

```json
{
  "success": true,
  "message": "If this account is registered, an OTP has been sent."
}
```

---



### `POST /api/v1/admin/otp/mobile/verify`

```bash
curl -s -X POST "$BASE_URL/api/v1/admin/otp/mobile/verify" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "mobile": "9876543210",
    "otp": "123456"
  }'
```

**Response** `200`**:** same JWT shape as email OTP verify.

---



### `GET /api/v1/admin/me`

Requires admin JWT.

```bash
curl -s "$BASE_URL/api/v1/admin/me" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $ADMIN_TOKEN"
```

**Response** `200`**:**

```json
{
  "id": 1,
  "name": "Admin Name",
  "email": "admin@school.com",
  "mobile": "9876543210",
  "role": "school_admin",
  "school_id": 1,
  "status": "active"
}
```

---



### `POST /api/v1/admin/password/change/send`

Profile password change — step 1. Requires admin JWT. Validates current password, sends email OTP.

```bash
curl -s -X POST "$BASE_URL/api/v1/admin/password/change/send" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "current_password": "old-password",
    "password": "NewPassword@123",
    "password_confirmation": "NewPassword@123"
  }'
```

**Response** `200`**:**

```json
{
  "success": true,
  "message": "If this account is registered, an OTP has been sent.",
  "challenge_id": "550e8400-e29b-41d4-a716-446655440000"
}
```

---



### `POST /api/v1/admin/password/change/resend`

Requires admin JWT. Resends OTP for pending password change.

```bash
curl -s -X POST "$BASE_URL/api/v1/admin/password/change/resend" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $ADMIN_TOKEN"
```

---



### `POST /api/v1/admin/password/change/verify`

Requires admin JWT. Step 2 — verify OTP and update password.

```bash
curl -s -X POST "$BASE_URL/api/v1/admin/password/change/verify" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "challenge_id": "550e8400-e29b-41d4-a716-446655440000",
    "otp": "123456"
  }'
```

**Response** `200`**:**

```json
{
  "success": true,
  "message": "Password updated successfully."
}
```

---



### `POST /api/v1/admin/logout`

Requires admin JWT. **Response** `204`**.**

```bash
curl -s -o /dev/null -w "%{http_code}" -X POST "$BASE_URL/api/v1/admin/logout" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $ADMIN_TOKEN"
```

---



## SuperAdmin API

Same patterns as Admin under `/api/v1/superadmin/*`.

### `POST /api/v1/superadmin/login`

```bash
curl -s -X POST "$BASE_URL/api/v1/superadmin/login" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "superadmin@gmail.com",
    "password": "your-password"
  }'
```

**Response** `200`**:**

```json
{
  "success": true,
  "message": "If this account is registered, an OTP has been sent.",
  "challenge_id": "550e8400-e29b-41d4-a716-446655440000"
}
```

---



### `POST /api/v1/superadmin/otp/send`

```bash
curl -s -X POST "$BASE_URL/api/v1/superadmin/otp/send" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "superadmin@gmail.com"
  }'
```

---



### `POST /api/v1/superadmin/otp/verify`

```bash
curl -s -X POST "$BASE_URL/api/v1/superadmin/otp/verify" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "challenge_id": "550e8400-e29b-41d4-a716-446655440000",
    "otp": "123456"
  }'
```

**Response** `200`**:**

```json
{
  "success": true,
  "token": "<jwt>",
  "token_type": "Bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "name": "Super Admin",
    "email": "superadmin@gmail.com",
    "mobile": null,
    "role": "superadmin",
    "permissions": []
  }
}
```

---



### `POST /api/v1/superadmin/otp/mobile/send`

```bash
curl -s -X POST "$BASE_URL/api/v1/superadmin/otp/mobile/send" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "mobile": "9876543210"
  }'
```

**Response** `200`**:**

```json
{
  "success": true,
  "is_active": true,
  "message": "If this account is registered, an OTP has been sent."
}
```

---



### `POST /api/v1/superadmin/otp/mobile/verify`

```bash
curl -s -X POST "$BASE_URL/api/v1/superadmin/otp/mobile/verify" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "mobile": "9876543210",
    "otp": "123456"
  }'
```

**Response** `200`**:** JWT + user (includes `is_active` checks on login paths).

---



### `GET /api/v1/superadmin/me`

```bash
curl -s "$BASE_URL/api/v1/superadmin/me" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $SUPERADMIN_TOKEN"
```

---



### `POST /api/v1/superadmin/password/change/send`

```bash
curl -s -X POST "$BASE_URL/api/v1/superadmin/password/change/send" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $SUPERADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "current_password": "old-password",
    "password": "NewPassword@123",
    "password_confirmation": "NewPassword@123"
  }'
```

---



### `POST /api/v1/superadmin/password/change/resend`

```bash
curl -s -X POST "$BASE_URL/api/v1/superadmin/password/change/resend" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $SUPERADMIN_TOKEN"
```

---



### `POST /api/v1/superadmin/password/change/verify`

```bash
curl -s -X POST "$BASE_URL/api/v1/superadmin/password/change/verify" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $SUPERADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "challenge_id": "550e8400-e29b-41d4-a716-446655440000",
    "otp": "123456"
  }'
```

---



### `POST /api/v1/superadmin/logout`

Requires superadmin JWT. **Response** `204`.

```bash
curl -s -o /dev/null -w "%{http_code}" -X POST "$BASE_URL/api/v1/superadmin/logout" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $SUPERADMIN_TOKEN"
```

---

## Token refresh & introspect

### `POST /api/v1/token/refresh`

Exchange a refresh token for a new access token (and rotated refresh token).

```bash
curl -s -X POST "$BASE_URL/api/v1/token/refresh" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{"refresh_token":"<refresh_token>"}'
```

**Response** `200`:

```json
{
  "success": true,
  "token": "<access_token>",
  "refresh_token": "<new_refresh_token>",
  "token_type": "Bearer",
  "expires_in": 3600
}
```

### `POST /api/v1/token/introspect`

Validate a JWT and return claims (used by gateway / internal checks).

```bash
curl -s -X POST "$BASE_URL/api/v1/token/introspect" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{"token":"<access_or_refresh_token>"}'
```

---

## Password provisioning & reset

Password **create** and **admin-initiated reset** live in this service. The monolith creates/updates profile fields (photo, admission number, aadhaar, etc.) after the identity service returns the new user `id`.

### `POST /api/v1/password/hash`

Hash a plaintext password for deferred storage (e.g. staff request wizard). Internal key only — no JWT.

```bash
curl -s -X POST "$BASE_URL/api/v1/password/hash" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{"password":"TempPass123"}'
```

**Response** `200`: `{ "success": true, "hash": "$2y$..." }`

### `POST /api/v1/superadmin/admins`

Create an admin with a provisioned password. Requires superadmin JWT.

```bash
curl -s -X POST "$BASE_URL/api/v1/superadmin/admins" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $SUPERADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "School Admin",
    "email": "admin@school.com",
    "password": "SecurePass123",
    "role": "school_admin",
    "school_id": 1,
    "status": "active"
  }'
```

**Response** `201`: `{ "success": true, "id": 42, "admin": { ... } }`

### `POST /api/v1/superadmin/admins/{admin}/password/reset`

Reset an existing admin password (superadmin edit form).

### `POST /api/v1/superadmin/sub-superadmins`

Create a sub-superadmin with password and optional sidebar `permissions` map.

### `POST /api/v1/superadmin/sub-superadmins/{subSuperAdmin}/password/reset`

Reset sub-superadmin password on edit.

### `POST /api/v1/admin/students`

Create a student with provisioned password. Requires admin JWT. Student is scoped to the admin's `school_id`.

```bash
curl -s -X POST "$BASE_URL/api/v1/admin/students" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Authorization: Bearer $ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Rahul Kumar",
    "email": "rahul@school.com",
    "password": "StudentPass123"
  }'
```

**Response** `201`: `{ "success": true, "id": 101, "student": { ... } }`

### `POST /api/v1/admin/students/bulk`

Batch-create up to 500 students (CSV import). Body: `{ "students": [{ "name", "email", "password" }, ...] }`.

**Response** `200`: `{ "success": true, "created": [...], "skipped": [...], "failed": [...] }`

### `POST /api/v1/admin/students/{student}/password/reset`

Reset student password from admin edit form. Optional `must_change_password` boolean.

---



## Full admin login example (bash)

```bash
export BASE_URL="http://127.0.0.1:3001"
export INTERNAL_KEY="change-me-shared-internal-key"

# Step 1: password + get challenge_id
LOGIN=$(curl -s -X POST "$BASE_URL/api/v1/admin/login" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@school.com","password":"your-password"}')

CHALLENGE_ID=$(echo "$LOGIN" | php -r 'echo json_decode(file_get_contents("php://stdin"))->challenge_id;')

# Step 2: verify OTP from email
curl -s -X POST "$BASE_URL/api/v1/admin/otp/verify" \
  -H "X-OEMS-Internal-Key: $INTERNAL_KEY" \
  -H "Content-Type: application/json" \
  -d "{\"challenge_id\":\"$CHALLENGE_ID\",\"otp\":\"123456\"}"
```

---



## Rate limits (per IP)


| Limiter                 | Routes                     | Limit  |
| ----------------------- | -------------------------- | ------ |
| `student-login`         | `POST /student/login`      | 5/min  |
| `student-otp-send`      | `POST /student/otp/send`   | 5/min  |
| `student-otp-verify`    | `POST /student/otp/verify` | 10/min |
| `student-password-change` | student profile password + force change | 5/min |
| `token-refresh`       | `POST /token/refresh`      | 20/min |
| `token-introspect`    | `POST /token/introspect`   | 120/min |
| `password-hash`       | `POST /password/hash`      | 30/min |
| `admin-login`           | `POST /admin/login`        | 5/min  |
| `admin-otp-send`        | email + mobile send        | 5/min  |
| `admin-otp-verify`      | email + mobile verify      | 10/min |
| `admin-password-change` | profile change + student provision/reset | 5/min  |
| `superadmin-*`          | same pattern               | same   |


Returns `429` when exceeded.

---



## Environment reference


| Variable                                      | Purpose                                               |
| --------------------------------------------- | ----------------------------------------------------- |
| `DB_*`                                        | Shared OEMS MySQL (`users`, `admins`, `super_admins`) |
| `JWT_SECRET`                                  | HS256 shared secret (used when `JWT_ALGORITHM=HS256`) |
| `JWT_ALGORITHM`                               | `HS256` (default) or `RS256`                          |
| `JWT_PRIVATE_KEY` / `JWT_PUBLIC_KEY`          | Required for RS256 signing/verification               |
| `JWT_PRIVATE_KEY_PASSPHRASE`                  | Optional passphrase for private key                   |
| `JWT_KID` / `JWT_JWKS_URL`                    | Optional key id + JWKS verification source            |
| `JWT_REFRESH_EXPIRES_IN`                      | Refresh token TTL seconds                             |
| `JWT_ISSUER`                                  | Default `oems-identity`                               |
| `JWT_EXPIRES_IN`                              | Token TTL seconds (default `3600`)                    |
| `INTERNAL_SERVICE_KEY`                        | Must match monolith `AUTH_INTERNAL_SERVICE_KEY`       |
| `CACHE_STORE` / `OTP_CACHE_STORE` / `REDIS_*` | OTP challenges + JWT blacklist                        |
| `OTP_STATIC` / `OTP_STATIC_VALUE`             | Dev only: force fixed OTP (default `123456`). `local` env also forces it |
| `MAIL_*`                                      | Admin / SuperAdmin email OTP                          |
| `SMS_*`                                       | Student + mobile OTP                                  |
| `SERVICE_NAME`                                | Consul registration name                              |
| `CONSUL_REGISTER`                             | `false` for local without Consul                      |
| `PORT`                                        | Default `3001`                                        |


---



## Monolith integration


| Actor      | Monolith controller / flow                             | Session keys                                                                                                                   |
| ---------- | ------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------ |
| Student    | `Student\Auth\LoginController`, `OtpLoginController`, `ProfileController`, `ForcePasswordChangeController` | `student_auth_token`, `student_refresh_token`, `student_password_change_challenge_id`                                          |
| Admin      | `Admin\Auth\LoginController`, `ProfileController`, `StudentController` (create / bulk / edit password) | `admin_password_change_challenge_id`, `admin_auth_token`, `admin_refresh_token`                                                |
| SuperAdmin | `SuperAdmin\Auth\LoginController`, `ProfileController`, `AdminController`, `SubSuperAdminController` | `superadmin_auth_challenge_id`, `superadmin_password_change_challenge_id`, `superadmin_auth_token`, `superadmin_refresh_token` |
| Staff req. | `Admin\StaffRequestController` (step 3 hash via micro) | —                                                                                                                              |


UI (Blade) stays on monolith. This service is **backend-only**.

---



## Endpoint summary (39 routes)


| Method | Path                                                           | Auth                          |
| ------ | -------------------------------------------------------------- | ----------------------------- |
| GET    | `/health`                                                      | None                          |
| POST   | `/api/v1/student/login`                                        | Internal key                  |
| POST   | `/api/v1/student/otp/send`                                     | Internal key                  |
| POST   | `/api/v1/student/otp/verify`                                   | Internal key                  |
| POST   | `/api/v1/token/refresh`                                        | Internal key                  |
| POST   | `/api/v1/token/introspect`                                     | Internal key                  |
| POST   | `/api/v1/password/hash`                                        | Internal key                  |
| GET    | `/api/v1/student/me`                                           | Internal key + student JWT    |
| POST   | `/api/v1/student/password/force-change`                        | Internal key + student JWT    |
| POST   | `/api/v1/student/password/change/send`                         | Internal key + student JWT    |
| POST   | `/api/v1/student/password/change/resend`                       | Internal key + student JWT    |
| POST   | `/api/v1/student/password/change/verify`                       | Internal key + student JWT    |
| POST   | `/api/v1/student/logout`                                       | Internal key + student JWT    |
| POST   | `/api/v1/admin/login`                                          | Internal key                  |
| POST   | `/api/v1/admin/otp/send`                                       | Internal key                  |
| POST   | `/api/v1/admin/otp/verify`                                     | Internal key                  |
| POST   | `/api/v1/admin/otp/mobile/send`                                | Internal key                  |
| POST   | `/api/v1/admin/otp/mobile/verify`                              | Internal key                  |
| GET    | `/api/v1/admin/me`                                             | Internal key + admin JWT      |
| POST   | `/api/v1/admin/students`                                       | Internal key + admin JWT      |
| POST   | `/api/v1/admin/students/bulk`                                  | Internal key + admin JWT      |
| POST   | `/api/v1/admin/students/{student}/password/reset`              | Internal key + admin JWT      |
| POST   | `/api/v1/admin/password/change/send`                           | Internal key + admin JWT      |
| POST   | `/api/v1/admin/password/change/resend`                         | Internal key + admin JWT      |
| POST   | `/api/v1/admin/password/change/verify`                         | Internal key + admin JWT      |
| POST   | `/api/v1/admin/logout`                                         | Internal key + admin JWT      |
| POST   | `/api/v1/superadmin/login`                                     | Internal key                  |
| POST   | `/api/v1/superadmin/otp/send`                                  | Internal key                  |
| POST   | `/api/v1/superadmin/otp/verify`                                | Internal key                  |
| POST   | `/api/v1/superadmin/otp/mobile/send`                           | Internal key                  |
| POST   | `/api/v1/superadmin/otp/mobile/verify`                         | Internal key                  |
| GET    | `/api/v1/superadmin/me`                                        | Internal key + superadmin JWT |
| POST   | `/api/v1/superadmin/admins`                                    | Internal key + superadmin JWT |
| POST   | `/api/v1/superadmin/sub-superadmins`                           | Internal key + superadmin JWT |
| POST   | `/api/v1/superadmin/admins/{admin}/password/reset`             | Internal key + superadmin JWT |
| POST   | `/api/v1/superadmin/sub-superadmins/{subSuperAdmin}/password/reset` | Internal key + superadmin JWT |
| POST   | `/api/v1/superadmin/password/change/send`                      | Internal key + superadmin JWT |
| POST   | `/api/v1/superadmin/password/change/resend`                    | Internal key + superadmin JWT |
| POST   | `/api/v1/superadmin/password/change/verify`                    | Internal key + superadmin JWT |
| POST   | `/api/v1/superadmin/logout`                                    | Internal key + superadmin JWT |


