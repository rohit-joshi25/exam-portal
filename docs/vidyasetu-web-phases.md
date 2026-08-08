# vidyasetu-web (3013) — Phase-wise plan

**Port:** `3013`  
**Stack decision (team):** **Laravel + Blade only** for now. PDF originally said React — **deferred**. No Node/React SPA in this pass.  
**Rule:** Browser/UI talks to **BFFs** (`3015/3016/3017`), not domain micros with internal keys.  
**UI approach:** Purana monolith Blade migrate (not a new redesign).  
**Docs rule:** Har slice ke saath is file mein ticks update karo (`[x]` / `[~]` / `[ ]`) + `memory.md` + neeche change log.

**Run when ready:** ops will start `:3013` later; this file is the checklist so nothing is missed.

---

## Progress snapshot (keep current)

| Phase | Status | Notes |
| ----- | ------ | ----- |
| 0 Scaffold | **Done** | Real web app, PORT=3013 |
| 1 Shared shell | **Done** | Layouts, JWT session, BFF/identity clients, login+OTP all portals, Vite assets, trustProxies |
| 2 Marketing | **Done** | Landing, docs, e-leaning, demo request form |
| 3 Olympiad | **Done** | Wizard + payment via registration-service; status/resume |
| 4 Student portal | **Done** | Force-pw + OTP change; marksheet PDF; instructions; notif → notification-service via BFF |
| 5 Admin portal | **Done** | Modules + monitor/reports/QB/settings/logo/violations/practice/attempt marking via BFF |
| 6 SuperAdmin | **Done** | OTP + modules + payment credentials + notif/settings/reports; `SUPERADMIN_UI_USE_WEB` ready |
| 7–8 Cutover / harden | **Dev done / Ops open** | Phase 8 all `[x]`; 7.1 Kong + 7.3 soak Blade delete + 7.4 smoke sign-off = **Ops** |

---

## Status legend

- `[ ]` not started  
- `[~]` in progress  
- `[x]` done

Update this file as each phase completes.

---

## Phase 0 — Decisions & clean scaffold

**Goal:** Correct empty/Laravel web app (not a BFF clone).


| #   | Task                                                                                         | Owner | Status |
| --- | -------------------------------------------------------------------------------------------- | ----- | ------ |
| 0.1 | Confirm stack: Laravel Blade on `:3013` (no React/Node)                                      | Dev   | `[x]`  |
| 0.2 | Confirm UI → BFF only (student/admin/superadmin BFFs)                                        | Dev   | `[x]`  |
| 0.3 | Replace accidental `services/vidyasetu-web` (currently BFF-like copy) with real web scaffold | Dev   | `[x]`  |
| 0.4 | `.env.example`: `PORT=3013`, BFF base URLs, no `INTERNAL_SERVICE_KEY` in browser paths       | Dev   | `[x]`  |
| 0.5 | README: owns UI only; does not own domain DB                                                 | Dev   | `[x]`  |
| 0.6 | `memory.md` entry for 3013 plan                                                              | Dev   | `[x]`  |


**Exit:** `php artisan serve --port=3013` shows health/welcome only. ✅

---



## Phase 1 — Shared shell (layouts, auth session bridge)

**Goal:** One Laravel app with 4 “portals” sharing auth cookie/session pattern.


| #   | Task                                                                                                                       | Status |
| --- | -------------------------------------------------------------------------------------------------------------------------- | ------ |
| 1.1 | Layouts: `layouts/marketing`, `layouts/student` (monolith), `layouts/admin`, `layouts/superadmin`                          | `[x]`  |
| 1.2 | Auth: student login Blade + password + OTP (identity); admin/superadmin password + OTP login                               | `[x]`  |
| 1.3 | Session stores JWT access + refresh (httpOnly session; never expose internal key)                                          | `[x]`  |
| 1.4 | HTTP clients: `BffClient` + `IdentityClient`                                                                               | `[x]`  |
| 1.5 | Middleware: `EnsurePortalSession` for student/admin/superadmin                                                             | `[x]`  |
| 1.6 | Shared assets: CSS/JS from monolith via Vite `app.css` / portal assets                                                     | `[x]`  |
| 1.7 | `APP_URL`/BFF URLs in `.env.example`; trusted proxies / CORS polish                                                        | `[x]`  |


**Exit:** Login + logout works for student/admin/superadmin against identity; dashboards hit BFFs. ✅

---



## Phase 2 — Marketing / public site

**Monolith source:** `WelcomeController`, `welcome`*, `document/*`, `e-leaning`, demo request.


