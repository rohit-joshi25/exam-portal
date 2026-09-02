<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\SchoolServiceException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminRequest;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Models\School;
use App\Models\StaffRequest;
use App\Models\User;
use App\Services\School\SchoolServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SchoolController extends Controller
{
    public function __construct(
        private readonly SchoolServiceClient $schools,
    ) {}
    public function index(Request $request)
    {
        $summary = [
            'total' => School::query()->count(),
            'active' => School::query()->where('status', 'active')->count(),
            'inactive' => School::query()->where('status', 'inactive')->count(),
            'draft' => School::query()->where('status', 'draft')->count(),
            'students' => User::query()->where('role', 'student')->count(),
        ];

        $schools = $this->fetchSchoolListFromMicro($request, array_filter([
            'name' => $request->query('name'),
            'code' => $request->query('code'),
            'city' => $request->query('city'),
            'status' => $request->query('status'),
        ], fn ($value) => $value !== null && $value !== ''));

        if ($schools !== null) {
            return view('superadmin.schools.index', compact('schools', 'summary'));
        }

        $schools = $this->buildSchoolQuery($request)
            ->withCount(['students', 'admins', 'exams'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('superadmin.schools.index', compact('schools', 'summary'));
    }

    /**
     * Build the local institution query used as a fallback when the institution service is unreachable.
     */
    private function buildSchoolQuery(Request $request)
    {
        $query = School::query();

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('code')) {
            $query->where('code', 'like', '%' . $request->code . '%');
        }

        if ($request->filled('city')) {
            $query->where('city', 'like', '%' . $request->city . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function fetchSchoolListFromMicro(Request $request, array $filters = []): ?LengthAwarePaginator
    {
        $query = array_filter(array_merge([
            'page' => $request->query('page'),
            'per_page' => 15,
        ], $filters), fn ($value) => $value !== null && $value !== '');

        try {
            $result = $this->schools->superAdminListSchools(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $query,
            );

            $this->syncSuperAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return $this->hydrateSchoolPaginator($request, $result['body']);
            }

            Log::warning('Institution list micro call failed, falling back to DB', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (SchoolServiceException $e) {
            Log::warning('Institution service unavailable for institution list, falling back to DB', [
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * @return array{0:array<string,int>,1:\Illuminate\Support\Collection<int,object>,2:\Illuminate\Support\Collection<int,object>}
     */
    private function buildAnalyticsFromDatabase(): array
    {
        $stats = [
            'total' => School::count(),
            'active' => School::where('status', 'active')->count(),
            'inactive' => School::where('status', 'inactive')->count(),
            'draft' => School::where('status', 'draft')->count(),
        ];

        $schoolsByBoard = School::select('board', DB::raw('count(*) as total'))
            ->whereNotNull('board')
            ->groupBy('board')
            ->orderBy('total', 'desc')
            ->get();

        $schoolsByType = School::select('type', DB::raw('count(*) as total'))
            ->whereNotNull('type')
            ->groupBy('type')
            ->orderBy('total', 'desc')
            ->get();

        return [$stats, $schoolsByBoard, $schoolsByType];
    }

    /**
     * Rehydrate School models from the micro response into a paginator the view can render.
     *
     * @param  array<string, mixed>  $body
     */
    private function hydrateSchoolPaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(function (array $row): School {
            return (new School)->newFromBuilder($row);
        });

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 15),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
    }

    public function analytics(Request $request)
    {
        $stats = [
            'total' => 0,
            'active' => 0,
            'inactive' => 0,
            'draft' => 0,
        ];
        $schoolsByBoard = collect();
        $schoolsByType = collect();

        try {
            $result = $this->schools->superAdminSchoolAnalytics(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
            );

            $this->syncSuperAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $stats = $result['body']['stats'] ?? $stats;
                $schoolsByBoard = collect($result['body']['schools_by_board'] ?? [])
                    ->map(fn (array $row): object => (object) $row);
                $schoolsByType = collect($result['body']['schools_by_type'] ?? [])
                    ->map(fn (array $row): object => (object) $row);
            } else {
                Log::warning('Institution analytics micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
                [$stats, $schoolsByBoard, $schoolsByType] = $this->buildAnalyticsFromDatabase();
            }
        } catch (SchoolServiceException $e) {
            Log::warning('Institution service unavailable for analytics, falling back to DB', [
                'message' => $e->getMessage(),
            ]);
            [$stats, $schoolsByBoard, $schoolsByType] = $this->buildAnalyticsFromDatabase();
        }

        $platform = [
            'students' => User::query()->where('role', 'student')->count(),
            'staff' => Admin::query()->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])->count(),
            'exams' => Exam::query()->count(),
            'published_exams' => Exam::query()->where('status', 'published')->count(),
            'live_exams' => Exam::query()
                ->where('status', 'published')
                ->whereHas('schedule', function ($query) {
                    $query->where('start_at', '<=', now())->where('end_at', '>=', now());
                })
                ->count(),
            'olympiad_regs' => ExamRegistration::query()->count(),
            'olympiad_paid' => ExamRegistration::query()
                ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
                ->count(),
            'olympiad_pending' => ExamRegistration::query()
                ->whereIn('payment_status', [ExamRegistration::PAYMENT_PENDING, ExamRegistration::PAYMENT_FAILED])
                ->count(),
            'attempts_7d' => ExamAttempt::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'pending_staff' => StaffRequest::query()->where('status', 'pending_verification')->count(),
            'pending_admins' => AdminRequest::query()->where('status', 'pending')->count(),
            'open_tickets' => DB::table('support_tickets')
                ->whereNotIn('status', ['resolved', 'closed'])
                ->count(),
        ];

        $regsByInstitution = ExamRegistration::query()
            ->join('exams', 'exams.id', '=', 'exam_registrations.exam_id')
            ->selectRaw('exams.school_id')
            ->selectRaw('COUNT(*) as regs_count')
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('paid','admin_paid') THEN 1 ELSE 0 END) as paid_count")
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('paid','admin_paid') AND exam_registrations.exam_slot_id IS NULL THEN 1 ELSE 0 END) as paid_no_slot_count")
            ->groupBy('exams.school_id')
            ->get()
            ->keyBy('school_id');

        $schoolRows = School::query()
            ->withCount([
                'students',
                'admins',
                'exams',
                'exams as published_exams_count' => fn ($q) => $q->where('status', 'published'),
            ])
            ->withCount([
                'admins as school_admin_count' => fn ($q) => $q->where('role', 'school_admin'),
            ])
            ->orderByDesc('students_count')
            ->orderBy('name')
            ->get()
            ->map(function (School $school) use ($regsByInstitution) {
                $regs = $regsByInstitution->get($school->id);

                return (object) [
                    'id' => $school->id,
                    'name' => $school->name,
                    'code' => $school->code,
                    'status' => $school->status ?: ($school->is_active ? 'active' : 'inactive'),
                    'city' => $school->city,
                    'board' => $school->board,
                    'students_count' => (int) $school->students_count,
                    'admins_count' => (int) $school->admins_count,
                    'school_admin_count' => (int) $school->school_admin_count,
                    'exams_count' => (int) $school->exams_count,
                    'published_exams_count' => (int) $school->published_exams_count,
                    'regs_count' => (int) ($regs->regs_count ?? 0),
                    'paid_count' => (int) ($regs->paid_count ?? 0),
                    'paid_no_slot_count' => (int) ($regs->paid_no_slot_count ?? 0),
                    'created_at' => $school->created_at,
                ];
            });

        $topSchoolsByStudents = $schoolRows->sortByDesc('students_count')->take(5)->values();
        $topSchoolsByExams = $schoolRows->sortByDesc('exams_count')->take(5)->values();

        $attention = collect([
            [
                'label' => 'Draft institutions awaiting setup',
                'count' => $schoolRows->where('status', 'draft')->count(),
                'href' => route('superadmin.schools.index', ['status' => 'draft']),
            ],
            [
                'label' => 'Institutions without an institution admin',
                'count' => $schoolRows->where('school_admin_count', 0)->count(),
                'href' => route('superadmin.schools.index'),
            ],
            [
                'label' => 'Active institutions with no students',
                'count' => $schoolRows->where('status', 'active')->where('students_count', 0)->count(),
                'href' => route('superadmin.schools.index', ['status' => 'active']),
            ],
            [
                'label' => 'Paid olympiad regs without a slot',
                'count' => (int) $regsByInstitution->sum('paid_no_slot_count'),
                'href' => route('superadmin.exams.index'),
            ],
            [
                'label' => 'Pending staff / admin approvals',
                'count' => $platform['pending_staff'] + $platform['pending_admins'],
                'href' => route('superadmin.staff-requests.index'),
            ],
            [
                'label' => 'Open support tickets',
                'count' => $platform['open_tickets'],
                'href' => route('superadmin.support.index'),
            ],
        ])->filter(fn (array $item) => $item['count'] > 0)->values();

        $boardTotal = max(1, (int) $schoolsByBoard->sum('total'));
        $typeTotal = max(1, (int) $schoolsByType->sum('total'));

        return view('superadmin.schools.analytics', compact(
            'stats',
            'schoolsByBoard',
            'schoolsByType',
            'boardTotal',
            'typeTotal',
            'platform',
            'schoolRows',
            'topSchoolsByStudents',
            'topSchoolsByExams',
            'attention',
        ));
    }

    public function analyticsShow(Request $request, $school)
    {
        $schoolModel = School::query()->findOrFail($school);

        $metrics = [
            'status' => $schoolModel->status ?: ($schoolModel->is_active ? 'active' : 'inactive'),
            'students_count' => User::query()->where('school_id', $schoolModel->id)->where('role', 'student')->count(),
            'staff_count' => Admin::query()
                ->where('school_id', $schoolModel->id)
                ->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])
                ->count(),
            'school_admin_count' => Admin::query()
                ->where('school_id', $schoolModel->id)
                ->where('role', 'school_admin')
                ->count(),
            'exams_count' => Exam::query()->where('school_id', $schoolModel->id)->count(),
            'published_exams_count' => Exam::query()->where('school_id', $schoolModel->id)->where('status', 'published')->count(),
            'draft_exams_count' => Exam::query()->where('school_id', $schoolModel->id)->where('status', 'draft')->count(),
            'closed_exams_count' => Exam::query()->where('school_id', $schoolModel->id)->where('status', 'closed')->count(),
            'attempts_count' => ExamAttempt::query()->where('school_id', $schoolModel->id)->count(),
            'attempts_7d' => ExamAttempt::query()
                ->where('school_id', $schoolModel->id)
                ->where('created_at', '>=', now()->subDays(7))
                ->count(),
        ];

        $regStats = ExamRegistration::query()
            ->join('exams', 'exams.id', '=', 'exam_registrations.exam_id')
            ->where('exams.school_id', $schoolModel->id)
            ->selectRaw('COUNT(*) as regs_count')
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('paid','admin_paid') THEN 1 ELSE 0 END) as paid_count")
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('pending','failed') THEN 1 ELSE 0 END) as unpaid_count")
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('paid','admin_paid') AND exam_registrations.exam_slot_id IS NULL THEN 1 ELSE 0 END) as paid_no_slot_count")
            ->selectRaw("SUM(CASE WHEN exam_registrations.exam_slot_id IS NOT NULL THEN 1 ELSE 0 END) as slotted_count")
            ->first();

        $metrics['regs_count'] = (int) ($regStats->regs_count ?? 0);
        $metrics['paid_count'] = (int) ($regStats->paid_count ?? 0);
        $metrics['unpaid_count'] = (int) ($regStats->unpaid_count ?? 0);
        $metrics['paid_no_slot_count'] = (int) ($regStats->paid_no_slot_count ?? 0);
        $metrics['slotted_count'] = (int) ($regStats->slotted_count ?? 0);

        $staffByRole = Admin::query()
            ->where('school_id', $schoolModel->id)
            ->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $exams = Exam::query()
            ->where('school_id', $schoolModel->id)
            ->withCount('attempts')
            ->latest()
            ->take(12)
            ->get(['id', 'title', 'status', 'class', 'subject', 'exam_type', 'created_at']);

        $students = User::query()
            ->where('school_id', $schoolModel->id)
            ->where('role', 'student')
            ->latest()
            ->take(10)
            ->get(['id', 'name', 'admission_number', 'email', 'grade', 'created_at']);

        $noSlotRegs = ExamRegistration::query()
            ->with(['exam:id,title', 'user:id,name,admission_number'])
            ->whereHas('exam', fn ($q) => $q->where('school_id', $schoolModel->id))
            ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
            ->whereNull('exam_slot_id')
            ->latest()
            ->take(20)
            ->get();

        $staff = Admin::query()
            ->where('school_id', $schoolModel->id)
            ->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])
            ->orderByRaw("FIELD(role, 'school_admin', 'sub_admin', 'invigilator', 'staff')")
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'status', 'created_at']);

        $school = $schoolModel;

        return view('superadmin.schools.analytics-show', compact(
            'school',
            'metrics',
            'staffByRole',
            'exams',
            'students',
            'staff',
            'noSlotRegs',
        ));
    }

    public function suspension(Request $request)
    {
        $summary = [
            'active' => School::query()->where('status', 'active')->count(),
            'inactive' => School::query()->where('status', 'inactive')->count(),
            'total_managed' => School::query()->where('status', '!=', 'draft')->count(),
        ];

        $statusFilter = $request->query('status');
        if (! in_array($statusFilter, ['active', 'inactive'], true)) {
            $statusFilter = null;
        }

        $schools = $this->fetchSchoolListFromMicro($request, array_filter([
            'search' => $request->query('search'),
            'status' => $statusFilter,
            'exclude_status' => 'draft',
        ], fn ($value) => $value !== null && $value !== ''));

        if ($schools !== null) {
            return view('superadmin.schools.suspension', compact('schools', 'summary'));
        }

        $query = School::query()->where('status', '!=', 'draft');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('code', 'like', '%'.$request->search.'%')
                    ->orWhere('city', 'like', '%'.$request->search.'%');
            });
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $schools = $query->latest()->paginate(15)->withQueryString();

        return view('superadmin.schools.suspension', compact('schools', 'summary'));
    }

    public function toggleSuspension(Request $request, $id)
    {
        try {
            $result = $this->schools->superAdminToggleSchoolSuspension(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $id,
            );
        } catch (SchoolServiceException $e) {
            return back()->with('error', 'Institution service is temporarily unavailable. Please try again later.');
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->with('error', $result['body']['message'] ?? 'Unable to update institution status.');
        }

        return back()->with('success', $result['body']['message'] ?? 'Institution status updated.');
    }

    public function create()
    {
        return view('superadmin.schools.create'); // Step 1: Create school
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'code' => 'required|string|unique:institutions,code',
            'email' => 'nullable|email',
            'contact_number' => 'nullable|string|max:15',
            'type' => 'nullable|string',
            'board' => 'nullable|string',
            'registration_no' => 'nullable|string',
            'established_year' => 'nullable|integer',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'pincode' => 'nullable|string',
            'is_active' => 'boolean',
            'allow_mobile_exam' => 'nullable|boolean',
        ]);

        // Determine status based on which button was clicked
        $action = $request->input('action');
        
        if ($action === 'draft') {
            $validated['status'] = 'draft';
        } else {
            // If not draft, set status based on the is_active selection
            $validated['status'] = $request->boolean('is_active') ? 'active' : 'inactive';
        }

        $validated['allow_mobile_exam'] = $request->boolean('allow_mobile_exam');

        $logoFile = $request->file('logo');
        unset($validated['logo']);

        try {
            $result = $this->schools->superAdminCreateSchool(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $validated,
            );
        } catch (SchoolServiceException $e) {
            throw ValidationException::withMessages([
                'name' => 'Institution service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 201 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'code' => $result['body']['message'] ?? 'Unable to create institution.',
            ]);
        }

        $school = School::findOrFail((int) ($result['body']['id'] ?? 0));

        if ($logoFile) {
            $school->update([
                'logo' => store_admin_upload($logoFile, (int) $school->id, 'logos'),
            ]);
            $this->schools->superAdminUpdateSchool(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $school->id,
                ['logo' => $school->logo],
            );
        }

        if ($action === 'draft') {
            return redirect()->route('superadmin.schools.index', ['status' => 'draft'])
                ->with('success', 'Institution saved as draft successfully.');
        }

        return redirect()->route('superadmin.schools.create-admin', $school->id);
    }

    public function createAdmin($schoolId)
    {
        $school = School::findOrFail($schoolId);
        return view('superadmin.schools.create-admin', compact('school'));
    }

    public function show($id)
    {
        $school = School::with(['admins' => function ($query) {
            $query->where('role', 'school_admin')->orderBy('id');
        }])->findOrFail($id);

        $admin = $school->admins->first();

        return view('superadmin.schools.show', compact('school', 'admin'));
    }

    public function edit($id)
    {
        $school = School::findOrFail($id);
        return view('superadmin.schools.edit', compact('school'));
    }

    public function update(Request $request, $id)
    {
        $school = School::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'code' => 'required|string|unique:schools,code,' . $school->id,
            'email' => 'nullable|email',
            'contact_number' => 'nullable|string|max:15',
            'type' => 'nullable|string',
            'board' => 'nullable|string',
            'registration_no' => 'nullable|string',
            'established_year' => 'nullable|integer',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'pincode' => 'nullable|string',
            'is_active' => 'boolean',
            'allow_mobile_exam' => 'nullable|boolean',
        ]);

        // Sync status with is_active for consistency (unless we want to keep 'draft' status logic here too)
        $validated['status'] = $request->boolean('is_active') ? 'active' : 'inactive';
        $validated['allow_mobile_exam'] = $request->boolean('allow_mobile_exam');

        if ($request->hasFile('logo')) {
            if ($school->logo) {
                Storage::disk('public')->delete($school->logo);
            }
            $validated['logo'] = store_admin_upload($request->file('logo'), (int) $school->id, 'logos');
        }

        try {
            $result = $this->schools->superAdminUpdateSchool(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $school->id,
                $validated,
            );
        } catch (SchoolServiceException $e) {
            throw ValidationException::withMessages([
                'name' => 'Institution service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'code' => $result['body']['message'] ?? 'Unable to update institution.',
            ]);
        }

        $school->refresh();

        return redirect()->route('superadmin.schools.edit-admin', $school->id)->with('success', 'Institution updated successfully. Please update Admin details.');
    }

    public function editAdmin($schoolId)
    {
        $school = School::with('admins')->findOrFail($schoolId);
        // Assuming there is one primary institution admin, or we take the first one found.
        $admin = $school->admins()->where('role', 'school_admin')->first();

        if (!$admin) {
            return redirect()->route('superadmin.schools.create-admin', $school->id)->with('info', 'No Institution Admin found. Please create one.');
        }

        return view('superadmin.schools.edit-admin', compact('school', 'admin'));
    }

    /**
     * @param array{refreshed_token?:string,refreshed_refresh_token?:string} $result
     */
    private function syncSuperAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
