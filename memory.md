# OEMS Platform Memory

Last updated: 2026-08-08 (violation media proxy + practice/attempt marking + Kong/smoke samples)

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

## Web `:3013` + BFFs `3015–3017`

- Phase 2–6 portals migrated; Phase 8 harden done
- Student gap-fix + Phase-5 micro BFF cutover done
- Admin stubs: exports, logo, samples, violation snapshot/evidence, practice solutions, attempt detail + manual marking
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

## App-dev still open (web)

- Monitor Blocks error path still falls back to `comingSoon` view (happy path is wired)
- Phase 7.3 monolith Blade removal — after soak (not now)
