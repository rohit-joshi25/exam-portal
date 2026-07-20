<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\RegistrationServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamSlot;
use App\Services\Registration\RegistrationServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ExamSlotController extends Controller
{
    public function __construct(
        private readonly RegistrationServiceClient $registrationClient,
    ) {}

    public function index(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        try {
            $result = $this->registrationClient->listSlots(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
            );
            $this->syncAdminTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $slots = collect($result['body']['data'] ?? [])->map(fn (array $row) => (new ExamSlot)->newFromBuilder($row));

                return view('admin.exams.slots.index', compact('exam', 'slots'));
            }
        } catch (RegistrationServiceException $e) {
            Log::warning('Registration service unavailable for slots index', ['message' => $e->getMessage()]);
        }

        $slots = ExamSlot::withCount([
            'registrations as paid_count' => function ($query) {
                $query->whereIn('payment_status', ['paid', 'admin_paid']);
            },
        ])->where('exam_id', $exam->id)->orderBy('sort_order')->get();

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

        $sortOrder = ExamSlot::where('exam_id', $exam->id)->max('sort_order') + 1;

        try {
            $result = $this->registrationClient->storeSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
                array_merge($validated, ['sort_order' => $sortOrder, 'is_active' => true]),
            );
            $this->syncAdminTokens($request, $result);
            if (in_array(($result['status'] ?? 500), [200, 201], true) && ($result['body']['success'] ?? false)) {
                return back()->with('success', 'Slot created successfully.');
            }
        } catch (RegistrationServiceException $e) {
            Log::warning('Registration service unavailable for slot store', ['message' => $e->getMessage()]);
        }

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
        abort_unless($slot->exam_id === $exam->id, 404);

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
            $result = $this->registrationClient->updateSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
                (int) $slot->id,
                $payload,
            );
            $this->syncAdminTokens($request, $result);
            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return back()->with('success', 'Slot updated successfully.');
            }
        } catch (RegistrationServiceException $e) {
            Log::warning('Registration service unavailable for slot update', ['message' => $e->getMessage()]);
        }

        $slot->update($payload);

        return back()->with('success', 'Slot updated successfully.');
    }

    public function destroy(Request $request, $examId, ExamSlot $slot)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_unless($slot->exam_id === $exam->id, 404);

        try {
            $result = $this->registrationClient->deleteSlot(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
                (int) $slot->id,
            );
            $this->syncAdminTokens($request, $result);
            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return back()->with('success', 'Slot deleted.');
            }
            if (($result['status'] ?? 0) === 422) {
                return back()->with('error', $result['body']['message'] ?? 'Cannot delete slot.');
            }
        } catch (RegistrationServiceException $e) {
            Log::warning('Registration service unavailable for slot delete', ['message' => $e->getMessage()]);
        }

        if ($slot->registrations()->exists()) {
            return back()->with('error', 'Cannot delete a slot that already has registrations.');
        }

        $slot->delete();

        return back()->with('success', 'Slot deleted.');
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
