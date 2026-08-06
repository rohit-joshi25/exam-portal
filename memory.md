# OEMS Platform Memory

Last updated: 2026-08-06 (Vite CSS for portals; settings JWT claims; CSP Vite hosts)

## Source of truth

- **Repo/ownership map:** `OEMS-microservices-repo-code-mapping.pdf`
- **Ports:** `serice&portnumber.jpeg` only (`3000–3013`). Do not invent ports.
  - **Extra (assigned in READMEs, not on image):** question-bank `3014`, BFFs `3015–3017`, **notification `3018`**.
- **Web phases:** `docs/vidyasetu-web-phases.md`
- **memory.md path:** `OEMS/OEMS/memory.md` (this file)

## Rule

App-dev implements **only** what PDF lists. Ports / Kafka / Helm = ops.
Local artisan serve: DB/Redis/Consul → Docker host `3.110.54.199`. Never put secrets in `.env.example`.
Browser UI → BFFs only (no `INTERNAL_SERVICE_KEY` in browser).

## Web `:3013` + Student BFF `:3015`

- Phase 2–6 portals done (marketing, olympiad, student, admin, superadmin)
- Phase 8 harden **done** (app-dev): CSP/`SecurityHeaders` (script-src includes `blob:` for Tailwind CDN), secure cookies + trustProxies, login/OTP limits, 401/403/503, live-exam a11y
- Admin settings writes via admin-bff → school `:3002` + settings `:3011` (`/school`, `/settings/exam-rules`, `/settings/notifications`)
- Admin/SA profile password change OTP via identity (`INTERNAL_SERVICE_KEY` server-side only)
- SuperAdmin blades: use `web_date`/`web_diff`/`web_count`; `web_object` is null-safe (`__get` + exam helpers); route params use `->id`. Local SA BFF `:3017` must be up or pages flash BFF unreachable.
- Admin/Student blades: same date helpers + `web_between`; `admin_user()` has sidebar/staff helpers; student password OTP via identity (`/api/v1/student/password/change/*`). Local BFFs: admin `:3016`, student `:3015`.
- **Notification `:3018`:** inbox cutover — student/admin/SA BFFs proxy `/notifications*` → notification-service (not student-service legacy). Health `GET /health` OK locally after migrate.
- **Settings `:3011` (local):** SA settings pages need settings-service up; SA BFF `SETTINGS_SERVICE_URL=http://127.0.0.1:3011`. Web `SettingsController` reads keyed `value`, merges bucket defaults, passes welcome `$stats`/`$sectionTitle`/`$olympiadExams`, wraps PUT as `{value:…}`. Shared MySQL: `vidyasetu` / `vidyasetu_dev`. Settings JWT: superadmin trusts verified claims (no Eloquent required). Portal layouts use Vite Tailwind (`127.0.0.1:5173`); CSP allows Vite + legacy CDN.
- Prod HTTPS: set `SESSION_SECURE_COOKIE=true`, `FORCE_HTTPS=true`, `APP_URL=https://…`
- Cutover flags (monolith, default **false**): `STUDENT_UI_USE_WEB` / `ADMIN_UI_USE_WEB` / `SUPERADMIN_UI_USE_WEB` + `VIDYASETU_WEB_URL`
- Still open: Kong (7.1 Ops), soak/smoke (7.3–7.4), school logo upload, report/security export downloads

## Identity `:3001` / School `:3002` / Exam-engine `:3003`

- Feature-complete for PDF pilot (identity auth surface; school CRUD+staff; exam hot path A–C2)
- Shared MySQL pilot; exam still Laravel (Go/Node later); QB HTTP off by default; no Kafka
- **2026-08-03:** identity/school/exam `.env` DB+Redis on Docker; identity cache redis

## Admin `:3005` + Student `:3012`

- Admin ConsulRegistrar default fixed to `admin-service`
- Student inbox: use notification-service via BFF; set `STUDENT_LEGACY_AGGREGATES=false` when ready to disable student-service temporary inbox APIs

## Proctoring `:3004` + Media `:3007`

- Snapshots via media; LiveKit tokens in proctoring
- Gaps later: Redis pub/sub WS, Kafka

## Phase-5 domain (API-live, shared DB strangler)

| Port | Service | Notes |
|------|---------|-------|
| 3012 | student | Implemented |
| 3014 | question-bank | CRUD + import |
| 3018 | notification | Inbox + email/SMS dispatch; BFF-wired |
| 3011 | settings | rules buckets + welcome portal keys |
| 3010 | reporting | no `.env` often |
| 3009 | registration | olympiad + payment order/verify + SA school payment credentials |

## Parallel track

- contracts `:3006`, platform `:3008`, BFFs `3015–3017`, web `:3013` Blade

## App-dev still open

- Phase 7 smoke checklist sign-off; Kong cutover waits on ops
