# Student Auth Microservice — Pilot Plan (OEMS)

**Purpose:** First microservice for DevOps practice (Consul + service discovery).  
**Scope:** Student login only. All other modules (practice exam, dashboard, admin) stay on Laravel monolith.  
**Date:** July 2026

---

## 1. What we are NOT doing in this pilot

- Registration / olympiad public registration
- Live exam, heartbeat, submit, violations
- Admin or Super Admin login
- Full database split (shared `users` table is OK for pilot)

---

## 2. Architecture

```
[Student Browser]
       │
       ▼
[Laravel Monolith] ── UI: login page, dashboard, practice exam
       │
       │  (discover via Consul)
       ▼
[Consul] ──► [student-auth-service] ──► MySQL `users` table (read + password verify)
```

**Consul responsibilities (DevOps):**

| Feature | Use |
|---------|-----|
| Service registration | `student-auth` registers on startup with port + health URL |
| Service discovery | Monolith asks Consul for healthy `student-auth` instances |
| Health checks | Remove dead instances from rotation |
| KV (optional) | JWT public key, rate-limit flags |

**Service name (recommended):** `student-auth`  
**Health endpoint:** `GET /health` → `200 {"status":"ok"}`

---

## 3. Auth Microservice API Spec

Base path: `/api/v1`  
Content-Type: `application/json`

### 3.1 Health check

```
GET /health
```

**Response 200:**
```json
{
  "status": "ok",
  "service": "student-auth",
  "version": "1.0.0"
}
```

---

### 3.2 Email + password login

```
POST /api/v1/student/login
```

**Request:**
```json
{
  "email": "student@school.com",
  "password": "secret123"
}
```

**Validation:**
- `email`: required, valid email
- `password`: required, string

**Business rules (match current Laravel):**
- User must exist in `users` table
- `role` = `student`
- `status` = `active`
- Password verified with bcrypt (same hash as Laravel)

**Response 200:**
```json
{
  "success": true,
  "token": "<JWT access token>",
  "token_type": "Bearer",
  "expires_in": 3600,
  "user": {
    "id": 42,
    "name": "Rahul Sharma",
    "email": "student@school.com",
    "school_id": 5,
    "must_change_password": false
  }
}
```

**Response 401:**
```json
{
  "success": false,
  "message": "Invalid credentials or your account is inactive."
}
```

**Response 429:** Rate limit exceeded (align with monolith: 5/min per IP)

---

### 3.3 Validate token (for monolith / gateway)

```
GET /api/v1/student/me
Authorization: Bearer <token>
```

**Response 200:**
```json
{
  "id": 42,
  "name": "Rahul Sharma",
  "email": "student@school.com",
  "role": "student",
  "school_id": 5,
  "status": "active",
  "must_change_password": false
}
```

**Response 401:** Invalid or expired token

---

### 3.4 Logout (optional for pilot)

```
POST /api/v1/student/logout
Authorization: Bearer <token>
```

If using JWT blacklist → store `jti` in Redis until expiry.  
**Response 204** No content.

---

### 3.5 OTP send (Phase 1b — after email login works)

```
POST /api/v1/student/otp/send
```

**Request:**
```json
{
  "phone": "9876543210"
}
```

**Rules:**
- Normalize phone (strip spaces)
- Find user: `phone_number`, `role=student`, `status=active`
- Generate 6-digit OTP, store in Redis: `student_otp:{phone}` TTL 10 min
- Send SMS via shared SMS provider (or monolith still sends SMS in pilot)

**Response 200:**
```json
{
  "message": "OTP sent to your phone number."
}
```

---

### 3.6 OTP verify (Phase 1b)

```
POST /api/v1/student/otp/verify
```

**Request:**
```json
{
  "phone": "9876543210",
  "otp": "123456"
}
```

**Response 200:** Same shape as login (JWT + user object)

---

## 4. JWT contract (monolith + micro must agree)

| Claim | Value |
|-------|--------|
| `sub` | User ID |
| `role` | `student` |
| `school_id` | School ID |
| `exp` | 1 hour (access token) |
| `iss` | `oems-student-auth` |

**Signing:** RS256 (public key in Consul KV or monolith `.env`) OR HS256 shared secret for pilot only.

**Monolith:** Validates JWT OR calls `GET /student/me` on auth service.

---

## 5. Laravel monolith changes (backend checklist)

