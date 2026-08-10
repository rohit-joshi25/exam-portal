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
        private readonly RegistrationServiceClient $registrationApi,
    ) {}

    public function index(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $slots = $this->fetchSlotsFromExamEngine($request, (int) $exam->id);
        if ($slots === null) {
            $slots = $this->fetchSlotsFromRegistration($request, (int) $exam->id);
        }
        if ($slots === null) {
            $slots = ExamSlot::withCount([
                'registrations as paid_count' => function ($query) {
                    $query->whereIn('payment_status', ['paid', 'admin_paid']);
                },
            ])->where('exam_id', $exam->id)->orderBy('sort_order')->get();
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

        if ($this->tryCreateViaExamEngine($request, (int) $exam->id, $validated)) {
            return back()->with('success', 'Slot created successfully.');
        }

        if ($this->tryCreateViaRegistration($request, (int) $exam->id, $validated)) {
            return back()->with('success', 'Slot created successfully.');
        }

        $sortOrder = ExamSlot::where('exam_id', $exam->id)->max('sort_order') + 1;

        ExamSlot::create(array_merge($validated, [
            'exam_id' => $exam->id,
            'sort_order' => $sortOrder,
        ]));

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

        if ($this->tryUpdateViaExamEngine($request, (int) $exam->id, (int) $slot->id, $payload)) {
            return back()->with('success', 'Slot updated successfully.');
        }

        if ($this->tryUpdateViaRegistration($request, (int) $exam->id, (int) $slot->id, $payload)) {
            return back()->with('success', 'Slot updated successfully.');
        }

        $slot->update($payload);

        return back()->with('success', 'Slot updated successfully.');
    }

    public function destroy(Request $request, $examId, ExamSlot $slot)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_unless((int) $slot->exam_id === (int) $exam->id, 404);

        $deleteResult = $this->tryDeleteViaExamEngine($request, (int) $exam->id, (int) $slot->id);
        if ($deleteResult === 'ok') {
            return back()->with('success', 'Slot deleted.');
        }
        if ($deleteResult === 'blocked') {
            return back()->with('error', 'Cannot delete slot.');
        }

        $deleteResult = $this->tryDeleteViaRegistration($request, (int) $exam->id, (int) $slot->id);
        if ($deleteResult === 'ok') {
            return back()->with('success', 'Slot deleted.');
        }
        if ($deleteResult === 'blocked') {
            return back()->with('error', 'Cannot delete a slot that already has registrations.');
        }

        if ($slot->registrations()->exists()) {
            return back()->with('error', 'Cannot delete a slot that already has registrations.');
        }

        $slot->delete();

        return back()->with('success', 'Slot deleted.');
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>|null
     */
    private function fetchSlotsFromExamEngine(Request $request, int $examId)
    {
        try {
            $result = $this->exams->adminListExamSlots(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $examId,
            );
        } catch (ExamServiceException $e) {
            return null;
        }

        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return null;
        }

        return $this->hydrateSlotRows($result['body']['data'] ?? null);
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>|null
     */
    private function fetchSlotsFromRegistration(Request $request, int $examId)
    {
        if (! $this->registrationApi->isEnabled()) {
            return null;
        }

        try {
            $result = $this->registrationApi->adminListSlots(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $examId,
            );
        } catch (RegistrationServiceException $e) {
            Log::warning('Registration slot list unavailable', ['message' => $e->getMessage()]);

            return null;
        }

        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return null;
        }

        return $this->hydrateSlotRows($result['body']['data'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function tryCreateViaExamEngine(Request $request, int $examId, array $validated): bool
    {
        try {
            $result = $this->exams->adminCreateExamSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $examId,
                $validated,
            );
            $this->syncAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 422) {
                $this->throwValidationFromMicroResult($result);
            }

            if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                return true;
            }

            Log::warning('Exam slot create micro call failed, trying registration', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (ExamServiceException $e) {
            Log::warning('Exam slot create unavailable, trying registration', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function tryCreateViaRegistration(Request $request, int $examId, array $validated): bool
    {
        if (! $this->registrationApi->isEnabled()) {
            return false;
        }

        try {
            $result = $this->registrationApi->adminCreateSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $examId,
                $validated,
            );
            $this->syncAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 422) {
                $this->throwValidationFromMicroResult($result);
            }

            if (in_array(($result['status'] ?? 500), [200, 201], true) && ($result['body']['success'] ?? false)) {
                return true;
            }

            Log::warning('Registration slot create failed, falling back to DB', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (RegistrationServiceException $e) {
            Log::warning('Registration slot create unavailable, falling back to DB', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function tryUpdateViaExamEngine(Request $request, int $examId, int $slotId, array $payload): bool
    {
        try {
            $result = $this->exams->adminUpdateExamSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $examId,
                $slotId,
                $payload,
            );
            $this->syncAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 422) {
                $this->throwValidationFromMicroResult($result);
            }

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return true;
            }

            Log::warning('Exam slot update micro call failed, trying registration', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (ExamServiceException $e) {
            Log::warning('Exam slot update unavailable, trying registration', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function tryUpdateViaRegistration(Request $request, int $examId, int $slotId, array $payload): bool
    {
        if (! $this->registrationApi->isEnabled()) {
            return false;
        }

        try {
            $result = $this->registrationApi->adminUpdateSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $examId,
                $slotId,
                $payload,
            );
            $this->syncAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 422) {
                $this->throwValidationFromMicroResult($result);
            }

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return true;
            }

            Log::warning('Registration slot update failed, falling back to DB', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (RegistrationServiceException $e) {
            Log::warning('Registration slot update unavailable, falling back to DB', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * @return 'ok'|'blocked'|'miss'
     */
    private function tryDeleteViaExamEngine(Request $request, int $examId, int $slotId): string
    {
        try {
            $result = $this->exams->adminDeleteExamSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $examId,
                $slotId,
            );
            $this->syncAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 422) {
                return 'blocked';
            }

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return 'ok';
            }

            Log::warning('Exam slot delete micro call failed, trying registration', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (ExamServiceException $e) {
            Log::warning('Exam slot delete unavailable, trying registration', [
                'message' => $e->getMessage(),
            ]);
        }

        return 'miss';
    }

    /**
     * @return 'ok'|'blocked'|'miss'
     */
    private function tryDeleteViaRegistration(Request $request, int $examId, int $slotId): string
    {
        if (! $this->registrationApi->isEnabled()) {
            return 'miss';
        }

        try {
            $result = $this->registrationApi->adminDeleteSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $examId,
                $slotId,
            );
            $this->syncAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 422) {
                return 'blocked';
            }

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return 'ok';
            }

            Log::warning('Registration slot delete failed, falling back to DB', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (RegistrationServiceException $e) {
            Log::warning('Registration slot delete unavailable, falling back to DB', [
                'message' => $e->getMessage(),
            ]);
        }

        return 'miss';
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>|null
     */
    private function hydrateSlotRows(mixed $rows)
    {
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
