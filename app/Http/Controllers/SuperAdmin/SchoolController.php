<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\SchoolServiceException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\School;
use App\Services\School\SchoolServiceClient;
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
        $schools = $this->fetchSchoolListFromMicro($request, array_filter([
            'name' => $request->query('name'),
            'code' => $request->query('code'),
            'city' => $request->query('city'),
            'status' => $request->query('status'),
        ], fn ($value) => $value !== null && $value !== ''));

        if ($schools instanceof LengthAwarePaginator) {
            return view('superadmin.schools.index', compact('schools'));
        }

        $error = is_string($schools) ? $schools : 'School service unreachable. Local DB fallback is disabled.';

        return view('superadmin.schools.index', [
            'schools' => $this->emptySchoolPaginator($request),
        ])->with('error', $error);
    }

    private function localSchoolFallbackAllowed(): bool
    {
        // Default off: live school-service must be the only source for school APIs.
        return ! (bool) config('services.school.disable_fallback', true);
    }

    private function emptySchoolPaginator(Request $request): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, 15, 1, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
    }

    /**
     * Build the local school query used as a fallback when the school service is unreachable.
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
     * @return LengthAwarePaginator|string|null  Paginator on success, error message string on failure, null if fallback allowed
     */
    private function fetchSchoolListFromMicro(Request $request, array $filters = []): LengthAwarePaginator|string|null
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

            $status = (int) ($result['status'] ?? 0);
            Log::warning('School list micro call failed', [
                'status' => $status,
            ]);

            if ($status === 401) {
                return 'School service rejected authentication (401). Identity JWT is not accepted by school-service — redeploy school with matching JWT public key / JWKS, or ship /api/v1/internal/schools.';
            }

            if ($status === 404) {
                return 'School list API not found on live school-service. Redeploy vidyasetu-school (includes /api/v1/internal/schools).';
            }

            return 'Unable to load schools from school-service (HTTP '.$status.').';
        } catch (SchoolServiceException $e) {
            Log::warning('School service unavailable for school list', [
                'message' => $e->getMessage(),
            ]);

            return $e->getMessage();
        }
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
     * Also upserts into local DB so admin sessions (hybrid identity/school) see real school names.
     *
     * @param  array<string, mixed>  $body
     */
    private function hydrateSchoolPaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(function (array $row): School {
            $this->upsertLocalSchoolFromMicro($row);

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

    /**
     * @param  array<string, mixed>  $row
     */
    private function upsertLocalSchoolFromMicro(array $row): void
    {
        $id = (int) ($row['id'] ?? 0);
        if ($id <= 0 || empty($row['name'])) {
            return;
        }

        $school = School::query()->find($id) ?? new School;
        $school->forceFill([
            'id' => $id,
            'name' => $row['name'],
            'code' => $row['code'] ?? ($school->code ?: ('SCH'.$id)),
            'status' => $row['status'] ?? $school->status ?? 'active',
            'is_active' => array_key_exists('is_active', $row)
                ? (bool) $row['is_active']
                : (($row['status'] ?? 'active') === 'active'),
            'logo' => $row['logo'] ?? $school->logo,
            'city' => $row['city'] ?? $school->city,
            'state' => $row['state'] ?? $school->state,
            'address' => $row['address'] ?? $school->address,
            'email' => $row['email'] ?? $school->email,
            'contact_number' => $row['contact_number'] ?? $school->contact_number,
            'type' => $row['type'] ?? $school->type,
            'board' => $row['board'] ?? $school->board,
        ]);
        $school->save();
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
                Log::warning('School analytics micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
                if ($this->localSchoolFallbackAllowed()) {
                    [$stats, $schoolsByBoard, $schoolsByType] = $this->buildAnalyticsFromDatabase();
                }
            }
        } catch (SchoolServiceException $e) {
            Log::warning('School service unavailable for analytics, falling back to DB', [
                'message' => $e->getMessage(),
            ]);
            if ($this->localSchoolFallbackAllowed()) {
                [$stats, $schoolsByBoard, $schoolsByType] = $this->buildAnalyticsFromDatabase();
            }
        }

        if ($this->localSchoolFallbackAllowed()) {
            $topSchoolsByStudents = School::withCount('students')
                ->orderBy('students_count', 'desc')
                ->take(5)
                ->get();

            $topSchoolsByExams = School::withCount('exams')
                ->orderBy('exams_count', 'desc')
                ->take(5)
                ->get();
        } else {
            $topSchoolsByStudents = collect();
            $topSchoolsByExams = collect();
        }

        return view('superadmin.schools.analytics', compact(
            'stats', 'schoolsByBoard', 'schoolsByType', 'topSchoolsByStudents', 'topSchoolsByExams'
        ));
    }

    public function suspension(Request $request)
    {
        $schools = $this->fetchSchoolListFromMicro($request, array_filter([
            'search' => $request->query('search'),
            'exclude_status' => 'draft',
        ], fn ($value) => $value !== null && $value !== ''));

        if ($schools instanceof LengthAwarePaginator) {
            return view('superadmin.schools.suspension', compact('schools'));
        }

        $error = is_string($schools) ? $schools : 'School service unreachable. Local DB fallback is disabled.';

        return view('superadmin.schools.suspension', [
            'schools' => $this->emptySchoolPaginator($request),
        ])->with('error', $error);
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
            return back()->with('error', 'School service is temporarily unavailable. Please try again later.');
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->with('error', $result['body']['message'] ?? 'Unable to update school status.');
        }

        return back()->with('success', $result['body']['message'] ?? 'School status updated.');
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
            'code' => 'required|string|unique:schools,code',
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
        ]);

        // Determine status based on which button was clicked
        $action = $request->input('action');
        
        if ($action === 'draft') {
            $validated['status'] = 'draft';
        } else {
            // If not draft, set status based on the is_active selection
            $validated['status'] = $request->boolean('is_active') ? 'active' : 'inactive';
        }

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
                'name' => 'School service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 201 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'code' => $result['body']['message'] ?? 'Unable to create school.',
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
            return redirect()->route('superadmin.dashboard')->with('success', 'School saved as draft successfully.');
        }

        return redirect()->route('superadmin.schools.create-admin', $school->id);
    }

    public function createAdmin($schoolId)
    {
        $school = School::findOrFail($schoolId);
        return view('superadmin.schools.create-admin', compact('school'));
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
        ]);

        // Sync status with is_active for consistency (unless we want to keep 'draft' status logic here too)
        $validated['status'] = $request->boolean('is_active') ? 'active' : 'inactive';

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
                'name' => 'School service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'code' => $result['body']['message'] ?? 'Unable to update school.',
            ]);
        }

        $school->refresh();

        return redirect()->route('superadmin.schools.edit-admin', $school->id)->with('success', 'School updated successfully. Please update Admin details.');
    }

    public function editAdmin($schoolId)
    {
        $school = School::with('admins')->findOrFail($schoolId);
        // Assuming there is one primary school admin, or we take the first one found.
        $admin = $school->admins()->where('role', 'school_admin')->first();

        if (!$admin) {
            return redirect()->route('superadmin.schools.create-admin', $school->id)->with('info', 'No School Admin found. Please create one.');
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
