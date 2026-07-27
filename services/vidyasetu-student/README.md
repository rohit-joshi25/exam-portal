# Vidyasetu Student Service

Student portal APIs (dashboard, notifications, e-learning, profile, results).

- **Port:** `3012`
- **Service name:** `student-service`
- **Auth:** RS256 JWT (`student`) + `X-OEMS-Internal-Key`

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=3012
```

## Health

`GET /health`

## Monolith wiring

```env
STUDENT_SERVICE_NAME=student-service
STUDENT_SERVICE_FALLBACK_URL=http://3.110.54.199:3012
STUDENT_SERVICE_PREFER_FALLBACK=true
STUDENT_SERVICE_ENABLED=true
STUDENT_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

## Main routes (`api/v1` + internal key + student JWT)

- `GET /student/dashboard`
- `GET /student/profile`
- `GET /student/instructions`
- Notifications: list, unread-count, mark-all-read, read/unread, delete, sound-preference
- E-learning: `GET /student/elearning`, `GET /student/elearning/classes/{class}`
- Results: `GET /student/results`, `GET /student/results/{attempt}`, marksheet data
- `GET /student/exams/history`

Auth / live exam / proctoring stay on identity, exam-engine, and proctoring.

Monolith student dashboard/notifications/e-learning/results/profile/instructions use student-service fail-hard behavior (no local fallback).
