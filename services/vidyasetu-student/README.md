# Vidyasetu Student Service

Student portal APIs (dashboard, notifications, e-learning, profile, results) + admin roster/profile APIs.

- **Port:** `3012`
- **Service name:** `student-service`
- **Auth:** RS256 JWT (`student` / `admin`) + `X-OEMS-Internal-Key`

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
STUDENT_SERVICE_PREFER_FALLBACK=false
STUDENT_SERVICE_ENABLED=true
STUDENT_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

## Main routes (`api/v1` + internal key)

**Student JWT**
- `GET /student/dashboard`
- `GET /student/profile`
- `GET /student/instructions`
- Notifications: list, unread-count, mark-all-read, read/unread, delete, sound-preference
- E-learning: `GET /student/elearning`, `GET /student/elearning/classes/{class}`
- Results: `GET /student/results`, `GET /student/results/{attempt}`, marksheet data
- `GET /student/exams/history`

**Admin JWT**
- `GET /admin/students` — roster + grades
- `GET /admin/students/next-admission-number`
- `GET /admin/students/{id}`
- `PUT /admin/students/{id}` — profile fields (name/email/status/grade/etc.)
- `POST /admin/students/{id}/profile` — post-create profile apply
- `POST /admin/students/bulk-profiles`
- `POST /admin/students/batch-grade`

Auth / password create+reset stay on identity. Live exam / proctoring stay on exam-engine / proctoring.

Monolith student portal + Admin student CRUD/bulk/batch-grade use student-service fail-hard behavior (no local fallback).
