# Vidyasetu Proctoring (`vidyasetu-proctoring`)

API-only Laravel microservice for OEMS **live proctoring**: violations, snapshot storage, and WebRTC signaling.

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
PROCTORING_SERVICE_FALLBACK_URL=http://127.0.0.1:3004
PROCTORING_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Pilot: point violation snapshots at monolith private storage:

```env
SHARED_STORAGE_ROOT=../../../storage/app/private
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
| GET | `/api/v1/attempts/{attemptId}/livekit-token` | Admin JWT |
| POST | `/api/v1/attempts/{attemptId}/streams/request` | Admin JWT |
| POST | `/api/v1/streams/{streamId}/signal` | Admin JWT |
| GET | `/api/v1/streams/{streamId}/poll` | Admin JWT |
| POST | `/api/v1/superadmin/attempts/{attemptId}/streams/request` | SuperAdmin JWT |
| POST | `/api/v1/superadmin/streams/{streamId}/signal` | SuperAdmin JWT |
| GET | `/api/v1/superadmin/streams/{streamId}/poll` | SuperAdmin JWT |
| GET | `/api/v1/superadmin/attempts/{attemptId}/livekit-token` | SuperAdmin JWT |

All `/api/v1/*` routes require `X-OEMS-Internal-Key`.

### Violation flow

1. Student live exam posts violation + optional face/screen snapshots.
2. Service stores row in `exam_violations`, snapshots under shared storage.
3. When count exceeds school/platform limit → attempt `terminated`.
4. Monolith dispatches notification job after successful API call.

### WebRTC signaling & LiveKit

HTTP long-poll signaling via `exam_streams` (legacy fallback). When LiveKit is enabled, this service **signs JWT tokens**; browsers connect directly to the LiveKit SFU (room: `attempt-{id}`). Monolith only proxies token requests.

Proctoring `.env`:

```env
LIVEKIT_ENABLED=true
LIVEKIT_URL=ws://your-server:7880
LIVEKIT_API_KEY=...
LIVEKIT_API_SECRET=...
LIVEKIT_TOKEN_TTL=21600
```

---

## Shared database

Pilot uses the same MySQL as monolith: `exam_violations`, `exam_streams`, `exam_attempts`, `settings`, `schools`.

Reports and violation UI remain in monolith (read shared DB).

---

## Monolith wiring

| Flow | Micro? |
| ---- | ------ |
| Student `logViolation` | Yes (local fallback if service down) |
| Student signal / poll | Yes |
| Admin/SuperAdmin monitor stream ops | Yes |
| LiveKit token + config | Yes (monolith proxies) |
| Violation snapshots | Yes (via media-service when enabled) |
| Violation reports / evidence ZIP | No (monolith reads DB) |
| Proctoring settings UI | No (monolith writes `settings`) |