### 5.1 Environment variables

```env
AUTH_SERVICE_NAME=student-auth
CONSUL_HTTP_ADDR=http://127.0.0.1:8500
AUTH_SERVICE_FALLBACK_URL=http://127.0.0.1:3001
AUTH_JWT_PUBLIC_KEY_PATH=/path/to/public.pem
# OR for pilot only:
AUTH_JWT_SECRET=shared-secret-with-auth-service
AUTH_USE_MICROSERVICE=true
```

### 5.2 New files (suggested)

| File | Purpose |
|------|---------|
| `app/Services/Auth/ConsulService.php` | Resolve `student-auth` healthy URL from Consul |
| `app/Services/Auth/StudentAuthClient.php` | HTTP client: login, me, logout |
| `app/Http/Middleware/ValidateStudentAuthToken.php` | Optional JWT validation |

### 5.3 Modify existing files

| File | Change |
|------|--------|
| `app/Http/Controllers/Student/Auth/LoginController.php` | On submit: if `AUTH_USE_MICROSERVICE`, call auth service → on success `Auth::loginUsingId($userId)` + store token in session |
| `routes/web.php` | No route change required for pilot |
| `config/services.php` | Add `student_auth` config block |

### 5.4 Login flow (pilot)

1. Student submits login form on monolith (unchanged UI).
2. `LoginController` calls Consul → gets auth service URL.
3. POST credentials to auth microservice.
4. On success: `Auth::loginUsingId($id)`, `session()->regenerate()`.
5. If `must_change_password` → redirect `student.password.force` (unchanged).
6. Else → `student.dashboard` → practice exam works as today.

### 5.5 Auth mode (no automatic fallback)

When `AUTH_USE_MICROSERVICE=true`, the monolith calls the auth microservice only. If Consul or the service is down, login shows an error — switch `AUTH_USE_MICROSERVICE=false` in root `.env` for monolith login.

`AUTH_SERVICE_FALLBACK_URL` is used when Consul has no healthy instance (not a runtime fallback to `Auth::attempt()`).

---

## 6. Consul registration example (DevOps)

Auth service on startup:

```json
{
  "ID": "student-auth-1",
  "Name": "student-auth",
  "Address": "10.0.0.12",
  "Port": 3001,
  "Check": {
    "HTTP": "http://10.0.0.12:3001/health",
    "Interval": "10s",
    "Timeout": "2s"
  }
}
```

Monolith discovery (pseudo):

```
GET http://consul:8500/v1/health/service/student-auth?passing
→ use first passing instance address:port
```

---

## 7. Database (pilot)

| Approach | Pilot | Production later |
|----------|-------|------------------|
| Shared DB | Auth service reads `users` table directly | OK for pilot |
| Split DB | Not yet | Auth service owns credentials |

**Required columns:** `id`, `email`, `password`, `role`, `status`, `school_id`, `phone_number`, `must_change_password`, `deleted_at` (soft deletes)

---

## 8. Testing checklist

- [ ] Auth service registers in Consul UI (`http://consul:8500`)
- [ ] Health check passes
- [ ] Student email login via micro → dashboard loads
- [ ] `must_change_password` redirect still works
- [ ] Practice / mock exam works after micro login
- [ ] Invalid credentials return same error message as before
- [ ] Auth service stopped → set `AUTH_USE_MICROSERVICE=false` for monolith login
- [ ] Rate limiting on login endpoint

---

## 9. Rollout phases

| Phase | Deliverable |
|-------|-------------|
| **0** | Consul + auth service skeleton + `/health` |
| **1** | Email/password login + monolith integration |
| **1b** | OTP send/verify in auth service |
| **2** | Load test auth service only (not exam) |
| **3** | Next microservice: Exam Engine (separate project) |

---

## 10. Suggested tech stack (DevOps choice)

| Layer | Options |
|-------|---------|
| Auth micro | **Laravel 12 API-only** (`services/student-auth-laravel/`) |
| Consul | HashiCorp Consul agent + server |
| Gateway | Nginx / Traefik / Kong (optional in pilot) |
| Redis | OTP + JWT blacklist (phase 1b) |

---

## 11. One-line summary for client

> Pilot microservice = **Student Login only**, discovered via **Consul**. Practice exams and all admin features remain on the **Laravel monolith** until the auth pilot is stable.
