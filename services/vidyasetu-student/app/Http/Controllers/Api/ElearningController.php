<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Elearning;
use App\Models\User;
use App\Services\MediaClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ElearningController extends Controller
{
    public function __construct(
        private readonly MediaClient $media,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $studentGrade = trim((string) ($student->grade ?? ''));
        $schoolId = (int) $student->school_id;

        $classes = [];
        if ($studentGrade !== '' && Elearning::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $studentGrade)
            ->exists()) {
            $classes[] = ['class_id' => $studentGrade];
        }

        return response()->json([
            'success' => true,
            'classes' => $classes,
        ]);
    }

    public function classLessons(Request $request, string $class): JsonResponse
    {
        $student = $this->student($request);
        $studentGrade = trim((string) ($student->grade ?? ''));
        $schoolId = (int) $student->school_id;

        if ($studentGrade !== trim($class)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to view this class content.',
            ], 403);
        }

        $lessons = Elearning::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $class)
            ->latest()
            ->get()
            ->map(function (Elearning $lesson) {
                return [
                    'id' => $lesson->id,
                    'school_id' => $lesson->school_id,
                    'class_id' => $lesson->class_id,
                    'topic' => $lesson->topic,
                    'sub_topic' => $lesson->sub_topic,
                    'content' => $lesson->content,
                    'video_link' => $lesson->video_link,
                    'pdf_file' => $lesson->pdf_file,
                    'video_file' => $lesson->video_file,
                    'has_pdf' => filled($lesson->pdf_file),
                    'has_video_file' => filled($lesson->video_file),
                    'pdf_via_media' => is_string($lesson->pdf_file) && str_starts_with($lesson->pdf_file, 'media:'),
                    'video_via_media' => is_string($lesson->video_file) && str_starts_with($lesson->video_file, 'media:'),
                ];
            });

        return response()->json([
            'success' => true,
            'class' => $class,
            'lessons' => $lessons,
        ]);
    }

    public function downloadUrl(Request $request, int $id): JsonResponse
    {
        $student = $this->student($request);
        $kind = $request->string('kind', 'pdf')->toString();

        $lesson = Elearning::query()
            ->where('school_id', (int) $student->school_id)
            ->where('class_id', trim((string) ($student->grade ?? '')))
            ->findOrFail($id);

        $ref = $kind === 'video' ? (string) $lesson->video_file : (string) $lesson->pdf_file;
        if ($ref === '') {
            return response()->json(['success' => false, 'message' => 'No file for this lesson.'], 404);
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

    private function student(Request $request): User
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
