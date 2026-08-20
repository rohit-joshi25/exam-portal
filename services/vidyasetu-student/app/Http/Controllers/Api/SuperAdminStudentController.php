<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use App\Services\StudentProfileWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuperAdminStudentController extends Controller
{
    public function __construct(
        private readonly StudentProfileWriter $profiles,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->integer('per_page', 15)));

        $query = User::query()
            ->where('role', 'student')
            ->with('school:id,name,code');

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%")
                    ->orWhereHas('school', function ($school) use ($search) {
                        $school->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', (int) $request->input('school_id'));
        }

        if ($request->filled('grade')) {
            $query->where('grade', $request->string('grade')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $students = $query->latest()->paginate($perPage);
        $grades = User::query()
            ->where('role', 'student')
            ->whereNotNull('grade')
            ->where('grade', '!=', '')
            ->distinct()
            ->orderBy('grade')
            ->pluck('grade')
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'students' => collect($students->items())->map(fn (User $s) => $this->serialize($s))->all(),
            'schools' => School::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'code']),
            'grades' => $grades,
            'meta' => [
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
                'per_page' => $students->perPage(),
                'total' => $students->total(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $student = User::query()
            ->where('role', 'student')
            ->with('school:id,name,code')
            ->findOrFail($id);

        $transferSchools = School::query()
            ->where('status', 'active')
            ->where('id', '!=', $student->school_id)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return response()->json([
            'success' => true,
            'student' => $this->serialize($student),
            'transfer_schools' => $transferSchools,
        ]);
    }

    public function toggleStatus(int $id): JsonResponse
    {
        $student = User::query()->where('role', 'student')->findOrFail($id);
        $isBlocking = $student->status === 'active';
        $newStatus = $isBlocking ? 'inactive' : 'active';

        $this->profiles->sync($student, [
            'status' => $newStatus,
            'school_id' => $student->school_id,
        ]);

        // Do NOT terminate exam_attempts here — exam-engine owns attempt lifecycle.
        // BFF/admin should call exam-engine force-submit/terminate when blocking.

        $student->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Student status updated successfully.',
            'student' => $this->serialize($student),
            'note' => $isBlocking
                ? 'In-progress attempts were not modified; call exam-engine to terminate if needed.'
                : null,
        ]);
    }

    public function transfer(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'school_id' => 'required|integer|exists:schools,id',
        ]);

        $student = User::query()->where('role', 'student')->findOrFail($id);
        $this->profiles->sync($student, [
            'school_id' => (int) $validated['school_id'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Student transferred successfully.',
            'student' => $this->serialize($student->fresh('school:id,name,code')),
        ]);
    }

    public function bulkAction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'selected_students' => 'required|array|min:1',
            'selected_students.*' => 'integer|exists:users,id',
            'action' => 'required|in:block,unblock,transfer',
            'transfer_school_id' => 'required_if:action,transfer|nullable|integer|exists:schools,id',
        ]);

        $students = User::query()
            ->whereIn('id', $validated['selected_students'])
            ->where('role', 'student')
            ->get();

        $message = 'Action completed.';
        foreach ($students as $student) {
            match ($validated['action']) {
                'block' => $this->profiles->sync($student, ['status' => 'inactive', 'school_id' => $student->school_id]),
                'unblock' => $this->profiles->sync($student, ['status' => 'active', 'school_id' => $student->school_id]),
                'transfer' => $this->profiles->sync($student, [
                    'school_id' => (int) $validated['transfer_school_id'],
                ]),
            };
        }

        $message = match ($validated['action']) {
            'block' => 'Selected students have been blocked.',
            'unblock' => 'Selected students have been unblocked.',
            'transfer' => 'Selected students have been transferred.',
        };

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $student = User::query()->where('role', 'student')->findOrFail($id);
        $this->profiles->softDelete($student);

        return response()->json([
            'success' => true,
            'message' => 'Student deleted successfully.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(User $student): array
    {
        return [
            'id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
            'role' => $student->role,
            'school_id' => $student->school_id,
            'school' => $student->relationLoaded('school') && $student->school
                ? [
                    'id' => $student->school->id,
                    'name' => $student->school->name,
                    'code' => $student->school->code ?? null,
                ]
                : null,
            'status' => $student->status,
            'grade' => $student->grade,
            'admission_number' => $student->admission_number,
            'phone_number' => $student->phone_number,
            'aadhar_number' => $student->aadhar_number
                ? '********'.substr((string) $student->aadhar_number, -4)
                : null,
            'address' => $student->address,
            'photo' => $student->photo,
            'created_at' => optional($student->created_at)?->toIso8601String(),
            'updated_at' => optional($student->updated_at)?->toIso8601String(),
        ];
    }
}