| #   | Screen / route              | Monolith origin          | Calls                                                         | Status |
| --- | --------------------------- | ------------------------ | ------------------------------------------------------------- | ------ |
| 2.1 | `/` landing                 | `welcome`                | settings/welcome links (via settings or superadmin-bff later) | `[x]`  |
| 2.2 | Documentation pages         | `document/*`             | static / settings                                             | `[x]`  |
| 2.3 | Public e-learning marketing | `e-leaning` / document   | static or student-bff public if any                           | `[x]`  |
| 2.4 | Demo request form           | `DemoRequestController`  | BFF or mail endpoint (no secrets in browser)                  | `[x]`  |
| 2.5 | Static public assets        | `public/*` (non-uploads) | —                                                             | `[x]`  |


**Exit:** Marketing site standalone on `:3013` without admin/student login. ✅

> 2.1–2.5 done: full monolith landing (session portal flags), docs, public e-leaning, `/request-demo` mail form, welcome images + documentation.css.

---



## Phase 3 — Olympiad / public registration UI

**Monolith source:** `resources/views/olympiad/`* (~8 blades), olympiad routes.


| #   | Screen                                      | Backend                                                                                             | Status |
| --- | ------------------------------------------- | --------------------------------------------------------------------------------------------------- | ------ |
| 3.1 | Registration wizard (steps)                 | Prefer **registration-service** via thin web controllers **or** extend student-bff/public BFF later | `[x]`  |
| 3.2 | Payment return / success / fail pages       | Gateway stays server-side; UI only shows status                                                     | `[x]`  |
| 3.3 | Resume / status lookup pages                | registration APIs                                                                                   | `[x]`  |
| 3.4 | No payment secrets / merchant keys in Blade | checklist                                                                                           | `[x]`  |


**Note:** Payment order create/verify lives on **registration-service** (`PaymentGatewayService`); web only proxies. Credential decrypt needs shared strangler `APP_KEY`. Blade gets public `key_id` / session id / approve URL only.

**Exit:** Full olympiad register → pay → success on `:3013` against registration micro. ✅

---



## Phase 4 — Student portal (`/student/*`)

**Monolith source:** `resources/views/student/`* (~22 blades).  
**BFF:** `student-bff` `:3015`.


| #   | Screen                                                         | BFF route (target)                         | Status |
| --- | -------------------------------------------------------------- | ------------------------------------------ | ------ |
| 4.0 | Copy monolith student layout + views; `student_user()` helper  | —                                          | `[x]`  |
| 4.1 | Dashboard                                                      | `GET /api/v1/dashboard`                    | `[x]`  |
| 4.2 | Profile / instructions                                         | `/profile`, `/instructions`                | `[x]`  |
| 4.3 | Notifications (list + mark-all-read + unread-count)            | `/notifications*`                          | `[x]`  |
| 4.4 | E-learning                                                     | `/elearning`                               | `[x]`  |
| 4.5 | Exams list / history / results show                            | dashboard + `/results` + `/exams/history`  | `[x]`  |
| 4.5b| Marksheet download                                             | results marksheet                          | `[x]`  |
| 4.6 | Live exam + mock live runtime                                  | `/live-exam/context` + exam-engine via BFF | `[x]`  |
| 4.7 | System check                                                   | local UI only                              | `[x]`  |
| 4.8 | Remove/disable matching monolith student routes (feature flag) | `STUDENT_UI_USE_WEB=true`                  | `[x]`  |


**Exit:** Student can login → dashboard → exam → result using only `:3013` + `:3015` + domain micros.

---



## Phase 5 — Admin portal (`/admin/*`)

**Monolith source:** `resources/views/admin/`* (~63 blades).  
**BFF:** `admin-bff` `:3016`.

Migrate **module by module** (do not big-bang):


| #    | Module                                               | Views area             | BFF / micros                                    | Status |
| ---- | ---------------------------------------------------- | ---------------------- | ----------------------------------------------- | ------ |
| 5.1  | Dashboard                                            | `admin/dashboard`      | admin-bff `/dashboard`                          | `[x]`  |
| 5.2  | Students CRUD/bulk/batch                             | `admin/students`       | `/students`                                     | `[x]`  |
| 5.3  | Exams / schedules / slots                            | `admin/exams`          | `/exams` + exam-engine (extend BFF if gaps)     | `[x]`  |
| 5.4  | Questions / passages / import                        | `admin` questions      | `/questions` + QB (extend BFF)                  | `[x]`  |
| 5.5  | Live monitor                                         | `admin/exams/monitor`  | `/exams/{id}/live`                              | `[x]`  |
| 5.6  | Registrations                                        | exam registrations     | `/exams/{id}/registrations`                     | `[x]`  |
| 5.7  | Reports / violations UI                              | `admin/reports`        | `/reports/...` + snapshot/evidence via reporting→media | `[x]`  |
| 5.8  | Staff / school settings / gateways / elearning admin | remaining admin blades | extend admin-bff per screen                     | `[x]`  |
| 5.9  | Security logs (admin)                                | `admin/security`       | reporting via BFF                               | `[x]`  |
| 5.10 | Feature flag cutover                                 | `ADMIN_UI_USE_WEB`     | `[x]`                                           |        |


