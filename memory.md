# OEMS Platform Memory

Last updated: 2026-08-07 (web CSS: import monolith admin/SA theme into Vite app.css)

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

- Phase 2–6 portals migrated; Phase 8 harden done
- **2026-08-07 student gap-fix:** force-password (`must_change_password`), profile password OTP via identity, DomPDF marksheet download, school/global instructions + `max_violations` from student `/instructions`, notification dropdown composer
- Still open (next): Admin BFF school/settings/notifications + results/attempts; SA live-monitor/force-close/notifications; Kong (7.1 Ops); smoke sign-off
- Cutover flags (monolith, default **false**): `STUDENT_UI_USE_WEB` / `ADMIN_UI_USE_WEB` / `SUPERADMIN_UI_USE_WEB` + `VIDYASETU_WEB_URL`

## Identity `:3001` / School `:3002` / Exam-engine `:3003`

- Feature-complete for PDF pilot
- Shared MySQL pilot; exam still Laravel

## Admin `:3005` + Student `:3012`

- Student inbox temporary until notification-service; `/instructions` now also returns `max_violations`

## Proctoring `:3004` + Media `:3007`

- Snapshots via media; LiveKit tokens in proctoring

## Phase-5 domain

| Port | Service | Notes |
|------|---------|-------|
| 3012 | student | + max_violations on instructions |
| 3014 | question-bank | CRUD + import |
| TBD | notification | port TBD |
| 3011 | settings | rules buckets + welcome portal keys |
| 3010 | reporting | |
| 3009 | registration | olympiad + SA payment credentials |

## App-dev still open

- Admin High gaps (settings/notif BFF, results/attempts, exports, staff requests)
- SuperAdmin High gaps (live monitor/LiveKit/force-close, notifications BFF, section ACL)
- Phase 7 smoke + Kong
