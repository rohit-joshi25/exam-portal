<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Elearning;
use App\Models\User;
use App\Services\MediaClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AdminElearningController extends Controller
{
    public function __construct(
        private readonly MediaClient $media,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $admin = $this->adminOrFail($request);

        $classes = Elearning::query()
            ->where('school_id', $admin->school_id)
            ->whereNotNull('class_id')
            ->where('class_id', '!=', '')
            ->distinct()
            ->orderBy('class_id')
            ->pluck('class_id')
            ->values();

        $query = Elearning::query()->where('school_id', $admin->school_id);
        if ($request->filled('class')) {
            $query->where('class_id', $request->string('class')->toString());
        }

        $perPage = min(100, max(1, (int) $request->integer('per_page', 10)));
        $contents = $query->latest()->paginate($perPage);

        $grades = User::query()
            ->where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->whereNotNull('grade')
            ->where('grade', '!=', '')
            ->distinct()
            ->orderBy('grade')
            ->pluck('grade')
            ->values();

        return response()->json([
            'success' => true,
            'classes' => $classes,
            'grades' => $grades,
            'contents' => $contents->items(),
            'meta' => [
                'current_page' => $contents->currentPage(),
                'last_page' => $contents->lastPage(),
                'per_page' => $contents->perPage(),
                'total' => $contents->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $admin = $this->adminOrFail($request);

        $validated = $request->validate([
            'class_id' => 'required|string|max:50',
            'topic' => 'required|string|max:255',
            'sub_topic' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'video_link' => 'nullable|string|max:1000',
            'video_file' => 'nullable|file|mimes:mp4,mov,avi|max:102400',
            'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        $schoolId = (int) $admin->school_id;

        try {
            $videoRef = $this->storeMedia($request, 'video_file', 'elearning_video', $schoolId);
            $pdfRef = $this->storeMedia($request, 'pdf_file', 'elearning_pdf', $schoolId);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 502);
        }

        $row = Elearning::query()->create([
            'school_id' => $schoolId,
            'class_id' => $validated['class_id'],
            'topic' => $validated['topic'],
            'sub_topic' => $validated['sub_topic'] ?? null,
            'content' => $validated['content'] ?? null,
            'video_link' => $validated['video_link'] ?? null,
            'video_file' => $videoRef,
            'pdf_file' => $pdfRef,
        ]);

        return response()->json([
            'success' => true,
            'content' => $row,
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $row = $this->schoolContentOrFail($request, $id);

        return response()->json([
            'success' => true,
            'content' => $row,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $admin = $this->adminOrFail($request);
        $row = $this->schoolContentOrFail($request, $id);

        $validated = $request->validate([
            'class_id' => 'sometimes|required|string|max:50',
            'topic' => 'sometimes|required|string|max:255',
            'sub_topic' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'video_link' => 'nullable|string|max:1000',
            'video_file' => 'nullable|file|mimes:mp4,mov,avi|max:102400',
            'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        $schoolId = (int) $admin->school_id;
        $data = collect($validated)->except(['video_file', 'pdf_file'])->all();

        try {
            if ($request->hasFile('video_file')) {
                $this->deleteLocalIfNeeded($row->video_file);
                $data['video_file'] = $this->storeMedia($request, 'video_file', 'elearning_video', $schoolId);
            }
            if ($request->hasFile('pdf_file')) {
                $this->deleteLocalIfNeeded($row->pdf_file);
                $data['pdf_file'] = $this->storeMedia($request, 'pdf_file', 'elearning_pdf', $schoolId);
            }
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 502);
        }

        $row->fill($data);
        $row->save();

        return response()->json([
            'success' => true,
            'content' => $row->fresh(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $row = $this->schoolContentOrFail($request, $id);

        $this->deleteLocalIfNeeded($row->video_file);
        $this->deleteLocalIfNeeded($row->pdf_file);
        $row->delete();

        return response()->json([
            'success' => true,
            'message' => 'Content deleted.',
        ]);
    }

    public function downloadUrl(Request $request, int $id): JsonResponse
    {
        $row = $this->schoolContentOrFail($request, $id);
        $kind = $request->string('kind', 'pdf')->toString();
        $ref = $kind === 'video' ? (string) $row->video_file : (string) $row->pdf_file;

        if ($ref === '') {
            return response()->json(['success' => false, 'message' => 'No file for this content.'], 404);
        }

        if (str_starts_with($ref, 'media:')) {
            $assetId = substr($ref, 6);
            $header = (string) $request->header('Authorization', '');
            $token = str_starts_with($header, 'Bearer ') ? trim(substr($header, 7)) : '';
            $url = $this->media->downloadUrl($assetId, $token);
            if ($url === null) {
                return response()->json(['success' => false, 'message' => 'Could not resolve media download URL.'], 502);
            }

            return response()->json([
                'success' => true,
                'kind' => $kind,
                'asset_id' => $assetId,
                ...$url,
            ]);
        }

        return response()->json([
            'success' => true,
            'kind' => $kind,
            'download_url' => Storage::disk('public')->url($ref),
            'expires_at' => null,
            'legacy_public_path' => true,
        ]);
    }

    private function storeMedia(Request $request, string $field, string $purpose, int $schoolId): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $file = $request->file($field);
        if ($this->media->isEnabled()) {
            $uploaded = $this->media->uploadFile($file, $purpose, $schoolId, $purpose);

            return $uploaded && $uploaded['asset_id'] !== ''
                ? 'media:'.$uploaded['asset_id']
                : null;
        }

        $dir = $purpose === 'elearning_pdf' ? 'pdfs' : 'videos';

        return $file->store("schools/{$schoolId}/elearning/{$dir}", 'public');
    }

    private function deleteLocalIfNeeded(?string $ref): void
    {
        if ($ref && ! str_starts_with($ref, 'media:') && Storage::disk('public')->exists($ref)) {
            Storage::disk('public')->delete($ref);
        }
    }

    private function adminOrFail(Request $request): Admin
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin || ! $admin->school_id) {
            abort(403, 'School context required.');
        }

        return $admin;
    }

    private function schoolContentOrFail(Request $request, int $id): Elearning
    {
        $admin = $this->adminOrFail($request);

        return Elearning::query()
            ->where('school_id', $admin->school_id)
            ->findOrFail($id);
    }
}
