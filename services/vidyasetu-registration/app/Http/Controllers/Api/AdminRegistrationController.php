<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Models\User;
use App\Services\ExamRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminRegistrationController extends Controller
{
    public function __construct(
        private readonly ExamRegistrationService $registrations,
    ) {}

    public function index(Request $request, int $examId): JsonResponse
    {
        $exam = $this->scopedExam($request, $examId);
        $query = ExamRegistration::query()->where('exam_id', $exam->id)->with('slot')->latest();

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('registration_no', 'like', "%{$search}%");
            });
        }
        if ($request->filled('slot_id')) {
            $query->where('exam_slot_id', (int) $request->input('slot_id'));
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));
        $rows = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'exam' => $exam,
            'data' => $rows->items(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
                'total' => $rows->total(),
            ],
        ]);
    }

    public function store(Request $request, int $examId): JsonResponse
    {
        $admin = $this->admin($request);
        $exam = $this->scopedExam($request, $examId);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'grade' => ['nullable', 'string', 'max:50'],
            'school_name' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'exam_slot_id' => ['nullable', 'integer'],
            'form_data' => ['nullable', 'array'],
        ]);

        try {
            $registration = $this->registrations->createManualRegistration(
                $exam,
                $validated,
                (int) $admin->id,
                $validated['exam_slot_id'] ?? null,
            );
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'registration' => $registration], 201);
    }

    public function fromStudents(Request $request, int $examId): JsonResponse
    {
        $admin = $this->admin($request);
        $exam = $this->scopedExam($request, $examId);
        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer'],
            'exam_slot_id' => ['nullable', 'integer'],
        ]);

        $created = [];
        $errors = [];
        foreach ($validated['user_ids'] as $userId) {
            $user = User::query()
                ->whereKey($userId)
                ->where('school_id', $exam->school_id)
                ->where('role', 'student')
                ->first();
            if (! $user) {
                $errors[] = ['user_id' => $userId, 'message' => 'Student not found.'];
                continue;
            }
            try {
                $created[] = $this->registrations->createManualRegistrationFromUser(
                    $exam,
                    $user,
                    (int) $admin->id,
                    $validated['exam_slot_id'] ?? null,
                );
            } catch (\RuntimeException $e) {
                $errors[] = ['user_id' => $userId, 'message' => $e->getMessage()];
            }
        }

        return response()->json([
            'success' => true,
            'created' => $created,
            'errors' => $errors,
        ]);
    }

    public function assignSlot(Request $request, int $examId, int $registrationId): JsonResponse
    {
        $admin = $this->admin($request);
        $exam = $this->scopedExam($request, $examId);
        $validated = $request->validate([
            'exam_slot_id' => ['required', 'integer'],
        ]);

        $registration = ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->whereKey($registrationId)
            ->firstOrFail();

        $registration = $this->registrations->assignSlot(
            $registration,
            (int) $validated['exam_slot_id'],
            (int) $admin->id,
        );

        return response()->json(['success' => true, 'registration' => $registration]);
    }

    public function bulkAssignSlot(Request $request, int $examId): JsonResponse
    {
        $admin = $this->admin($request);
        $exam = $this->scopedExam($request, $examId);
        $validated = $request->validate([
            'registration_ids' => ['required', 'array', 'min:1'],
            'registration_ids.*' => ['integer'],
            'exam_slot_id' => ['required', 'integer'],
        ]);

        $updated = [];
        foreach ($validated['registration_ids'] as $id) {
            $registration = ExamRegistration::query()
                ->where('exam_id', $exam->id)
                ->whereKey($id)
                ->first();
            if (! $registration) {
                continue;
            }
            $updated[] = $this->registrations->assignSlot(
                $registration,
                (int) $validated['exam_slot_id'],
                (int) $admin->id,
            );
        }

        return response()->json(['success' => true, 'updated' => $updated]);
    }

    public function refund(Request $request, int $examId, int $registrationId): JsonResponse
    {
        $admin = $this->admin($request);
        $exam = $this->scopedExam($request, $examId);
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $registration = ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->whereKey($registrationId)
            ->firstOrFail();

        try {
            $registration = $this->registrations->markRefunded(
                $registration,
                (int) $admin->id,
                $validated['note'] ?? null,
            );
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'registration' => $registration]);
    }

    public function updateSettings(Request $request, int $examId): JsonResponse
    {
        // Transitional strangler write: exam registration_* fields are owned by exam-engine-service.
        // Prefer exam-engine API when available; this path remains for BFF cutover only.
        \Illuminate\Support\Facades\Log::warning('registration.updateSettings writes exam row (transitional)', [
            'exam_id' => $examId,
        ]);

        $exam = $this->scopedExam($request, $examId);
        $validated = $request->validate([
            'registration_enabled' => ['sometimes', 'boolean'],
            'registration_fee' => ['sometimes', 'numeric', 'min:0'],
            'registration_opens_at' => ['nullable', 'date'],
            'registration_closes_at' => ['nullable', 'date', 'after_or_equal:registration_opens_at'],
            'slot_auto_assign_mode' => ['sometimes', 'in:off,sequential,random'],
            'slot_auto_capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'slot_access_mode' => ['sometimes', 'in:admin_only,soft,strict'],
        ]);

        $exam->forceFill($validated)->save();

        return response()->json(['success' => true, 'exam' => $exam->fresh()]);
    }

    private function scopedExam(Request $request, int $examId): Exam
    {
        $admin = $this->admin($request);

        return Exam::query()
            ->whereKey($examId)
            ->where('school_id', $admin->school_id)
            ->firstOrFail();
    }

    private function admin(Request $request): Admin
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof Admin, 403);

        return $user;
    }
}
