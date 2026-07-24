<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\RegistrationServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Models\ExamSlot;
use App\Models\User;
use App\Services\ExamRegistrationService;
use App\Services\Registration\RegistrationServiceClient;
use App\Exports\ExamRegistrationsExport;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class ExamRegistrationController extends Controller
{
    public function __construct(
        protected ExamRegistrationService $registrationService,
        protected RegistrationServiceClient $registrationClient,
    ) {}

    public function index(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->listRegistrations(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $exam->id,
                    array_filter([
                        'payment_status' => $request->query('payment_status'),
                        'slot_id' => $request->query('slot_id'),
                        'search' => $request->query('q'),
                        'page' => $request->query('page'),
                        'per_page' => 25,
                    ], fn ($v) => $v !== null && $v !== ''),
                );
                $this->syncAdminTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $body = $result['body'];
                    $meta = $body['meta'] ?? [];
                    $items = collect($body['data'] ?? [])->map(function (array $row) {
                        $slot = $row['slot'] ?? null;
                        unset($row['slot'], $row['user']);
                        $registration = (new ExamRegistration)->newFromBuilder($row);
                        if (is_array($slot)) {
                            $registration->setRelation('slot', (new ExamSlot)->newFromBuilder($slot));
                        }

                        return $registration;
                    });
                    $registrations = new LengthAwarePaginator(
                        $items,
                        (int) ($meta['total'] ?? $items->count()),
                        (int) ($meta['per_page'] ?? 25),
                        (int) ($meta['current_page'] ?? 1),
                        ['path' => $request->url(), 'query' => $request->query()],
                    );

                    $slotsResult = $this->registrationClient->listSlots(
                        $request->session()->get('admin_auth_token'),
                        $request->session()->get('admin_refresh_token'),
                        (int) $exam->id,
                    );
                    $this->syncAdminTokens($request, $slotsResult);
                    $slots = (($slotsResult['status'] ?? 500) === 200)
                        ? collect($slotsResult['body']['data'] ?? [])->map(fn (array $row) => (new ExamSlot)->newFromBuilder($row))
                        : ExamSlot::where('exam_id', $exam->id)->orderBy('sort_order')->get();

                    $registrationUrl = $exam->registration_token
                        ? route('olympiad.register', $exam->registration_token)
                        : null;

                    return view('admin.exams.registrations.index', compact('exam', 'registrations', 'slots', 'registrationUrl'));
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for admin index', ['message' => $e->getMessage()]);
            }
        }

        $query = ExamRegistration::with(['slot', 'user'])
            ->where('exam_id', $exam->id)
            ->latest();

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('slot_id')) {
            $query->where('exam_slot_id', $request->slot_id);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('registration_no', 'like', "%{$q}%");
            });
        }

        $registrations = $query->paginate(25)->withQueryString();
        $slots = ExamSlot::where('exam_id', $exam->id)->orderBy('sort_order')->get();
        $registrationUrl = $exam->registration_token
            ? route('olympiad.register', $exam->registration_token)
            : null;

        return view('admin.exams.registrations.index', compact('exam', 'registrations', 'slots', 'registrationUrl'));
    }

    public function create($examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->with('school')->findOrFail($examId);
        $slots = ExamSlot::where('exam_id', $exam->id)->orderBy('sort_order')->get();
        $classRoster = $this->buildClassRoster($exam, $admin->school_id);

        return view('admin.exams.registrations.create', compact('exam', 'slots', 'classRoster'));
    }

    public function store(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:20',
            'grade' => 'nullable|string|max:50',
            'school_name' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:120',
            'state' => 'nullable|string|max:120',
            'exam_slot_id' => 'nullable|exists:exam_slots,id',
        ]);

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->createRegistration(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $exam->id,
                    $validated,
                );
                $this->syncAdminTokens($request, $result);
                if (in_array(($result['status'] ?? 500), [200, 201], true) && ($result['body']['success'] ?? false)) {
                    return redirect()
                        ->route('admin.exams.registrations.index', $exam->id)
                        ->with('success', 'Registration created successfully.');
                }
                if (($result['status'] ?? 0) === 422) {
                    return back()->withInput()->withErrors([
                        'phone' => $result['body']['message'] ?? 'Unable to create registration.',
                    ]);
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for store', ['message' => $e->getMessage()]);
            }
        }

        try {
            $this->registrationService->createManualRegistration(
                $exam,
                $validated,
                $admin->id,
                $validated['exam_slot_id'] ?? null
            );
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.exams.registrations.index', $exam->id)
            ->with('success', 'Student registered successfully with payment marked as done.');
    }

    public function registerFromStudents(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->with('school')->findOrFail($examId);

        $validated = $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer|exists:users,id',
            'exam_slot_id' => 'nullable|exists:exam_slots,id',
        ]);

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->registerFromStudents(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $exam->id,
                    $validated,
                );
                $this->syncAdminTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $created = count($result['body']['created'] ?? []);
                    $errors = $result['body']['errors'] ?? [];
                    $message = "{$created} student".($created === 1 ? '' : 's').' registered.';
                    if ($errors) {
                        $message .= ' Some could not be registered.';
                    }

                    return redirect()
                        ->route('admin.exams.registrations.index', $exam->id)
                        ->with($errors && $created === 0 ? 'error' : ($errors ? 'warning' : 'success'), $message);
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for from-students', ['message' => $e->getMessage()]);
            }
        }

        $students = User::where('school_id', $admin->school_id)
            ->where('role', 'student')
            ->where('grade', $exam->class)
            ->whereIn('id', $validated['user_ids'])
            ->get()
            ->keyBy('id');

        $created = 0;
        $errors = [];

        foreach ($validated['user_ids'] as $userId) {
            $student = $students->get($userId);
            if (!$student) {
                $errors[] = "Student #{$userId} is not in class {$exam->class}.";
                continue;
            }

            try {
                $this->registrationService->createManualRegistrationFromUser(
                    $exam,
                    $student,
                    $admin->id,
                    $validated['exam_slot_id'] ?? null
                );
                $created++;
            } catch (\RuntimeException $e) {
                $errors[] = "{$student->name}: {$e->getMessage()}";
            }
        }

        $message = "{$created} student" . ($created === 1 ? '' : 's') . ' registered.';
        if ($errors) {
            $message .= ' Some could not be registered: ' . implode(' ', array_slice($errors, 0, 3));
            if (count($errors) > 3) {
                $message .= ' (+' . (count($errors) - 3) . ' more)';
            }
        }

        return redirect()
            ->route('admin.exams.registrations.index', $exam->id)
            ->with($errors && $created === 0 ? 'error' : ($errors ? 'warning' : 'success'), $message);
    }

    public function bulkCreate($examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        $slots = ExamSlot::where('exam_id', $exam->id)->orderBy('sort_order')->get();

        return view('admin.exams.registrations.bulk', compact('exam', 'slots'));
    }

    public function bulkStore(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $validated = $request->validate([
            'rows' => 'required|string',
            'exam_slot_id' => 'nullable|exists:exam_slots,id',
        ]);

        archive_bulk_content(
            (int) $admin->school_id,
            'olympiad-registrations',
            trim($validated['rows']),
            'exam-'.$exam->id.'-registrations-'.now()->format('Ymd-His').'.csv',
            (int) $admin->id,
        );

        $lines = preg_split('/\r\n|\r|\n/', trim($validated['rows']));
        $created = 0;
        $errors = [];

        foreach ($lines as $index => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = array_map('trim', str_getcsv($line));
            $data = [
                'name' => $parts[0] ?? '',
                'phone' => $parts[1] ?? '',
                'email' => $parts[2] ?? null,
                'grade' => $parts[3] ?? null,
                'school_name' => $parts[4] ?? null,
                'city' => $parts[5] ?? null,
                'state' => $parts[6] ?? null,
            ];

            if ($data['name'] === '' || $data['phone'] === '') {
                $errors[] = 'Line ' . ($index + 1) . ': name and phone are required.';
                continue;
            }

            if ($this->registrationClient->isEnabled()) {
                try {
                    $microResult = $this->registrationClient->createRegistration(
                        $request->session()->get('admin_auth_token'),
                        $request->session()->get('admin_refresh_token'),
                        (int) $exam->id,
                        array_merge($data, ['exam_slot_id' => $validated['exam_slot_id'] ?? null]),
                    );
                    $this->syncAdminTokens($request, $microResult);
                    if (in_array(($microResult['status'] ?? 500), [200, 201], true) && ($microResult['body']['success'] ?? false)) {
                        $created++;
                        continue;
                    }
                } catch (RegistrationServiceException $e) {
                    // fall through to local
                }
            }

            try {
                $this->registrationService->createManualRegistration(
                    $exam,
                    $data,
                    $admin->id,
                    $validated['exam_slot_id'] ?? null
                );
                $created++;
            } catch (\RuntimeException $e) {
                $errors[] = 'Line ' . ($index + 1) . ': ' . $e->getMessage();
            }
        }

        $message = "{$created} students registered.";
        if ($errors) {
            $message .= ' Some rows failed: ' . implode(' ', array_slice($errors, 0, 3));
        }

        return redirect()
            ->route('admin.exams.registrations.index', $exam->id)
            ->with($errors ? 'warning' : 'success', $message);
    }

    public function assignSlot(Request $request, $examId, ExamRegistration $registration)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_unless($registration->exam_id === $exam->id, 404);

        $validated = $request->validate([
            'exam_slot_id' => 'required|exists:exam_slots,id',
        ]);

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->assignSlot(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $exam->id,
                    (int) $registration->id,
                    ['exam_slot_id' => (int) $validated['exam_slot_id']],
                );
                $this->syncAdminTokens($request, $result);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', 'Slot assigned successfully.');
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for assign slot', ['message' => $e->getMessage()]);
            }
        }

        $slot = ExamSlot::where('exam_id', $exam->id)->findOrFail($validated['exam_slot_id']);
        $this->registrationService->assignSlot($registration, $slot->id, $admin->id);

        return back()->with('success', 'Slot assigned successfully.');
    }

    public function bulkAssignSlot(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $validated = $request->validate([
            'registration_ids' => 'required|array',
            'registration_ids.*' => 'integer|exists:exam_registrations,id',
            'exam_slot_id' => 'required|exists:exam_slots,id',
        ]);

        archive_bulk_payload((int) $admin->school_id, 'olympiad-bulk-slot-assign', [
            'exam_id' => $exam->id,
            'registration_ids' => $validated['registration_ids'],
            'exam_slot_id' => $validated['exam_slot_id'],
        ], (int) $admin->id);

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->bulkAssignSlot(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $exam->id,
                    [
                        'registration_ids' => $validated['registration_ids'],
                        'exam_slot_id' => (int) $validated['exam_slot_id'],
                    ],
                );
                $this->syncAdminTokens($request, $result);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', 'Selected students assigned to slot.');
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for bulk assign slot', ['message' => $e->getMessage()]);
            }
        }

        $slot = ExamSlot::where('exam_id', $exam->id)->findOrFail($validated['exam_slot_id']);

        ExamRegistration::where('exam_id', $exam->id)
            ->whereIn('id', $validated['registration_ids'])
            ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
            ->each(fn (ExamRegistration $registration) => $this->registrationService->assignSlot($registration, $slot->id, $admin->id));

        return back()->with('success', 'Selected students assigned to slot.');
    }

    public function export(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $query = ExamRegistration::with(['slot'])
            ->where('exam_id', $exam->id)
            ->latest();

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('slot_id')) {
            $query->where('exam_slot_id', $request->slot_id);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('registration_no', 'like', "%{$q}%");
            });
        }

        $filename = 'olympiad-registrations-' . $exam->id . '-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new ExamRegistrationsExport($query->get()), $filename);
    }

    public function updateSettings(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_unless($exam->isOlympiad(), 404);

        $validated = $request->validate([
            'registration_fee' => 'nullable|numeric|min:0',
            'registration_opens_at' => 'nullable|date',
            'registration_closes_at' => 'nullable|date|after_or_equal:registration_opens_at',
            'registration_enabled' => 'nullable|boolean',
        ]);

        $payload = [
            'registration_fee' => $validated['registration_fee'] ?? $exam->registration_fee,
            'registration_opens_at' => $validated['registration_opens_at'] ?? null,
            'registration_closes_at' => $validated['registration_closes_at'] ?? null,
            'registration_enabled' => $request->boolean('registration_enabled', $exam->registration_enabled),
        ];

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->updateSettings(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $exam->id,
                    $payload,
                );
                $this->syncAdminTokens($request, $result);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', 'Olympiad registration settings updated.');
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for settings update', ['message' => $e->getMessage()]);
            }
        }

        $exam->update($payload);

        return back()->with('success', 'Olympiad registration settings updated.');
    }

    public function markRefunded(Request $request, $examId, ExamRegistration $registration)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_unless($registration->exam_id === $exam->id, 404);

        $validated = $request->validate([
            'refund_note' => 'nullable|string|max:500',
        ]);

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->refund(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $exam->id,
                    (int) $registration->id,
                    ['note' => $validated['refund_note'] ?? null],
                );
                $this->syncAdminTokens($request, $result);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', 'Registration marked as refunded.');
                }
                if (($result['status'] ?? 0) === 422) {
                    return back()->with('error', $result['body']['message'] ?? 'Unable to mark refunded.');
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for refund', ['message' => $e->getMessage()]);
            }
        }

        try {
            $this->registrationService->markRefunded($registration, $admin->id, $validated['refund_note'] ?? null);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Registration marked as refunded.');
    }

    /**
     * @return array<int, array{student: User, registration: ?ExamRegistration, can_register: bool, status_label: string, status_tone: string}>
     */
    protected function buildClassRoster(Exam $exam, int $schoolId): array
    {
        $students = User::where('school_id', $schoolId)
            ->where('role', 'student')
            ->where('grade', $exam->class)
            ->orderBy('name')
            ->get();

        $registrations = ExamRegistration::where('exam_id', $exam->id)->get();

        return $students->map(function (User $student) use ($registrations) {
            $registration = $this->findRegistrationForStudent($student, $registrations);
            [$statusLabel, $statusTone, $canRegister] = $this->rosterStatusFor($registration, $student);

            return [
                'student' => $student,
                'registration' => $registration,
                'can_register' => $canRegister,
                'status_label' => $statusLabel,
                'status_tone' => $statusTone,
            ];
        })->all();
    }

    protected function findRegistrationForStudent(User $student, $registrations): ?ExamRegistration
    {
        $studentPhone = preg_replace('/\s+/', '', (string) $student->phone_number);
        $studentEmail = strtolower(trim((string) $student->email));

        return $registrations->first(function (ExamRegistration $registration) use ($student, $studentPhone, $studentEmail) {
            if ($registration->user_id && (int) $registration->user_id === (int) $student->id) {
                return true;
            }

            $regPhone = preg_replace('/\s+/', '', (string) $registration->phone);
            if ($studentPhone !== '' && $regPhone !== '' && $regPhone === $studentPhone) {
                return true;
            }

            $regEmail = strtolower(trim((string) $registration->email));
            if ($studentEmail !== '' && $regEmail !== '' && $regEmail === $studentEmail) {
                return true;
            }

            return false;
        });
    }

    /**
     * @return array{0: string, 1: string, 2: bool}
     */
    protected function rosterStatusFor(?ExamRegistration $registration, User $student): array
    {
        if (!$student->phone_number) {
            return ['No phone on file', 'muted', false];
        }

        if (!$registration) {
            return ['Not registered', 'available', true];
        }

        return match ($registration->payment_status) {
            ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID => ['Registered', 'registered', false],
            ExamRegistration::PAYMENT_PENDING => ['Payment pending', 'pending', false],
            ExamRegistration::PAYMENT_FAILED => ['Payment failed', 'failed', false],
            ExamRegistration::PAYMENT_REFUNDED => ['Refunded', 'available', true],
            default => ['In progress', 'pending', false],
        };
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncAdminTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
