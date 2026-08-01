# OEMS Platform Memory

Last updated: 2026-08-01

## Fail-hard micros (3001–3014)

Domain micros + fail-hard wiring: done. BFFs: 3015 / 3016 / 3017.

## 3013 vidyasetu-web

- **Port:** `3013` · Laravel Blade (purana UI) → BFF → micros
- **Checklist (ticks):** `docs/vidyasetu-web-phases.md` — update on every slice
- **Phase 0:** `[x]` scaffold
- **Phase 1:** `[~]` shell/auth (student OTP ok; admin/SA password; assets open)
- **Phase 2–3:** marketing/olympiad not started (temp `/` welcome only)
- **Phase 4 student:** `[~]` dashboard/profile/instructions/elearning/exams list/results/history wired; live exam + marksheet + full notif CRUD open
- **Phase 5–6:** admin/superadmin login stubs only
- **Run:** `cd services/vidyasetu-web && composer dump-autoload && php artisan serve --port=3013`

## Deferred

React/Node, notification-service, live-exam on web, admin/SA full migrate, monolith cutover flags
