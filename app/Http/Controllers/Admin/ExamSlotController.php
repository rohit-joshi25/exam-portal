<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ExamServiceException;
use App\Exceptions\RegistrationServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamSlot;
use App\Services\Exam\ExamServiceClient;
use App\Services\Registration\RegistrationServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ExamSlotController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
        private readonly RegistrationServiceClient $registrationClient,
    ) {}

    public function index(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $slots = $this->fetchSlotsFromMicro($request, (int) $exam->id);
        if ($slots === null) {
            return back()->with('error', 'Unable to load slots from microservices.');
        }

        return view('admin.exams.slots.index', compact('exam', 'slots'));
    }

    public function store(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
        ]);

        try {
            $result = $this->exams->adminCreateExamSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
                $validated,
            );
        } catch (ExamServiceException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        }
        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) === 422) {
            $this->throwValidationFromMicroResult($result);
        }
        if (($result['status'] ?? 500) !== 201 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'name' => $result['body']['message'] ?? 'Unable to create slot.',
            ]);
        }

        return back()->with('success', 'Slot created successfully.');
    }

    public function update(Request $request, $examId, ExamSlot $slot)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_unless((int) $slot->exam_id === (int) $exam->id, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
            'is_active' => 'nullable|boolean',
        ]);

        $payload = [
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ];

        try {
            $result = $this->exams->adminUpdateExamSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
                (int) $slot->id,
                $payload,
            );
        } catch (ExamServiceException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        }
        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) === 422) {
            $this->throwValidationFromMicroResult($result);
        }
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'name' => $result['body']['message'] ?? 'Unable to update slot.',
            ]);
        }

        return back()->with('success', 'Slot updated successfully.');
    }

    public function destroy(Request $request, $examId, ExamSlot $slot)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_unless((int) $slot->exam_id === (int) $exam->id, 404);

        try {
            $result = $this->exams->adminDeleteExamSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
                (int) $slot->id,
            );
        } catch (ExamServiceException $e) {
            return back()->with('error', $e->getMessage());
        }
        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) === 422) {
            return back()->with('error', $result['body']['message'] ?? 'Cannot delete slot.');
        }
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->with('error', $result['body']['message'] ?? 'Unable to delete slot.');
        }

        return back()->with('success', 'Slot deleted.');
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>|null
     */
    private function fetchSlotsFromMicro(Request $request, int $examId)
    {
        try {
            $result = $this->exams->adminListExamSlots(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $examId,
            );
        } catch (ExamServiceException $e) {
            if ($this->registrationClient->isEnabled()) {
                try {
                    $slotResult = $this->registrationClient->listSlots(
                        $request->session()->get('admin_auth_token'),
                        $request->session()->get('admin_refresh_token'),
                        $examId,
                    );
                    $this->syncAdminRefreshedTokens($request, $slotResult);
                    if (($slotResult['status'] ?? 500) === 200 && ($slotResult['body']['success'] ?? false)) {
                        $rows = $slotResult['body']['data'] ?? [];
                        return collect($rows)->map(function (array $row) {
                            return (object) [
                                'id' => (int) ($row['id'] ?? 0),
                                'exam_id' => (int) ($row['exam_id'] ?? 0),
                                'name' => (string) ($row['name'] ?? ''),
                                'description' => $row['description'] ?? null,
                                'start_at' => ! empty($row['start_at']) ? Carbon::parse($row['start_at']) : null,
                                'end_at' => ! empty($row['end_at']) ? Carbon::parse($row['end_at']) : null,
                                'sort_order' => (int) ($row['sort_order'] ?? 0),
                                'is_active' => (bool) ($row['is_active'] ?? true),
                                'paid_count' => (int) ($row['paid_count'] ?? 0),
                            ];
                        });
                    }
                } catch (RegistrationServiceException) {
                    return null;
                }
            }

            return null;
        }

        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return null;
        }

        $rows = $result['body']['data'] ?? [];
        if (! is_array($rows)) {
            return null;
        }

        return collect($rows)->map(function (array $row) {
            return (object) [
                'id' => (int) ($row['id'] ?? 0),
                'exam_id' => (int) ($row['exam_id'] ?? 0),
                'name' => (string) ($row['name'] ?? ''),
                'description' => $row['description'] ?? null,
                'start_at' => ! empty($row['start_at']) ? Carbon::parse($row['start_at']) : null,
                'end_at' => ! empty($row['end_at']) ? Carbon::parse($row['end_at']) : null,
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? true),
                'paid_count' => (int) ($row['paid_count'] ?? 0),
            ];
        });
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function throwValidationFromMicroResult(array $result): void
    {
        $errors = $result['body']['errors'] ?? [];
        if (is_array($errors) && $errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        throw ValidationException::withMessages([
            'name' => $result['body']['message'] ?? 'Unable to save slot.',
        ]);
    }
}
