# Vidyasetu Media (`vidyasetu-media`)

API-only Laravel microservice for OEMS **file storage**: S3/local uploads, presigned URLs, and asset metadata.

| Item            | Value                                              |
| --------------- | -------------------------------------------------- |
| Repo path       | `services/vidyasetu-media/`                        |
| Consul name     | `media-service` (`SERVICE_NAME`)                   |
| Default port    | `3007`                                             |
| API prefix      | `/api/v1`                                          |
| Monolith client | `app/Services/Media/MediaServiceClient.php`        |

---

## Quick start

```bash
cd services/vidyasetu-media
cp .env.example .env
php artisan key:generate
composer install
mkdir -p storage/keys
cp ../vidyasetu-identity/storage/keys/jwt-public.pem storage/keys/
php artisan migrate
php artisan serve --host=127.0.0.1 --port=3007
```

Monolith `.env`:

```env
MEDIA_SERVICE_NAME=media-service
MEDIA_SERVICE_FALLBACK_URL=http://127.0.0.1:3007
MEDIA_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Micro `.env` (S3 pilot — same bucket as monolith):

```env
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_BUCKET=...
```

---

## Endpoints

| Method | Path | Actor |
| ------ | ---- | ----- |
| GET | `/health` | None |
| POST | `/api/v1/internal/assets/from-data-url` | Internal key |
| POST | `/api/v1/assets/presign-upload` | JWT (admin/student/superadmin) |
| POST | `/api/v1/assets/{uuid}/confirm-upload` | JWT |
| GET | `/api/v1/assets/{uuid}/download-url` | JWT |
| GET | `/api/v1/assets/{uuid}` | JWT |

All `/api/v1/*` routes require `X-OEMS-Internal-Key`.

### Service-to-service (proctoring snapshots)

`POST /api/v1/internal/assets/from-data-url`

```json
{
  "data_url": "data:image/jpeg;base64,...",
  "school_id": 1,
  "purpose": "violation_snapshot",
  "kind": "face",
  "owner_type": "ExamAttempt",
  "owner_id": 123,
  "created_by_service": "proctoring-service"
}
```

Returns `storage_key` for DB reference (same path pattern as monolith private storage).

---

## Shared database

Pilot uses shared MySQL: `media_assets` table + reads `schools` for path slugs.

---

## Monolith wiring

| Flow | Micro? |
| ---- | ------ |
| Violation snapshot store | Yes (proctoring → media internal API) |
| Student photo / e-learning upload | Planned via presign APIs |
| Bulk import archive | Planned (monolith → media) |
| Violation snapshot read in reports | Monolith reads `storage_key` via media download or shared disk |