**Exit:** Critical admin paths (students, exams, monitor, reports) work on web; gaps listed in “BFF extensions” below.

---



## Phase 6 — SuperAdmin portal (`/superadmin/*`)

**Monolith source:** `resources/views/superadmin/`* (~48 blades).  
**BFF:** `superadmin-bff` `:3017`.


| #   | Module                                       | Status |
| --- | -------------------------------------------- | ------ |
| 6.1 | Dashboard + platform health                  | `[x]`  |
| 6.2 | Schools CRUD / suspend                       | `[x]`  |
| 6.3 | Admins / sub-superadmins / requests          | `[x]`  |
| 6.4 | Global settings / welcome links / exam rules | `[x]`  |
| 6.5 | Contracts                                    | `[x]`  |
| 6.6 | Cross-school reports + security logs         | `[x]`  |
| 6.7 | Exam monitor (SA)                            | `[x]`  |
| 6.8 | Feature flag `SUPERADMIN_UI_USE_WEB`         | `[x]`  |
| 6.9 | School payment credentials (was coming-soon) | `[x]`  |


**Exit:** SuperAdmin daily ops on `:3013` without monolith UI.

---



## Phase 7 — Cutover & cleanup

**App-dev for web UI/BFF wiring is complete.** Remaining rows are Ops / post-soak only.


| #   | Task                                                        | Owner | Status |
| --- | ----------------------------------------------------------- | ----- | ------ |
| 7.1 | Kong/nginx: `/` `/student` `/admin` `/superadmin` → `:3013` | Ops   | `[ ]`  |
| 7.2 | Monolith feature flags ready (`*_UI_USE_WEB` + redirect)    | Dev   | `[x]`  |
| 7.3 | Remove duplicated Blade from monolith (after soak)          | Ops/Dev after soak | `[ ]`  |
| 7.4 | Smoke checklist signed off (below)                          | Ops   | `[ ]`  |
| 7.5 | Update `memory.md` — `:3013` live in prod                   | Ops   | `[ ]`  |


---



## Phase 8 — Hardening (can overlap late phases)


| #   | Task                                                               | Status |
| --- | ------------------------------------------------------------------ | ------ |
| 8.1 | CSP headers, secure cookies, HTTPS                                 | `[x]`  |
| 8.2 | No DB credentials in web `.env` for domain DB (session/cache only) | `[x]`  |
| 8.3 | Rate limits on login/OTP                                           | `[x]`  |
| 8.4 | Error pages 401/403/503 when BFF down                              | `[x]`  |
| 8.5 | Accessibility / mobile pass on live exam                           | `[x]`  |


---



## Inventory — monolith Blade to migrate


| Area                               | ~Blade count | Phase                                        |
| ---------------------------------- | ------------ | -------------------------------------------- |
| `admin/`                           | 63           | 5                                            |
| `superadmin/`                      | 48           | 6                                            |
| `student/`                         | 22           | 4                                            |
| `olympiad/`                        | 8            | 3                                            |
| `emails/`                          | 8            | keep with identity/notification (not web UI) |
| `layouts/`                         | 3            | 1                                            |
| `document/` + partials + marketing | ~10+         | 2                                            |
| `vendor/`                          | ignore       | —                                            |


---



## BFF gaps to track (extend BFF before/during UI move)

When a Blade screen needs an API the BFF does not expose yet, **add BFF route first**, then UI.


| Portal     | Likely gaps                                                                      | Status |
| ---------- | -------------------------------------------------------------------------------- | ------ |
| Student    | notification mark-read/delete, sound prefs, marksheet PDF stream                 | `[x]`  |
| Admin      | full exam CRUD, slots, staff, settings, elearning, bulk import, logo, exports    | `[x]`  |
| Admin      | live monitor + monitor-blocks + stream/LiveKit                                   | `[x]`  |
| Admin      | violation snapshot/evidence, practice solution, attempt detail, manual marking   | `[x]`  |
| SuperAdmin | school mutate, contracts CRUD, settings write, admin requests, notifications     | `[x]`  |
| SuperAdmin | live monitor + monitor-blocks + payment credentials                              | `[x]`  |
| Public     | olympiad wizard via web `RegistrationClient` (registration-service)              | `[x]`  |


