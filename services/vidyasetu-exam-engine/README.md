# Vidyasetu Exam Engine (`vidyasetu-exam-engine`)

API-only Laravel microservice for OEMS **exam catalog and runtime** (Phase A: read-only lists).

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
php artisan serve --host=127.0.0.1 --port=3003
```

Monolith `.env`:

```env
EXAM_SERVICE_NAME=exam-service
EXAM_SERVICE_FALLBACK_URL=http://127.0.0.1:3003
EXAM_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

JWT verification uses tokens from **identity-service** — exam-engine does not issue login tokens.

---

## Endpoints (Phase A + B)

| Method | Path | Actor |
| ------ | ---- | ----- |
| GET | `/health` | None |
| GET | `/api/v1/exams` | Admin JWT |
| POST | `/api/v1/exams` | Admin JWT |
| GET | `/api/v1/exams/{exam}` | Admin JWT |
| PUT | `/api/v1/exams/{exam}/schedule` | Admin JWT |
| POST | `/api/v1/exams/{exam}/publish` | Admin JWT |
| POST | `/api/v1/exams/{exam}/close` | Admin JWT |
| GET | `/api/v1/student/exams` | Student JWT |
| GET | `/api/v1/student/exams/mock` | Student JWT |

All `/api/v1/*` routes require `X-OEMS-Internal-Key`.

---

## Phase roadmap

| Phase | Scope |
| ----- | ----- |
| **A** | Read-only exam lists (admin + student) |
| **B (now)** | Admin draft create, schedule, publish, close |
| **C** | Mock exam start / submit / auto-evaluate |
| **D** | Live exams, violations, proctoring |

---

## Shared database

Pilot uses the same MySQL database as the monolith (`exams`, `exam_schedules`, `exam_attempts`, `exam_registrations`, `users`, `admins`).

Question bank (`questions` table) stays in monolith for now — exam-engine reads question IDs from `exams.selected_questions` JSON when runtime phases begin.
