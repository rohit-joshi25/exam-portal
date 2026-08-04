# OEMS Platform Memory

Last updated: 2026-08-04 (web Phase 2 marketing done)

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

- Phase 2 marketing done: `/` full landing (settings portal links via internal key), `/documentation/*`, `/e-leaning`, `/request-demo` (mail)
- Phase 4 mostly done: exams list/mock via exam-engine, live start/heartbeat/answers/submit/violations/LiveKit via BFF, notifications CRUD-ish, marksheet view
- Run: web `:3013` + student-bff `:3015` + identity/exam/proctoring/student as needed; settings `:3011` for welcome links
- Still open: `STUDENT_UI_USE_WEB` cutover flag; admin/SA portals; olympiad (Phase 3)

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
| 3009 | registration | hybrid gateway |

## Parallel track

- contracts `:3006`, platform `:3008`, BFFs `3015–3017`, web `:3013` Blade

## App-dev still open

- Phase 3 olympiad; Phase 5–6 web portals; BFF env for admin/SA; notification port from ops
