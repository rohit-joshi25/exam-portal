<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class SchoolController extends Controller
{
    use CallsSuperAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/schools', array_filter([
                'name' => $request->query('name'),
                'code' => $request->query('code'),
                'city' => $request->query('city'),
                'status' => $request->query('status'),
                'page' => $request->query('page'),
                'per_page' => 15,
            ], fn ($v) => $v !== null && $v !== ''));

            return view('superadmin.schools.index', [
                'schools' => $this->paginateFromBody($request, $body),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.schools.index', [
                'schools' => $this->emptyPaginator($request),
            ]);
        }
    }

    public function create(): View
    {
        return view('superadmin.schools.create');
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/schools', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('superadmin.schools.index')->with('success', 'School created.');
    }

    public function edit(Request $request, int $school): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/schools/'.$school);
            $row = $body['data'] ?? $body['school'] ?? $body;

            return view('superadmin.schools.edit', [
                'school' => web_object(is_array($row) ? $row : []),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('superadmin.schools.index')->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, int $school): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/schools/'.$school, $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('superadmin.schools.index')->with('success', 'School updated.');
    }

    public function suspension(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/schools', array_filter([
                'page' => $request->query('page'),
                'per_page' => 20,
                'name' => $request->query('name'),
                'status' => $request->query('status'),
            ], fn ($v) => $v !== null && $v !== ''));

            return view('superadmin.schools.suspension', [
                'schools' => $this->paginateFromBody($request, $body),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.schools.suspension', [
                'schools' => $this->emptyPaginator($request, 20),
            ]);
        }
    }

    public function toggleSuspension(Request $request, int $school): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/schools/'.$school.'/toggle-suspension', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'School suspension status updated.');
    }

    public function analytics(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/schools/analytics', $request->query());
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $body = [];
        }

        return view('superadmin.schools.analytics', [
            'stats' => is_array($body['stats'] ?? null) ? $body['stats'] : [
                'total' => 0,
                'active' => 0,
                'inactive' => 0,
                'draft' => 0,
            ],
            'schoolsByBoard' => web_collect(is_array($body['schools_by_board'] ?? null) ? $body['schools_by_board'] : []),
            'schoolsByType' => web_collect(is_array($body['schools_by_type'] ?? null) ? $body['schools_by_type'] : []),
            'topSchoolsByStudents' => web_collect(is_array($body['top_schools_by_students'] ?? null) ? $body['top_schools_by_students'] : []),
            'topSchoolsByExams' => web_collect(is_array($body['top_schools_by_exams'] ?? null) ? $body['top_schools_by_exams'] : []),
        ]);
    }

    public function createAdmin(Request $request, int $school): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/schools/'.$school);
            $row = $body['data'] ?? $body['school'] ?? $body;

            return view('superadmin.schools.create-admin', [
                'school' => web_object(is_array($row) ? $row : ['id' => $school]),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('superadmin.schools.index')->with('error', $e->getMessage());
        }
    }

    public function storeAdmin(Request $request, int $school): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/schools/'.$school.'/admins', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('superadmin.schools.index')->with('success', 'School admin created.');
    }

    public function editAdmin(Request $request, int $school): View|RedirectResponse
    {
        try {
            $schoolBody = $this->bffGet($request, '/api/v1/schools/'.$school);
            $schoolRow = $schoolBody['data'] ?? $schoolBody['school'] ?? $schoolBody;
            $adminId = (int) $request->query('admin_id', $request->query('admin', 0));

            $admin = null;
            if ($adminId > 0) {
                $adminBody = $this->bffGet($request, '/api/v1/admins/'.$adminId);
                $adminRow = $adminBody['data'] ?? $adminBody['admin'] ?? $adminBody;
                $admin = web_object(is_array($adminRow) ? $adminRow : []);
            }

            return view('superadmin.schools.edit-admin', [
                'school' => web_object(is_array($schoolRow) ? $schoolRow : ['id' => $school]),
                'admin' => $admin ?? web_object(['id' => $adminId]),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('superadmin.schools.index')->with('error', $e->getMessage());
        }
    }

    public function updateAdmin(Request $request, int $school, int $admin): RedirectResponse
    {
        try {
            $this->bffPut(
                $request,
                '/api/v1/schools/'.$school.'/admins/'.$admin,
                $request->except(['_token', '_method'])
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('superadmin.schools.index')->with('success', 'School admin updated.');
    }

    public function paymentCredentials(Request $request, int $school): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/schools/'.$school.'/payment-credentials');
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.coming-soon', [
                'title' => 'Payment Credentials',
                'feature' => 'School Payment Credentials',
                'description' => $e->getMessage(),
            ]);
        }

        return view('superadmin.schools.payment-credentials', $this->paymentCredentialsViewData($body));
    }

    public function updatePaymentCredentials(Request $request, int $school): RedirectResponse
    {
        try {
            $this->bffPut(
                $request,
                '/api/v1/schools/'.$school.'/payment-credentials',
                $request->except(['_token', '_method'])
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'School payment gateway credentials updated.');
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{school:object,gateways:array<string,string>,credentials:\Illuminate\Support\Collection}
     */
    private function paymentCredentialsViewData(array $body): array
    {
        $schoolData = is_array($body['school'] ?? null) ? $body['school'] : [];
        $gateways = is_array($body['gateways'] ?? null) ? $body['gateways'] : [
            'razorpay' => 'Razorpay',
            'cashfree' => 'Cashfree',
            'paypal' => 'PayPal',
        ];
        $raw = is_array($body['credentials'] ?? null) ? $body['credentials'] : [];

        $credentials = collect($raw)->mapWithKeys(function ($row, $key) {
            $gateway = is_array($row) ? (string) ($row['gateway'] ?? $key) : (string) $key;
            $fields = is_array($row['credentials'] ?? null) ? $row['credentials'] : [];

            return [$gateway => new class($gateway, (bool) ($row['is_configured'] ?? false), $fields)
            {
                /**
                 * @param  array<string, mixed>  $credentialFields
                 */
                public function __construct(
                    public string $gateway,
                    public bool $is_configured,
                    public array $credentialFields,
                ) {}

                /**
                 * @return array<string, mixed>
                 */
                public function getCredentialsArray(): array
                {
                    return $this->credentialFields;
                }
            }];
        });

        return [
            'school' => (object) [
                'id' => (int) ($schoolData['id'] ?? 0),
                'name' => (string) ($schoolData['name'] ?? 'School'),
                'active_payment_gateway' => $schoolData['active_payment_gateway'] ?? null,
            ],
            'gateways' => $gateways,
            'credentials' => $credentials,
        ];
    }
}
