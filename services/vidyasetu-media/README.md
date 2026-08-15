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
MEDIA_SERVICE_FALLBACK_URL=http://3.110.54.199:3007
MEDIA_SERVICE_PREFER_FALLBACK=true
MEDIA_SERVICE_ENABLED=true
MEDIA_SERVICE_TIMEOUT=15
AUTH_INTERNAL_SERVICE_KEY=<same as micro INTERNAL_SERVICE_KEY>
```

Micro `.env` (S3 pilot — same bucket as monolith public disk when possible):

```env
FILESYSTEM_DISK=s3
MEDIA_PUBLIC_DISK=s3
MEDIA_PRIVATE_DISK=s3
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
| POST | `/api/v1/internal/assets/upload` | Internal key (multipart) |
| POST | `/api/v1/assets/presign-upload` | JWT (admin/student/superadmin) |
| POST | `/api/v1/assets/{uuid}/confirm-upload` | JWT |
| GET | `/api/v1/assets/{uuid}/download-url` | JWT |
| GET | `/api/v1/internal/assets/{uuid}/download-url` | Internal key — signed S3 URL |
| GET | `/api/v1/internal/assets/by-key?storage_key=` | Internal key (+ optional school_id) — stream bytes |
| GET | `/api/v1/assets/{uuid}` | JWT |

All `/api/v1/*` routes require `X-OEMS-Internal-Key`.

### Service-to-service upload

`POST /api/v1/internal/assets/upload` (multipart):

- `file` (required)
- `school_id` (optional for platform assets)
- `purpose` — e.g. `student_photo`, `school_logo`, `elearning_pdf`, `bulk_import`, `violation_snapshot`
- `kind`, `owner_type`, `owner_id`, `created_by_service`, `expires_at` optional

Returns `storage_key` + `asset_id` (uuid).

### Proctoring snapshots

`POST /api/v1/internal/assets/from-data-url` with base64 data URL → `storage_key`.

### Retention

```bash
php artisan media:prune-expired --limit=500
php artisan s3:test
```

Hourly schedule registered in `routes/console.php`.

### Security defaults

- Presign TTL: 15 minutes (upload + download)
- MIME allowlist: images, PDF, CSV/XLS(X), mp4/webm, common audio — **no** `application/octet-stream`
- Max size per purpose (e.g. violation snapshot 1.5MB, student photo 5MB, e-learning PDF 20MB, video 100MB) with absolute ceiling `MEDIA_MAX_UPLOAD_BYTES`
- Platform assets (`school_id` null): superadmin or internal service only
- Optional CloudFront signed GET (`CLOUDFRONT_*`); optional virus-scan notify URL (`MEDIA_VIRUS_SCAN_HOOK_URL`) — prefer S3→Lambda for scanning
- Separate IAM role per service remains an ops concern

---

## Shared database

Pilot uses shared MySQL: `media_assets` table + reads `schools` for path slugs.

Path layout mirrors monolith helpers (`admin/{school-slug}/…`, `superadmin/…`) so existing `public_storage_url()` keeps working when disks share the same S3/public root.

---

## Monolith wiring

| Flow | Micro? |
| ---- | ------ |
| `store_admin_upload` (photo, logo, e-learning, staff, sounds) | Yes — **fail-hard when media enabled** (local disk only if disabled) |
| `store_superadmin_upload` (app logo/favicon, SA sounds) | Yes — fail-hard when enabled |
| Bulk import archive file | Yes — fail-hard when enabled |
| Violation snapshot store | Yes (proctoring → media internal API) |
| Presign browser upload | APIs ready; SPA/web can use later |
| Violation snapshot read in reports | Monolith reads `storage_key` via shared disk / download-url |
| CloudFront signed GET (optional env) | Yes when `CLOUDFRONT_ENABLED=true` |
| Virus-scan hook URL (optional) | Yes notify; Lambda scan = ops |
| IAM roles | Ops |
