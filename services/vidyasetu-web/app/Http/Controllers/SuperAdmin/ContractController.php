<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ContractController extends Controller
{
    use CallsSuperAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/contracts', array_filter([
                'school_id' => $request->query('school_id'),
                'status' => $request->query('status'),
                'page' => $request->query('page'),
                'per_page' => 15,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['contracts']) ? 'contracts' : 'data';

            return view('superadmin.contracts.index', [
                'contracts' => $this->paginateFromBody($request, $body, $key),
                'schools' => $this->schoolsOptions($request),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.contracts.index', [
                'contracts' => $this->emptyPaginator($request),
                'schools' => $this->schoolsOptions($request),
            ]);
        }
    }

    public function create(Request $request): View
    {
        return view('superadmin.contracts.create', [
            'schools' => $this->schoolsOptions($request),
            'selectedSchoolId' => $request->integer('school_id') ?: null,
            'activeSubscription' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/contracts', $request->except(['_token']));
            $id = $body['data']['id'] ?? $body['contract']['id'] ?? $body['id'] ?? null;
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($id) {
            return redirect()->route('superadmin.contracts.show', $id)->with('success', 'Contract created.');
        }

        return redirect()->route('superadmin.contracts.index')->with('success', 'Contract created.');
    }

    public function show(Request $request, int $contract): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/contracts/'.$contract);
            $row = $body['data'] ?? $body['contract'] ?? $body;

            return view('superadmin.contracts.show', [
                'contract' => web_object(is_array($row) ? $row : ['id' => $contract]),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('superadmin.contracts.index')->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, int $contract): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/contracts/'.$contract, $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Contract updated.');
    }

    public function activate(Request $request, int $contract): RedirectResponse
    {
        return $this->action($request, $contract, 'activate', 'Contract activated.');
    }

    public function suspend(Request $request, int $contract): RedirectResponse
    {
        return $this->action($request, $contract, 'suspend', 'Contract suspended.');
    }

    public function renew(Request $request, int $contract): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/contracts/'.$contract.'/renew', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Contract renewed.');
    }

    private function action(Request $request, int $contract, string $action, string $success): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/contracts/'.$contract.'/'.$action, $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $success);
    }
}
