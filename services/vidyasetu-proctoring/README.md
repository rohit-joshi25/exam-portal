# Vidyasetu Proctoring (`vidyasetu-proctoring`)

API-only Laravel microservice for OEMS **live proctoring**: violations, monitor blocks, snapshot storage, and WebRTC / LiveKit signaling.

| Item            | Value                                              |
| --------------- | -------------------------------------------------- |
| Repo path       | `services/vidyasetu-proctoring/`                   |
| Consul name     | `proctoring-service` (`SERVICE_NAME`)              |
| Default port    | `3004`                                             |
| API prefix      | `/api/v1`                                          |
| Monolith client | `app/Services/Proctoring/ProctoringServiceClient.php` |

---

## Quick start

```bash
cd services/vidyasetu-proctoring
cp .env.example .env
php artisan key:generate
composer install
mkdir -p storage/keys
cp ../vidyasetu-identity/storage/keys/jwt-public.pem storage/keys/
php artisan serve --host=127.0.0.1 --port=3004
```

Monolith `.env`:

```env
PROCTORING_SERVICE_NAME=proctoring-service
PROCTORING_SERVICE_FALLBACK_URL=http://3.110.54.199:3004
PROCTORING_SERVICE_PREFER_FALLBACK=true
PROCTORING_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Pilot: point violation snapshots at monolith private storage when media falls back:

```env
SHARED_STORAGE_ROOT=../../../storage/app/private
MEDIA_ALLOW_LOCAL_SNAPSHOT_FALLBACK=true
```

---

## Endpoints

| Method | Path | Actor |
| ------ | ---- | ----- |
| GET | `/health` | None |
| POST | `/api/v1/student/exams/{exam}/violations` | Student JWT |
| POST | `/api/v1/student/attempts/{attemptId}/streams/signal` | Student JWT |
| GET | `/api/v1/student/attempts/{attemptId}/signals/poll` | Student JWT |
| GET | `/api/v1/student/attempts/{attemptId}/livekit-token` | Student JWT |
| GET | `/api/v1/livekit/config` | Internal key |
| GET | `/api/v1/exams/{examId}/live-monitor` | Admin JWT |
| POST | `/api/v1/exams/{examId}/monitor-blocks` | Admin JWT (school_admin) |
| PUT | `/api/v1/exams/{examId}/monitor-blocks/{blockId}` | Admin JWT |
| DELETE | `/api/v1/exams/{examId}/monitor-blocks/{blockId}` | Admin JWT |
| POST | `/api/v1/exams/{examId}/monitor-blocks/auto-assign` | Admin JWT |
| POST | `/api/v1/exams/{examId}/attempts/{attemptId}/monitor-block` | Admin JWT |
| POST | `/api/v1/exams/{examId}/students/{studentId}/monitor-block` | Admin JWT |
| POST | `/api/v1/exams/{examId}/students/bulk-monitor-block` | Admin JWT |
| GET | `/api/v1/attempts/{attemptId}/livekit-token` | Admin JWT |
| POST | `/api/v1/attempts/{attemptId}/streams/request` | Admin JWT |
| POST | `/api/v1/streams/{streamId}/signal` | Admin JWT |
| GET | `/api/v1/streams/{streamId}/poll` | Admin JWT |
| GET | `/api/v1/superadmin/exams/{examId}/live-monitor` | SuperAdmin JWT |
| POST/PUT/DELETE | `/api/v1/superadmin/exams/{examId}/monitor-blocks…` | SuperAdmin JWT |
| GET | `/api/v1/superadmin/attempts/{attemptId}/livekit-token` | SuperAdmin JWT |
| POST | `/api/v1/superadmin/attempts/{attemptId}/streams/request` | SuperAdmin JWT |
| POST | `/api/v1/superadmin/streams/{streamId}/signal` | SuperAdmin JWT |
| GET | `/api/v1/superadmin/streams/{streamId}/poll` | SuperAdmin JWT |

All `/api/v1/*` routes require `X-OEMS-Internal-Key`.

### Violation flow

1. Student live exam posts violation + optional face/screen snapshots.
2. Service stores row in `exam_violations`; snapshots go to **media-service** first, then optional local shared storage.
3. When count exceeds school/platform limit → attempt `terminated`.
4. Monolith dispatches notification job after successful API call.

### Monitor blocks & live roster

CRUD + auto-assign + student moves live in this service. Monolith Blade UIs call via `ProctoringServiceClient` and fall back to local shared-DB writes if the service is down. Live monitor polling uses `GET …/live-monitor`.

### WebRTC signaling & LiveKit

HTTP long-poll signaling via `exam_streams` (legacy fallback). When LiveKit is enabled, this service **signs JWT tokens**; browsers connect directly to the LiveKit SFU (room: `attempt-{id}`). Monolith only proxies token requests.

---

## Shared database

Pilot uses the same MySQL as monolith: `exam_violations`, `exam_streams`, `exam_monitor_blocks`, `exam_monitor_block_student`, `exam_attempts`, `settings`, `schools`.

Reports and violation evidence ZIP remain in monolith (read shared DB). Blade monitor pages stay on monolith / future `vidyasetu-web`.

---

## Monolith wiring

| Flow | Micro? |
| ---- | ------ |
| Student `logViolation` | Yes (local fallback if service down) |
| Student signal / poll | Yes |
| Admin/SuperAdmin monitor stream ops | Yes |
| LiveKit token + config | Yes (monolith proxies) |
| Live monitor roster JSON | Yes (local fallback) |
| Monitor block CRUD / auto-assign / moves | Yes (local fallback) |
| Violation snapshots | Yes (media primary; local fallback optional) |
| Violation reports / evidence ZIP | No (monolith reads DB) |
| Proctoring settings UI | No (monolith / settings-service) |
| Kafka violation notifications | No (monolith job; future notification-service) |
| Redis pub/sub live dashboard | Not yet (HTTP poll) |
