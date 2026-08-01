<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\SchoolEventEmitter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolController extends Controller
{
    public function __construct(
        private readonly SchoolEventEmitter $events,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = School::query();

        if ($request->filled('name')) {
            $query->where('name', 'like', '%'.$request->string('name').'%');
        }

        if ($request->filled('code')) {
            $query->where('code', 'like', '%'.$request->string('code').'%');
        }

        if ($request->filled('city')) {
            $query->where('city', 'like', '%'.$request->string('city').'%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('exclude_status')) {
            $query->where('status', '!=', $request->string('exclude_status'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $schools = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $schools->items(),
            'meta' => [
                'current_page' => $schools->currentPage(),
                'last_page' => $schools->lastPage(),
                'per_page' => $schools->perPage(),
                'total' => $schools->total(),
            ],
        ]);
    }

    public function analytics(): JsonResponse
    {
        $stats = [
            'total' => School::query()->count(),
            'active' => School::query()->where('status', 'active')->count(),
            'inactive' => School::query()->where('status', 'inactive')->count(),
            'draft' => School::query()->where('status', 'draft')->count(),
        ];

        $schoolsByBoard = School::query()
            ->select('board', DB::raw('count(*) as total'))
            ->whereNotNull('board')
            ->groupBy('board')
            ->orderByDesc('total')
            ->get();

        $schoolsByType = School::query()
            ->select('type', DB::raw('count(*) as total'))
            ->whereNotNull('type')
            ->groupBy('type')
            ->orderByDesc('total')
            ->get();

        $topSchoolsByStudents = DB::table('schools')
            ->leftJoin('users', function ($join) {
                $join->on('users.school_id', '=', 'schools.id')
                    ->where('users.role', '=', 'student');
            })
            ->select('schools.id', 'schools.name', DB::raw('COUNT(users.id) as students_count'))
            ->groupBy('schools.id', 'schools.name')
            ->orderByDesc('students_count')
            ->limit(5)
            ->get();

        $topSchoolsByExams = DB::table('schools')
            ->leftJoin('exams', 'exams.school_id', '=', 'schools.id')
            ->select('schools.id', 'schools.name', DB::raw('COUNT(exams.id) as exams_count'))
            ->groupBy('schools.id', 'schools.name')
            ->orderByDesc('exams_count')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'schools_by_board' => $schoolsByBoard,
            'schools_by_type' => $schoolsByType,
            'top_schools_by_students' => $topSchoolsByStudents,
            'top_schools_by_exams' => $topSchoolsByExams,
        ]);
    }

    public function show(School $school): JsonResponse
    {
        return response()->json([
            'success' => true,
            'school' => $school,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'string', 'max:500'],
            'code' => ['required', 'string', 'max:100', 'unique:schools,code'],
            'email' => ['nullable', 'email', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:15'],
            'type' => ['nullable', 'string', 'max:100'],
            'board' => ['nullable', 'string', 'max:100'],
            'registration_no' => ['nullable', 'string', 'max:100'],
            'established_year' => ['nullable', 'integer'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive,draft'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! isset($validated['status'])) {
            $validated['status'] = ($validated['is_active'] ?? true) ? 'active' : 'inactive';
        }

        $school = School::query()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'School created successfully.',
            'id' => $school->id,
            'school' => $school,
        ], 201);
    }

    public function update(Request $request, School $school): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'logo' => ['nullable', 'string', 'max:500'],
            'code' => ['sometimes', 'required', 'string', 'max:100', 'unique:schools,code,'.$school->id],
            'email' => ['nullable', 'email', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:15'],
            'type' => ['nullable', 'string', 'max:100'],
            'board' => ['nullable', 'string', 'max:100'],
            'registration_no' => ['nullable', 'string', 'max:100'],
            'established_year' => ['nullable', 'integer'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive,draft'],
            'is_active' => ['nullable', 'boolean'],
            // Intentionally omitted (not owned by school-service):
            // exam_rules → settings-service; active_payment_gateway → registration;
            // notification_settings → notification-service.
        ]);

        if (array_key_exists('is_active', $validated) && ! array_key_exists('status', $validated)) {
            $validated['status'] = $validated['is_active'] ? 'active' : 'inactive';
        }

        $school->fill($validated)->save();

        return response()->json([
            'success' => true,
            'message' => 'School updated successfully.',
            'school' => $school->fresh(),
        ]);
    }

    public function toggleSuspension(School $school): JsonResponse
    {
        if ($school->status === 'active') {
            $school->update(['status' => 'inactive', 'is_active' => false]);
            $this->events->schoolSuspended((int) $school->id, [
                'previous_status' => 'active',
                'status' => 'inactive',
            ]);
            $message = 'School has been suspended successfully.';
        } else {
            $previous = $school->status;
            $school->update(['status' => 'active', 'is_active' => true]);
            $this->events->schoolReactivated((int) $school->id, [
                'previous_status' => $previous,
                'status' => 'active',
            ]);
            $message = 'School suspension has been revoked. School is now active.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'school' => $school->fresh(),
        ]);
    }
}
