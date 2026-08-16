# OEMS Platform Memory

Last updated: 2026-08-16 (staff-request emails: hide ciphertext when APP_KEY cannot decrypt)

## Source of truth

- **Repo/ownership map:** `OEMS-microservices-repo-code-mapping.pdf`
- **Ports:** `serice&portnumber.jpeg` only (`3000–3013`). Do not invent ports.
  - **Extra (README-assigned, not on image):** question-bank `3014`, BFFs `3015–3017`, notification `3018`. Confirm with ops for prod.
- **Web phases:** `docs/vidyasetu-web-phases.md`
- **memory.md path:** `OEMS/OEMS/memory.md` (this file)

## Rule

App-dev implements **only** what PDF lists. Ports / Kafka / Helm = ops.
Local artisan serve: DB/Redis/Consul → Docker host `3.110.54.199`. Never put secrets in `.env.example`.
Browser UI → BFFs only (no `INTERNAL_SERVICE_KEY` in browser).

## Local student dashboard

Web `:3013` → BFFs `:3015–3017` → domain micros on `3.110.54.199`. **Local now:** settings `:3011`, notification `:3018`, student-service `:3012` (BFF student points here so profile includes aadhar), school-service `:3002` (admin BFF staff-requests). Host still missing platform `:3008` and contracts `:3006`.

## Web `:3013` + BFFs `3015–3017`

- Phase 2–6 portals migrated; Phase 8 harden done
- Student gap-fix + Phase-5 micro BFF cutover done
- Admin stubs: exports, logo, samples, violation snapshot/evidence, practice solutions, attempt detail + manual marking
- Admin staff wizard: nested `staff_wizard` session (`step1`/`step2`/`step3`); submit via BFF `POST /api/v1/staff-requests` → school-service (not admin `POST /staff`)
- Web `BffClient` retries once after `POST /api/v1/token/refresh` when a BFF call returns 401 (access JWT TTL ~1h; session stayed logged in without refresh)
- Admin staff submit: web posts school `staff-requests` payload; school JWT can use claims if `admins` row is missing. Local school `:3002` — restart admin BFF after `SCHOOL_SERVICE_URL` change
- Cutover flags (monolith, default **false**): `STUDENT_UI_USE_WEB` / `ADMIN_UI_USE_WEB` / `SUPERADMIN_UI_USE_WEB` + `VIDYASETU_WEB_URL`
- Kong / edge / smoke sign-off = **Ops only** (not app-dev)

## Violation evidence path

1. Reporting `GET /admin/reports/violations/{id}/snapshot/{kind}` → media `GET /internal/assets/by-key?storage_key=`
2. Admin-BFF proxies → web routes under `/admin/reports/...`
3. Evidence ZIP: `GET /admin/reports/violation-terminations/{attemptId}/evidence`

Reporting env: `MEDIA_SERVICE_URL=http://127.0.0.1:3007`

## Practice / attempts (exam-engine)

- `GET /exams/{id}/solution` (mock only)
- `GET /results/attempts`, `GET /attempts/{id}`
- `POST /answers/{id}/correct|wrong`

## Tailwind v4 form borders

Uncolored `border` / native inputs use `currentColor` (near-black). Web Vite (`:3013`) and monolith Vite both on Tailwind 4; unpinned `cdn.tailwindcss.com` also ships v4. Fix: gray-200/300 in `app.css` `@layer base`; pin CDN to `3.4.17` on monolith Blade that still uses the Play CDN.

## App-dev still open (web)

- Monitor Blocks error path still falls back to `comingSoon` view (happy path is wired)
- Phase 7.3 monolith Blade removal — after soak (not now)
