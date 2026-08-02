# Vidyasetu Student Service

Student portal APIs + admin/superadmin student roster + e-learning (PDF §7).

- **Port:** `3012`
- **Service name:** `student-service`
- **Auth:** RS256 JWT (`student` / `admin` / `superadmin`) + `X-OEMS-Internal-Key`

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
- `GET|PUT|DELETE /admin/students/{id}`
- `POST /admin/students/{id}/profile`, bulk-profiles, batch-grade
- `GET|POST /admin/elearning`, `GET|PUT|DELETE /admin/elearning/{id}`

**Superadmin JWT**
- `GET /superadmin/students`, `GET /superadmin/students/{id}`
- `POST /superadmin/students/{id}/toggle-status`
- `POST /superadmin/students/{id}/transfer`
- `POST /superadmin/students/bulk-action` — block|unblock|transfer
- `DELETE /superadmin/students/{id}` — soft delete

Auth / password create+reset stay on identity. Live exam / proctoring stay on exam-engine / proctoring.
In-app notifications temporarily also live here; PDF long-term owner is notification-service (port TBD).

## PDF coverage

| PDF feature | Status |
|-------------|--------|
| Student create/edit/delete (admin) | Done (create via identity + profile apply; edit/delete here) |
| Bulk import / batch assignment | Done (bulk-profiles, batch-grade) |
| Student profile | Done |
| Transfer | Done (SA) |
| E-learning list + admin CRUD | Done |
| Superadmin cross-school view | Done |
| Login credentials | Identity (by design) |
