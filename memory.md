# OEMS Platform Memory

Last updated: 2026-08-06 (Phase 8.1–8.5 web harden complete)

## Source of truth

- **Repo/ownership map:** `OEMS-microservices-repo-code-mapping.pdf`
- **Ports:** `serice&portnumber.jpeg` only (`3000–3013`). Do not invent ports.
  - **Extra (assigned in READMEs, not on image):** question-bank `3014`, BFFs `3015–3017`. Notification port still TBD.
- **Web phases:** `docs/vidyasetu-web-phases.md`
- **memory.md path:** `OEMS/OEMS/memory.md` (this file)

## Rule

App-dev implements **only** what PDF lists. Ports / Kafka / Helm = ops.
Local artisan serve: DB/Redis/Consul → Docker host `3.110.54.199`. Never put secrets in `.env.example`.
Browser UI → BFFs only (no `INTERNAL_SERVICE_KEY` in browser).

## Web `:3013` + Student BFF `:3015`

- Phase 2–6 portals done (marketing, olympiad, student, admin, superadmin)
- Phase 8 harden **done** (app-dev): CSP/`SecurityHeaders`, secure cookies + trustProxies, login/OTP limits, 401/403/503, live-exam a11y
- Prod HTTPS: set `SESSION_SECURE_COOKIE=true`, `FORCE_HTTPS=true`, `APP_URL=https://…`
- Cutover flags (monolith, default **false**): `STUDENT_UI_USE_WEB` / `ADMIN_UI_USE_WEB` / `SUPERADMIN_UI_USE_WEB` + `VIDYASETU_WEB_URL`
- Still open: Kong route cutover (7.1 Ops), soak + blade cleanup (7.3), smoke sign-off (7.4)

## Identity `:3001` / School `:3002` / Exam-engine `:3003`

- Feature-complete for PDF pilot (identity auth surface; school CRUD+staff; exam hot path A–C2)
- Shared MySQL pilot; exam still Laravel (Go/Node later); QB HTTP off by default; no Kafka
- **2026-08-03:** identity/school/exam `.env` DB+Redis on Docker; identity cache redis

## Admin `:3005` + Student `:3012`

- Admin ConsulRegistrar default fixed to `admin-service`
- Student inbox temporary until notification-service cutover

## Proctoring `:3004` + Media `:3007`

- Snapshots via media; LiveKit tokens in proctoring
- Gaps later: Redis pub/sub WS, Kafka

## Phase-5 domain (API-live, shared DB strangler)

| Port | Service | Notes |
|------|---------|-------|
| 3012 | student | Implemented |
| 3014 | question-bank | CRUD + import |
| TBD | notification | port TBD; no `.env` often |
| 3011 | settings | rules buckets + welcome portal keys |
| 3010 | reporting | no `.env` often |
| 3009 | registration | olympiad + payment order/verify + SA school payment credentials |

## Parallel track

- contracts `:3006`, platform `:3008`, BFFs `3015–3017`, web `:3013` Blade

## App-dev still open

- Phase 7 smoke checklist sign-off; Kong cutover waits on ops; notification port from ops
