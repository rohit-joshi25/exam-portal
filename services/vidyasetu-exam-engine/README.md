# Vidyasetu Exam Engine (`vidyasetu-exam-engine`)

API-only Laravel microservice for OEMS **exam catalog + runtime** (PDF: exam-engine-service).

| Item            | Value                                              |
| --------------- | -------------------------------------------------- |
| Repo path       | `services/vidyasetu-exam-engine/`                  |
| Consul name     | `exam-service` (`SERVICE_NAME`)                    |
| Default port    | `3003`                                             |
| API prefix      | `/api/v1`                                          |
| Monolith client | `app/Services/Exam/ExamServiceClient.php`          |

---

## Quick start

```bash
cd services/vidyasetu-exam-engine
cp .env.example .env
php artisan key:generate
composer install
mkdir -p storage/keys
cp ../vidyasetu-identity/storage/keys/jwt-public.pem storage/keys/
php artisan serve --host=127.0.0.1 --port=3003
```

Monolith `.env`:

```env
EXAM_SERVICE_NAME=exam-service
EXAM_SERVICE_FALLBACK_URL=http://127.0.0.1:3003
EXAM_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

JWT verification uses the **identity-service public key** (`JWT_PUBLIC_KEY`, RS256).

---

## Endpoints

| Method | Path | Actor |
| ------ | ---- | ----- |
| GET | `/health` | None |
| GET | `/api/v1/exams` | Admin JWT |
| POST | `/api/v1/exams` | Admin JWT |
| GET | `/api/v1/exams/{exam}` | Admin JWT |
| PUT | `/api/v1/exams/{exam}` | Admin JWT |
| PUT | `/api/v1/exams/{exam}/questions` | Admin JWT |
| PUT | `/api/v1/exams/{exam}/schedule` | Admin JWT |
| POST | `/api/v1/exams/{exam}/publish` | Admin JWT |
| POST | `/api/v1/exams/{exam}/close` | Admin JWT |
| POST | `/api/v1/attempts/{attemptId}/terminate` | Admin JWT |
| POST | `/api/v1/attempts/{attemptId}/force-submit` | Admin JWT |
| POST | `/api/v1/attempts/{attemptId}/extend` | Admin JWT |
| POST | `/api/v1/students/{userId}/exams/{examId}/reset` | Admin JWT |
| GET | `/api/v1/results/pending` | Admin JWT |
| POST | `/api/v1/attempts/{attemptId}/approve` | Admin JWT |
| POST | `/api/v1/attempts/{attemptId}/reject` | Admin JWT |
| POST | `/api/v1/superadmin/attempts/{attemptId}/terminate` | SuperAdmin JWT |
| POST | `/api/v1/superadmin/attempts/{attemptId}/force-submit` | SuperAdmin JWT |
| POST | `/api/v1/superadmin/attempts/{attemptId}/extend` | SuperAdmin JWT |
| POST | `/api/v1/superadmin/students/{userId}/exams/{examId}/reset` | SuperAdmin JWT |
| GET | `/api/v1/student/exams` | Student JWT |
| GET | `/api/v1/student/exams/mock` | Student JWT |
| POST | `/api/v1/student/exams/{exam}/start` | Student JWT |
| POST | `/api/v1/student/exams/{exam}/heartbeat` | Student JWT |
| POST | `/api/v1/student/exams/{exam}/submit` | Student JWT |

All `/api/v1/*` routes require `X-OEMS-Internal-Key`.

### Attempt ops notes

| Action | Behavior |
| ------ | -------- |
| **terminate** | Marks attempt `terminated` (no auto-eval). Monitor “force terminate”. |
| **force-submit** | Auto-evaluates with optional `answers`, sets score + `approval_status`. |
| **extend** | Adds `minutes` (default 5) to `extra_time_seconds`. |
| **reset** | Deletes attempts + answers + violations + streams for student/exam. |
| **approve / reject** | Sets `approval_status`, `approved_by`, `approved_at`. |

Mock / `result_release_mode=immediate` submissions auto-approve.

---

## Phase roadmap

| Phase | Scope | Status |
| ----- | ----- | ------ |
| **A** | Read-only exam lists (admin + student) | Done |
| **B** | Admin draft create, schedule, publish, close | Done |
| **C** | Update, attach questions, start / heartbeat / submit / auto-evaluate | Done |
| **C2** | Terminate, force-submit, extend, reset, result approval, mock server-submit | Done |
| **D** | Proctoring / violations / WebRTC | → `vidyasetu-proctoring` (started) |

---

## Shared database

Pilot uses the same MySQL database as the monolith (`exams`, `exam_schedules`, `exam_attempts`, `user_exam_answers`, `questions`, `exam_registrations`).

Question **CRUD** stays in monolith / future question-bank; exam-engine reads questions for payload + evaluation.

## Monolith wiring (fail-hard)

| Flow | Micro? |
|------|--------|
| Admin / SuperAdmin exam list | Yes (no local DB fallback) |
| Admin exam create | Yes (no local create fallback) |
| Pending results + approve/reject | Yes |
| Attempt terminate / extend / force-submit | Yes (503 if micro down) |
| SuperAdmin force-close | Yes |
| Proctoring / live monitor | → `vidyasetu-proctoring` |