---



## Smoke checklist (Ops runtime sign-off — not open app-dev work)

Code paths exist; boxes stay unchecked until Ops/QA runs against a live stack.

### Student

- [ ] Login/OTP  
- [ ] Dashboard loads  
- [ ] Start/resume exam  
- [ ] Submit + view result  



### Admin

- [ ] Login  
- [ ] List/create student  
- [ ] Create/publish exam (or edit)  
- [ ] Live monitor opens  
- [ ] Report + violation list  



### SuperAdmin

- [ ] Login  
- [ ] Schools list  
- [ ] Settings save  
- [ ] Security logs  



### Public

- [x] Landing  
- [x] Olympiad register + payment success path  

---



## Explicit non-goals (this pass)

- React / Node SPA rewrite  
- Moving domain business logic into web (web stays BFF/UI)  
- Exposing `INTERNAL_SERVICE_KEY` to browser  
- Kong/edge gateway ownership (Ops)

---



## Suggested build order (do not skip)

1. Phase 0 scaffold
2. Phase 1 auth + BFF clients
3. Phase 4 student (smallest portal, BFFs already richest)
4. Phase 2 marketing (quick win)
5. Phase 3 olympiad
6. Phase 5 admin (largest — submodule order 5.1→5.10)
7. Phase 6 superadmin
8. Phase 7–8 cutover + harden

---



## Change log


| Date       | Note                                                                                               |
| ---------- | -------------------------------------------------------------------------------------------------- |
| 2026-08-01 | Plan created. Stack = Laravel Blade. React deferred. Accidental web≈BFF copy flagged in Phase 0.3. |
| 2026-08-01 | Phase 0 done; port fixed to **3013**. Phase 1 shell: login + session JWT + BFF dashboards. OTP/assets later. |
| 2026-08-01 | Phase 4 started: monolith student layout/views copied; dashboard/profile/instructions/elearning/exams list/results/history via student-bff. Live exam runtime + marksheet + full notification actions still pending. |
| 2026-08-01 | Docs process: progress snapshot + ticks kept current on every slice (`[x]`/`[~]`/`[ ]`). |
| 2026-08-03 | Phase 4: student-bff exam/proctoring/notif/marksheet proxies; web live exam Blade + AJAX via BFF; notif per-item actions; marksheet route. |
| 2026-08-04 | Phase 2 marketing done: full landing + SettingsClient portal links, documentation/*, e-leaning, request-demo mail form, public assets. |
| 2026-08-05 | Phase 3 olympiad: web UI + RegistrationClient; payment order/verify on registration-service; status/resume/check-status. |
| 2026-08-05 | Phase 6 SuperAdmin: `App\Http\Controllers\SuperAdmin\*` + BFF trait; routes match layout names; dashboard maps analytics.stats; monitor/notif stubs. |
| 2026-08-05 | Phase 5 Admin: admin-bff proxies (students/exams/QB/regs/staff/elearning/security); web `Admin\*` + `CallsAdminBff`; OTP auth routes; monitor-blocks `[~]`. |
| 2026-08-05 | Phase 5.5/6.7: monitor-blocks + live monitor via proctoring through admin/SA BFFs; stream/LiveKit proxies on admin-bff. Phase 4.8/5.10/6.8/7.2: monolith `*_UI_USE_WEB` + `VIDYASETU_WEB_URL` redirect middleware (default off). |
| 2026-08-06 | Phase 6 close-out: school payment credentials — registration `GET|PUT /superadmin/schools/{id}/payment-credentials` → SA-BFF → web (removed coming-soon stub). Admin marked done. |
| 2026-08-06 | Phase 8.2–8.4: web `.env.example` domain-DB ban clarified; `web-login`/`web-otp` throttles; errors/401|403|503; BFF/identity connection → 503 page. |
| 2026-08-06 | Phase 8.1+8.5: `SecurityHeaders` CSP + HSTS; trustProxies; secure session cookies; live exam a11y (dialogs, 44px targets, timer live region, `student_user`). |
| 2026-08-07 | Student gap-fix: force-password + middleware; profile OTP via identity; DomPDF marksheet; instructions/`max_violations` from student-service; layout notification dropdown. |
| 2026-08-08 | Phase-5 micros + Admin/SA gap close: notification/settings/reporting/QB/registration BFF cutover; exports/logo; violation media proxy; practice/attempt/manual marking. Doc ticks: Phase 1 + BFF gaps `[x]`; Phase 7 remaining = Ops only. |


