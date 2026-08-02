<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuperAdminStudentController extends Controller
{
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
                    ->orWhere('admission_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', (int) $request->input('school_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $students = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'students' => collect($students->items())->map(fn (User $s) => $this->serialize($s))->all(),
            'schools' => School::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'code']),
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

        DB::table('users')
            ->where('id', $student->id)
            ->where('role', 'student')
            ->update([
                'status' => $newStatus,
                'updated_at' => now(),
            ]);

        if ($isBlocking) {
            ExamAttempt::query()
                ->where('user_id', $student->id)
                ->where('status', 'in_progress')
                ->update([
                    'status' => 'terminated',
                    'submitted_at' => now(),
                ]);
        }

        $student->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Student status updated successfully.',
            'student' => $this->serialize($student),
        ]);
    }

    public function transfer(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'school_id' => 'required|integer|exists:schools,id',
        ]);

        $student = User::query()->where('role', 'student')->findOrFail($id);
        $student->school_id = (int) $validated['school_id'];
        $student->save();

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

        $query = User::query()
            ->whereIn('id', $validated['selected_students'])
            ->where('role', 'student');

        $message = 'Action completed.';
        switch ($validated['action']) {
            case 'block':
                $query->update(['status' => 'inactive']);
                $message = 'Selected students have been blocked.';
                break;
            case 'unblock':
                $query->update(['status' => 'active']);
                $message = 'Selected students have been unblocked.';
                break;
            case 'transfer':
                $query->update(['school_id' => (int) $validated['transfer_school_id']]);
                $message = 'Selected students have been transferred.';
                break;
        }

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $student = User::query()->where('role', 'student')->findOrFail($id);
        $student->delete();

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
            'aadhar_number' => $student->aadhar_number,
            'address' => $student->address,
            'photo' => $student->photo,
            'created_at' => optional($student->created_at)?->toIso8601String(),
            'updated_at' => optional($student->updated_at)?->toIso8601String(),
        ];
    }
}
