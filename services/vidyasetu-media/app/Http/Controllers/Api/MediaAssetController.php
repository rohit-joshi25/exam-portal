<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Services\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaAssetController extends Controller
{
    public function __construct(
        private readonly MediaStorageService $storage,
    ) {}

    public function presignUpload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_id' => ['nullable', 'integer', 'min:1'],
            'purpose' => ['required', 'string', 'max:80'],
            'filename' => ['required', 'string', 'max:255'],
            'mime_type' => ['required', 'string', 'max:120'],
            'size_bytes' => ['required', 'integer', 'min:1'],
            'kind' => ['nullable', 'string', 'max:50'],
            'owner_type' => ['nullable', 'string', 'max:120'],
            'owner_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $schoolId = isset($validated['school_id']) ? (int) $validated['school_id'] : null;
        $this->assertSchoolScope($request, $schoolId);

        $result = $this->storage->createPresignedUpload(
            $schoolId,
            (string) $validated['purpose'],
            (string) $validated['filename'],
            (string) $validated['mime_type'],
            (int) $validated['size_bytes'],
            $validated['kind'] ?? null,
            $validated['owner_type'] ?? null,
            isset($validated['owner_id']) ? (int) $validated['owner_id'] : null,
            $this->actorUserId($request),
        );

        $asset = $result['asset'];

        return response()->json([
            'success' => true,
            'asset_id' => $asset->uuid,
            'storage_key' => $asset->storage_key,
            'upload_url' => $result['upload_url'],
            'headers' => $result['headers'],
            'expires_at' => $result['expires_at'],
            'direct_upload_required' => $result['upload_url'] === null,
        ]);
    }

    public function confirmUpload(Request $request, string $assetUuid): JsonResponse
    {
        $asset = $this->resolveOwnedAsset($request, $assetUuid);
        $validated = $request->validate([
            'size_bytes' => ['nullable', 'integer', 'min:1'],
        ]);

        $asset = $this->storage->markStored($asset, $validated['size_bytes'] ?? null);

        return response()->json([
            'success' => true,
            'asset_id' => $asset->uuid,
            'status' => $asset->status,
            'storage_key' => $asset->storage_key,
        ]);
    }

    public function downloadUrl(Request $request, string $assetUuid): JsonResponse
    {
        $asset = $this->resolveOwnedAsset($request, $assetUuid);
        $result = $this->storage->createPresignedDownload($asset);

        return response()->json([
            'success' => true,
            'asset_id' => $asset->uuid,
            'download_url' => $result['download_url'],
            'expires_at' => $result['expires_at'],
            'delivery' => $result['delivery'] ?? null,
            'storage_key' => $result['storage_key'] ?? $asset->storage_key,
        ]);
    }

    /**
     * Service-to-service signed download URL (S3). Internal key only — no JWT.
     */
    public function internalDownloadUrl(string $assetUuid): JsonResponse
    {
        $asset = MediaAsset::query()->where('uuid', $assetUuid)->firstOrFail();
        $result = $this->storage->createPresignedDownload($asset);

        return response()->json([
            'success' => true,
            'asset_id' => $asset->uuid,
            'download_url' => $result['download_url'],
            'expires_at' => $result['expires_at'],
            'delivery' => $result['delivery'] ?? null,
            'storage_key' => $result['storage_key'] ?? $asset->storage_key,
            'storage_disk' => $asset->storage_disk,
        ]);
    }

    public function show(Request $request, string $assetUuid): JsonResponse
    {
        $asset = $this->resolveOwnedAsset($request, $assetUuid);

        return response()->json([
            'success' => true,
            'asset' => $this->serializeAsset($asset),
        ]);
    }

    public function storeFromDataUrl(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'data_url' => ['required', 'string'],
            'school_id' => ['nullable', 'integer', 'min:1'],
            'purpose' => ['required', 'string', 'max:80'],
            'kind' => ['nullable', 'string', 'max:50'],
            'owner_type' => ['nullable', 'string', 'max:120'],
            'owner_id' => ['nullable', 'integer', 'min:1'],
            'created_by_service' => ['nullable', 'string', 'max:80'],
        ]);

        $schoolId = isset($validated['school_id']) ? (int) $validated['school_id'] : null;
        $this->assertSchoolScope($request, $schoolId);

        $asset = $this->storage->storeDataUrl(
            $validated['data_url'],
            $schoolId,
            (string) $validated['purpose'],
            $validated['kind'] ?? null,
            $validated['owner_type'] ?? null,
            isset($validated['owner_id']) ? (int) $validated['owner_id'] : null,
            $validated['created_by_service'] ?? $request->header('X-OEMS-Caller-Service'),
        );

        if ($asset === null) {
            return response()->json(['success' => false, 'message' => 'Invalid or unsupported snapshot payload.'], 422);
        }

        return response()->json([
            'success' => true,
            'asset_id' => $asset->uuid,
            'storage_key' => $asset->storage_key,
            'asset' => $this->serializeAsset($asset),
        ], 201);
    }

    /**
     * Internal/service read of an asset by storage_key (violation snapshots, logos, …).
     */
    public function streamByKey(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'storage_key' => ['required', 'string', 'max:512'],
            'school_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $storageKey = (string) $validated['storage_key'];
        $asset = MediaAsset::query()->where('storage_key', $storageKey)->first();

        if ($asset !== null) {
            $this->assertSchoolScope($request, (int) $asset->school_id);
            $binary = $this->storage->readBinary($asset);
            if ($binary === null || $binary === '') {
                abort(404, 'Asset content not found.');
            }

            $mime = (string) ($asset->mime_type ?: 'application/octet-stream');

            return response($binary, 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        if (! empty($validated['school_id'])) {
            $this->assertSchoolScope($request, (int) $validated['school_id']);
        } elseif ($request->attributes->get('internal_service_authenticated') !== true) {
            abort(403, 'Forbidden.');
        }

        foreach (['private', 'public', 's3', 'local'] as $diskName) {
            try {
                $disk = \Illuminate\Support\Facades\Storage::disk($diskName);
            } catch (\Throwable) {
                continue;
            }
            if (! $disk->exists($storageKey)) {
                continue;
            }
            $binary = $disk->get($storageKey);
            if ($binary === null || $binary === '') {
                continue;
            }
            $extension = strtolower(pathinfo($storageKey, PATHINFO_EXTENSION));
            $mime = $extension === 'png' ? 'image/png' : ($extension === 'jpg' || $extension === 'jpeg' ? 'image/jpeg' : 'application/octet-stream');

            return response($binary, 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        abort(404, 'Asset not found.');
    }

    public function storeUpload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file'],
            'school_id' => ['nullable', 'integer', 'min:1'],
            'purpose' => ['required', 'string', 'max:80'],
            'kind' => ['nullable', 'string', 'max:50'],
            'owner_type' => ['nullable', 'string', 'max:120'],
            'owner_id' => ['nullable', 'integer', 'min:1'],
            'created_by_service' => ['nullable', 'string', 'max:80'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $schoolId = isset($validated['school_id']) ? (int) $validated['school_id'] : null;
        $this->assertSchoolScope($request, $schoolId);

        $result = $this->storage->storeUploadedFile(
            $request->file('file'),
            $schoolId,
            (string) $validated['purpose'],
            $validated['kind'] ?? null,
            $validated['owner_type'] ?? null,
            isset($validated['owner_id']) ? (int) $validated['owner_id'] : null,
            $validated['created_by_service'] ?? $request->header('X-OEMS-Caller-Service') ?? 'oems-main',
            $this->actorUserId($request),
            isset($validated['expires_at']) ? new \DateTimeImmutable($validated['expires_at']) : null,
        );

        $asset = $result['asset'];

        return response()->json([
            'success' => true,
            'asset_id' => $asset->uuid,
            'storage_key' => $asset->storage_key,
            'asset' => $this->serializeAsset($asset),
        ], 201);
    }

    private function resolveOwnedAsset(Request $request, string $assetUuid): MediaAsset
    {
        $asset = MediaAsset::query()->where('uuid', $assetUuid)->firstOrFail();
        $schoolId = $asset->school_id !== null ? (int) $asset->school_id : null;
        $this->assertSchoolScope($request, $schoolId);

        return $asset;
    }

    /**
     * Platform assets (null / <=0 school_id) are superadmin or internal-service only.
     * School-scoped assets require matching JWT school_id (or superadmin / internal).
     */
    private function assertSchoolScope(Request $request, ?int $schoolId): void
    {
        $actor = (string) $request->attributes->get('auth_actor', '');

        if ($actor === 'superadmin') {
            return;
        }

        if ($request->attributes->get('internal_service_authenticated') === true) {
            return;
        }

        if ($schoolId === null || $schoolId <= 0) {
            abort(403, 'Forbidden.');
        }

        $authUser = $request->attributes->get('auth_user');
        if ($authUser !== null && isset($authUser->school_id) && (int) $authUser->school_id === $schoolId) {
            return;
        }

        abort(403, 'Forbidden.');
    }

    private function actorUserId(Request $request): ?int
    {
        $authUser = $request->attributes->get('auth_user');

        return $authUser?->id ? (int) $authUser->id : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeAsset(MediaAsset $asset): array
    {
        return [
            'id' => $asset->uuid,
            'school_id' => $asset->school_id,
            'purpose' => $asset->purpose,
            'kind' => $asset->kind,
            'owner_type' => $asset->owner_type,
            'owner_id' => $asset->owner_id,
            'storage_disk' => $asset->storage_disk,
            'storage_key' => $asset->storage_key,
            'mime_type' => $asset->mime_type,
            'size_bytes' => $asset->size_bytes,
            'status' => $asset->status,
            'expires_at' => $asset->expires_at?->toIso8601String(),
            'created_at' => $asset->created_at?->toIso8601String(),
        ];
    }
}
