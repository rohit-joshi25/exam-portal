<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Models\ExamSlot;
use App\Services\ExamRegistrationService;
use App\Exports\ExamRegistrationsExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ExamRegistrationController extends Controller
{
    public function __construct(protected ExamRegistrationService $registrationService) {}

    public function index(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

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
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        $slots = ExamSlot::where('exam_id', $exam->id)->orderBy('sort_order')->get();

        return view('admin.exams.registrations.create', compact('exam', 'slots'));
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

        $exam->update([
            'registration_fee' => $validated['registration_fee'] ?? $exam->registration_fee,
            'registration_opens_at' => $validated['registration_opens_at'] ?? null,
            'registration_closes_at' => $validated['registration_closes_at'] ?? null,
            'registration_enabled' => $request->boolean('registration_enabled', $exam->registration_enabled),
        ]);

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

        try {
            $this->registrationService->markRefunded($registration, $admin->id, $validated['refund_note'] ?? null);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Registration marked as refunded.');
    }
}
