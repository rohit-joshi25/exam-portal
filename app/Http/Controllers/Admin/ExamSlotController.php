<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ExamServiceException;
use App\Exceptions\RegistrationServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Models\ExamSlot;
use App\Models\ExamSlotStudent;
use App\Models\User;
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
        $isOlympiad = $exam->isOlympiad();

        $slots = $this->fetchSlotsFromExamEngine($request, (int) $exam->id, $isOlympiad);
        if ($slots === null) {
            $slots = $this->fetchSlotsFromRegistration($request, (int) $exam->id, $isOlympiad);
        }
        if ($slots === null) {
            $slots = ExamSlot::withCount([
                'registrations as paid_count' => function ($query) {
                    $query->whereIn('payment_status', ['paid', 'admin_paid']);
                },
                'slotStudents as student_count',
            ])->where('exam_id', $exam->id)->orderBy('sort_order')->get()->map(function (ExamSlot $slot) use ($isOlympiad) {
                $slot->paid_count = $isOlympiad
                    ? (int) ($slot->paid_count ?? 0)
                    : (int) ($slot->student_count ?? 0);

                return $slot;
            });
        }

        if ($isOlympiad) {
            $paidRegistrationsQuery = ExamRegistration::query()
                ->where('exam_id', $exam->id)
                ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID]);
            $eligibleCount = (clone $paidRegistrationsQuery)->count();
            $unassignedCount = (clone $paidRegistrationsQuery)->whereNull('exam_slot_id')->count();
            $unassignedStudents = collect();
            $assignedStudents = collect();
        } else {
            $rosterQuery = $this->institutionRosterQuery($exam);
            $assignedUserIds = ExamSlotStudent::query()
                ->where('exam_id', $exam->id)
                ->pluck('user_id');
            $eligibleCount = (clone $rosterQuery)->count();
            $unassignedCount = (clone $rosterQuery)->whereNotIn('id', $assignedUserIds)->count();
            $unassignedStudents = (clone $rosterQuery)
                ->whereNotIn('id', $assignedUserIds)
                ->orderBy('name')
                ->limit(200)
                ->get(['id', 'name', 'email', 'admission_number']);
            $assignedStudents = ExamSlotStudent::query()
                ->with(['user:id,name,email,admission_number', 'slot:id,name'])
                ->where('exam_id', $exam->id)
                ->orderByDesc('assigned_at')
                ->limit(200)
                ->get();
        }

        return view('admin.exams.slots.index', compact(
            'exam',
            'slots',
            'isOlympiad',
            'eligibleCount',
            'unassignedCount',
            'unassignedStudents',
            'assignedStudents',
        ));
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

    public function autoAssign(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $validated = $request->validate([
            'number_of_slots' => ['required', 'integer', 'min:1', 'max:50'],
            'students_per_slot' => ['required', 'integer', 'min:1', 'max:500'],
            'name_prefix' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'redistribute' => ['nullable', 'boolean'],
        ]);

        if ($exam->isOlympiad()) {
            return $this->autoAssignOlympiad($request, $exam, $admin, $validated);
        }

        return $this->autoAssignInstitution($request, $exam, $admin, $validated);
    }

    public function updateAutoAssignSettings(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $validated = $request->validate([
            'slot_access_mode' => ['required', 'in:admin_only,soft,strict'],
            'slot_auto_assign_mode' => ['nullable', 'in:off,sequential,random'],
            'slot_auto_capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $payload = [
            'slot_access_mode' => $validated['slot_access_mode'],
        ];

        if ($exam->isOlympiad()) {
            $payload['slot_auto_assign_mode'] = $validated['slot_auto_assign_mode'] ?? 'off';
            $payload['slot_auto_capacity'] = $validated['slot_auto_capacity'] ?? null;
        }

        $exam->update($payload);

        if ($exam->isOlympiad() && $this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->adminUpdateSettings(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $exam->id,
                    [
                        'slot_auto_assign_mode' => $exam->slot_auto_assign_mode,
                        'slot_auto_capacity' => $exam->slot_auto_capacity,
                        'slot_access_mode' => $exam->slot_access_mode,
                    ],
                );
                $this->syncAdminRefreshedTokens($request, $result);
            } catch (RegistrationServiceException $e) {
                Log::warning('Slot settings sync failed', ['message' => $e->getMessage()]);
            }
        }

        return back()->with('success', 'Slot access settings saved.');
    }

    public function assignStudent(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_if($exam->isOlympiad(), 404);

        $validated = $request->validate([
            'user_id' => ['required', 'integer'],
            'exam_slot_id' => ['required', 'integer'],
        ]);

        $student = $this->institutionRosterQuery($exam)->whereKey((int) $validated['user_id'])->firstOrFail();
        $slot = ExamSlot::query()->where('exam_id', $exam->id)->findOrFail((int) $validated['exam_slot_id']);

        ExamSlotStudent::query()->updateOrCreate(
            [
                'exam_id' => $exam->id,
                'user_id' => $student->id,
            ],
            [
                'exam_slot_id' => $slot->id,
                'assigned_at' => now(),
                'assigned_by' => $admin->id,
            ],
        );

        return back()->with('success', 'Student assigned to slot.');
    }

    public function unassignStudent(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_if($exam->isOlympiad(), 404);

        $validated = $request->validate([
            'user_id' => ['required', 'integer'],
        ]);

        ExamSlotStudent::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', (int) $validated['user_id'])
            ->delete();

        return back()->with('success', 'Student removed from slot.');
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

        if ($slot->slotStudents()->exists()) {
            return back()->with('error', 'Cannot delete a slot that already has assigned students.');
        }

        $slot->delete();

        return back()->with('success', 'Slot deleted.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function autoAssignOlympiad(Request $request, Exam $exam, $admin, array $validated)
    {
        $numberOfSlots = (int) $validated['number_of_slots'];
        $studentsPerSlot = (int) $validated['students_per_slot'];
        $namePrefix = trim((string) ($validated['name_prefix'] ?? '')) ?: 'Slot';
        $redistribute = $request->boolean('redistribute');

        if ($redistribute) {
            ExamRegistration::query()
                ->where('exam_id', $exam->id)
                ->whereNotNull('exam_slot_id')
                ->update([
                    'exam_slot_id' => null,
                    'slot_assigned_at' => null,
                    'slot_assigned_by' => null,
                ]);

            ExamSlot::query()->where('exam_id', $exam->id)->delete();
        }

        $registrations = ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
            ->whereNull('exam_slot_id')
            ->orderBy('id')
            ->get();

        $capacity = $numberOfSlots * $studentsPerSlot;
        $toAssign = $registrations->take($capacity);
        $remainingUnassigned = max(0, $registrations->count() - $toAssign->count());
        $chunks = $toAssign->chunk($studentsPerSlot)->values();

        $slotPayloadBase = [
            'description' => $validated['description'] ?? null,
            'start_at' => $validated['start_at'] ?? null,
            'end_at' => $validated['end_at'] ?? null,
        ];

        $assignedCount = 0;
        for ($i = 0; $i < $numberOfSlots; $i++) {
            $label = $this->slotLabel($i + 1);
            $slotName = trim($namePrefix.' '.$label);
            $slotId = $this->createSlotReturningId($request, (int) $exam->id, [
                ...$slotPayloadBase,
                'name' => $slotName,
            ]);

            $chunk = $chunks->get($i);
            if (! $chunk || $chunk->isEmpty()) {
                continue;
            }

            $registrationIds = $chunk->pluck('id')->map(fn ($id) => (int) $id)->all();
            $this->assignRegistrationsToSlot($request, (int) $exam->id, (int) $admin->id, $slotId, $registrationIds);
            $assignedCount += count($registrationIds);
        }

        $message = "Created {$numberOfSlots} slot(s) and assigned {$assignedCount} student(s).";
        if ($remainingUnassigned > 0) {
            $message .= " {$remainingUnassigned} paid student(s) still unassigned (capacity full).";
        }

        return back()->with('success', $message);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function autoAssignInstitution(Request $request, Exam $exam, $admin, array $validated)
    {
        $numberOfSlots = (int) $validated['number_of_slots'];
        $studentsPerSlot = (int) $validated['students_per_slot'];
        $namePrefix = trim((string) ($validated['name_prefix'] ?? '')) ?: 'Slot';
        $redistribute = $request->boolean('redistribute');

        if ($redistribute) {
            ExamSlotStudent::query()->where('exam_id', $exam->id)->delete();
            ExamSlot::query()->where('exam_id', $exam->id)->delete();
        }

        $assignedUserIds = ExamSlotStudent::query()
            ->where('exam_id', $exam->id)
            ->pluck('user_id');

        $students = $this->institutionRosterQuery($exam)
            ->whereNotIn('id', $assignedUserIds)
            ->orderBy('id')
            ->get();

        $capacity = $numberOfSlots * $studentsPerSlot;
        $toAssign = $students->take($capacity);
        $remainingUnassigned = max(0, $students->count() - $toAssign->count());
        $chunks = $toAssign->chunk($studentsPerSlot)->values();

        $slotPayloadBase = [
            'description' => $validated['description'] ?? null,
            'start_at' => $validated['start_at'] ?? null,
            'end_at' => $validated['end_at'] ?? null,
        ];

        $assignedCount = 0;
        $now = now();
        for ($i = 0; $i < $numberOfSlots; $i++) {
            $label = $this->slotLabel($i + 1);
            $slotName = trim($namePrefix.' '.$label);
            $slotId = $this->createSlotReturningId($request, (int) $exam->id, [
                ...$slotPayloadBase,
                'name' => $slotName,
            ]);

            $chunk = $chunks->get($i);
            if (! $chunk || $chunk->isEmpty()) {
                continue;
            }

            foreach ($chunk as $student) {
                ExamSlotStudent::query()->updateOrCreate(
                    [
                        'exam_id' => $exam->id,
                        'user_id' => $student->id,
                    ],
                    [
                        'exam_slot_id' => $slotId,
                        'assigned_at' => $now,
                        'assigned_by' => $admin->id,
                    ],
                );
                $assignedCount++;
            }
        }

        $message = "Created {$numberOfSlots} slot(s) and assigned {$assignedCount} student(s).";
        if ($remainingUnassigned > 0) {
            $message .= " {$remainingUnassigned} student(s) still unassigned (capacity full).";
        }

        return back()->with('success', $message);
    }

    private function institutionRosterQuery(Exam $exam)
    {
        return User::query()
            ->where('school_id', $exam->school_id)
            ->where('grade', $exam->class);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function createSlotReturningId(Request $request, int $examId, array $validated): int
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

            if (in_array(($result['status'] ?? 500), [200, 201], true) && ($result['body']['success'] ?? false)) {
                $slotId = (int) ($result['body']['slot']['id'] ?? $result['body']['data']['id'] ?? 0);
                if ($slotId > 0) {
                    return $slotId;
                }
            }
        } catch (ExamServiceException $e) {
            Log::warning('Exam slot auto-create via exam-engine failed', ['message' => $e->getMessage()]);
        }

        if ($this->registrationApi->isEnabled()) {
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
                    $slotId = (int) ($result['body']['slot']['id'] ?? $result['body']['data']['id'] ?? 0);
                    if ($slotId > 0) {
                        return $slotId;
                    }
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Exam slot auto-create via registration failed', ['message' => $e->getMessage()]);
            }
        }

        $sortOrder = (int) ExamSlot::where('exam_id', $examId)->max('sort_order') + 1;
        $slot = ExamSlot::create(array_merge($validated, [
            'exam_id' => $examId,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ]));

        return (int) $slot->id;
    }

    /**
     * @param  list<int>  $registrationIds
     */
    private function assignRegistrationsToSlot(
        Request $request,
        int $examId,
        int $adminId,
        int $slotId,
        array $registrationIds,
    ): void {
        if ($registrationIds === []) {
            return;
        }

        if ($this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->adminBulkAssignSlot(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    $examId,
                    [
                        'registration_ids' => $registrationIds,
                        'exam_slot_id' => $slotId,
                    ],
                );
                $this->syncAdminRefreshedTokens($request, $result);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return;
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Bulk slot assign via registration failed; using local service', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        ExamRegistration::query()
            ->where('exam_id', $examId)
            ->whereIn('id', $registrationIds)
            ->update([
                'exam_slot_id' => $slotId,
                'slot_assigned_at' => now(),
                'slot_assigned_by' => $adminId,
            ]);
    }

    private function slotLabel(int $index): string
    {
        $label = '';
        while ($index > 0) {
            $index--;
            $label = chr(65 + ($index % 26)).$label;
            $index = intdiv($index, 26);
        }

        return $label;
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>|null
     */
    private function fetchSlotsFromExamEngine(Request $request, int $examId, bool $isOlympiad = true)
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

        return $this->hydrateSlotRows($result['body']['data'] ?? null, $isOlympiad);
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>|null
     */
    private function fetchSlotsFromRegistration(Request $request, int $examId, bool $isOlympiad = true)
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

        return $this->hydrateSlotRows($result['body']['data'] ?? null, $isOlympiad);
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
    private function hydrateSlotRows(mixed $rows, bool $isOlympiad = true)
    {
        if (! is_array($rows)) {
            return null;
        }

        return collect($rows)->map(function (array $row) use ($isOlympiad) {
            $slotId = (int) ($row['id'] ?? 0);
            if (array_key_exists('paid_count', $row) && $isOlympiad) {
                $paidCount = (int) $row['paid_count'];
            } elseif ($isOlympiad) {
                $paidCount = (int) ExamRegistration::query()
                    ->where('exam_slot_id', $slotId)
                    ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
                    ->count();
            } else {
                $paidCount = (int) ExamSlotStudent::query()
                    ->where('exam_slot_id', $slotId)
                    ->count();
            }

            return (object) [
                'id' => $slotId,
                'exam_id' => (int) ($row['exam_id'] ?? 0),
                'name' => (string) ($row['name'] ?? ''),
                'description' => $row['description'] ?? null,
                'start_at' => ! empty($row['start_at']) ? Carbon::parse($row['start_at']) : null,
                'end_at' => ! empty($row['end_at']) ? Carbon::parse($row['end_at']) : null,
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? true),
                'paid_count' => $paidCount,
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
