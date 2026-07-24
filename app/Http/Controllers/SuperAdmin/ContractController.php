<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\ContractsServiceException;
use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\School;
use App\Services\Contracts\ContractsServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ContractController extends Controller
{
    public function __construct(
        private readonly ContractsServiceClient $contracts,
    ) {}

    public function index(Request $request)
    {
        $schools = School::query()->orderBy('name')->get(['id', 'name', 'code']);
        $query = array_filter([
            'school_id' => $request->query('school_id'),
            'status' => $request->query('status'),
            'page' => $request->query('page'),
            'per_page' => 20,
        ], fn ($value) => $value !== null && $value !== '');

        $contracts = $this->fetchContracts($request, $query);

        if ($contracts === null) {
            $local = Contract::query()->with('school')->latest();
            if ($request->filled('school_id')) {
                $local->where('school_id', (int) $request->query('school_id'));
            }
            if ($request->filled('status')) {
                $local->where('status', $request->query('status'));
            }
            $contracts = $local->paginate(20)->withQueryString();
        }

        return view('superadmin.contracts.index', compact('contracts', 'schools'));
    }

    public function create(Request $request)
    {
        $schools = School::query()->orderBy('name')->get(['id', 'name', 'code']);
        $selectedSchoolId = $request->query('school_id');
        $activeSubscription = null;

        if ($selectedSchoolId && $this->contracts->isEnabled()) {
            try {
                $result = $this->contracts->schoolSubscription(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $selectedSchoolId,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    $activeSubscription = $result['body']['subscription'] ?? $result['body']['contract'] ?? null;
                }
            } catch (ContractsServiceException $e) {
                Log::warning('Contracts service unavailable for school subscription', ['message' => $e->getMessage()]);
            }
        }

        if ($activeSubscription === null && $selectedSchoolId) {
            $activeSubscription = Contract::query()
                ->where('school_id', (int) $selectedSchoolId)
                ->where('status', Contract::STATUS_ACTIVE)
                ->latest('id')
                ->first();
        }

        return view('superadmin.contracts.create', compact('schools', 'selectedSchoolId', 'activeSubscription'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_id' => ['required', 'integer', 'exists:schools,id'],
            'plan' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:draft,active,suspended,expired'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        if ($this->contracts->isEnabled()) {
            try {
                $result = $this->contracts->createContract(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    $validated,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (in_array(($result['status'] ?? 500), [200, 201], true) && ($result['body']['success'] ?? false)) {
                    $contractId = (int) ($result['body']['contract']['id'] ?? 0);

                    return redirect()
                        ->route('superadmin.contracts.show', $contractId > 0 ? $contractId : 1)
                        ->with('success', 'Contract created successfully.');
                }

                throw ValidationException::withMessages([
                    'school_id' => $result['body']['message'] ?? 'Unable to create contract.',
                ]);
            } catch (ContractsServiceException $e) {
                Log::warning('Contracts service unavailable for store', ['message' => $e->getMessage()]);
            }
        }

        $contract = Contract::query()->create(array_merge($validated, [
            'status' => $validated['status'] ?? Contract::STATUS_DRAFT,
            'type' => $validated['type'] ?? 'subscription',
        ]));

        return redirect()
            ->route('superadmin.contracts.show', $contract->id)
            ->with('success', 'Contract created locally (contracts service unavailable).');
    }

    public function show(Request $request, int $contract)
    {
        $contractModel = $this->fetchContract($request, $contract);
        $school = School::find($contractModel->school_id);

        return view('superadmin.contracts.show', [
            'contract' => $contractModel,
            'school' => $school,
        ]);
    }

    public function update(Request $request, int $contract)
    {
        $validated = $request->validate([
            'plan' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:draft,active,suspended,expired'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        try {
            $result = $this->contracts->updateContract(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $contract,
                $validated,
            );
            $this->syncSuperAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return back()->with('success', 'Contract updated successfully.');
            }
        } catch (ContractsServiceException $e) {
            Log::warning('Contracts service unavailable for update', ['message' => $e->getMessage()]);
        }

        $contractModel = Contract::query()->findOrFail($contract);
        $contractModel->update($validated);

        return back()->with('success', 'Contract updated locally.');
    }

    public function activate(Request $request, int $contract)
    {
        return $this->lifecycleAction($request, $contract, 'activate', 'Contract activated.');
    }

    public function suspend(Request $request, int $contract)
    {
        return $this->lifecycleAction($request, $contract, 'suspend', 'Contract suspended.');
    }

    public function renew(Request $request, int $contract)
    {
        $validated = $request->validate([
            'ends_at' => ['required', 'date', 'after:now'],
            'plan' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $result = $this->contracts->renew(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $contract,
                $validated,
            );
            $this->syncSuperAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return back()->with('success', 'Contract renewed successfully.');
            }
        } catch (ContractsServiceException $e) {
            Log::warning('Contracts service unavailable for renew', ['message' => $e->getMessage()]);
        }

        $contractModel = Contract::query()->findOrFail($contract);
        $contractModel->forceFill([
            'status' => Contract::STATUS_ACTIVE,
            'ends_at' => $validated['ends_at'],
            'plan' => $validated['plan'] ?? $contractModel->plan,
            'starts_at' => $contractModel->starts_at ?? now(),
        ])->save();

        return back()->with('success', 'Contract renewed locally.');
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function fetchContracts(Request $request, array $query = []): ?LengthAwarePaginator
    {
        if (! $this->contracts->isEnabled()) {
            return null;
        }

        try {
            $schoolId = isset($query['school_id']) ? (int) $query['school_id'] : 0;
            $result = $schoolId > 0
                ? $this->contracts->schoolContracts(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    $schoolId,
                    $query,
                )
                : $this->contracts->listContracts(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    $query,
                );
            $this->syncSuperAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $body = $result['body'];
                $meta = $body['meta'] ?? [];
                $items = collect($body['data'] ?? [])->map(function (array $row) {
                    $contract = (new Contract)->newFromBuilder($row);
                    if (! empty($row['school_id'])) {
                        $contract->setRelation('school', School::find($row['school_id']));
                    }

                    return $contract;
                });

                return new LengthAwarePaginator(
                    $items,
                    (int) ($meta['total'] ?? $items->count()),
                    (int) ($meta['per_page'] ?? 20),
                    (int) ($meta['current_page'] ?? 1),
                    ['path' => $request->url(), 'query' => $request->query()],
                );
            }
        } catch (ContractsServiceException $e) {
            Log::warning('Contracts service unavailable for index', ['message' => $e->getMessage()]);
        }

        return null;
    }

    private function fetchContract(Request $request, int $contractId): Contract
    {
        if ($this->contracts->isEnabled()) {
            try {
                $result = $this->contracts->getContract(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    $contractId,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return (new Contract)->newFromBuilder($result['body']['contract'] ?? []);
                }
            } catch (ContractsServiceException $e) {
                Log::warning('Contracts service unavailable for show', ['message' => $e->getMessage()]);
            }
        }

        return Contract::query()->findOrFail($contractId);
    }

    private function lifecycleAction(Request $request, int $contractId, string $action, string $message)
    {
        try {
            $result = $this->contracts->{$action}(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $contractId,
            );
            $this->syncSuperAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return back()->with('success', $message);
            }
        } catch (ContractsServiceException $e) {
            Log::warning("Contracts service unavailable for {$action}", ['message' => $e->getMessage()]);
        }

        $contractModel = Contract::query()->findOrFail($contractId);
        $contractModel->forceFill([
            'status' => $action === 'activate' ? Contract::STATUS_ACTIVE : Contract::STATUS_SUSPENDED,
            'starts_at' => $action === 'activate' ? ($contractModel->starts_at ?? now()) : $contractModel->starts_at,
        ])->save();

        return back()->with('success', $message.' (local fallback).');
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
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
