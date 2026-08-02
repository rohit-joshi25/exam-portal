<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Elearning;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminElearningController extends Controller
{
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
            'video_file' => 'nullable|file|mimes:mp4,mov,avi|max:20480',
            'pdf_file' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $schoolId = (int) $admin->school_id;
        $videoPath = null;
        $pdfPath = null;

        if ($request->hasFile('video_file')) {
            $videoPath = $request->file('video_file')->store("schools/{$schoolId}/elearning/videos", 'public');
        }
        if ($request->hasFile('pdf_file')) {
            $pdfPath = $request->file('pdf_file')->store("schools/{$schoolId}/elearning/pdfs", 'public');
        }

        $row = Elearning::query()->create([
            'school_id' => $schoolId,
            'class_id' => $validated['class_id'],
            'topic' => $validated['topic'],
            'sub_topic' => $validated['sub_topic'] ?? null,
            'content' => $validated['content'] ?? null,
            'video_link' => $validated['video_link'] ?? null,
            'video_file' => $videoPath,
            'pdf_file' => $pdfPath,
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
            'video_file' => 'nullable|file|mimes:mp4,mov,avi|max:20480',
            'pdf_file' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $schoolId = (int) $admin->school_id;
        $data = collect($validated)->except(['video_file', 'pdf_file'])->all();

        if ($request->hasFile('video_file')) {
            if ($row->video_file) {
                Storage::disk('public')->delete($row->video_file);
            }
            $data['video_file'] = $request->file('video_file')->store("schools/{$schoolId}/elearning/videos", 'public');
        }
        if ($request->hasFile('pdf_file')) {
            if ($row->pdf_file) {
                Storage::disk('public')->delete($row->pdf_file);
            }
            $data['pdf_file'] = $request->file('pdf_file')->store("schools/{$schoolId}/elearning/pdfs", 'public');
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

        if ($row->video_file) {
            Storage::disk('public')->delete($row->video_file);
        }
        if ($row->pdf_file) {
            Storage::disk('public')->delete($row->pdf_file);
        }

        $row->delete();

        return response()->json([
            'success' => true,
            'message' => 'Content deleted.',
        ]);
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
