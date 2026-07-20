<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContractController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Contract::query()->latest();
        if ($request->filled('school_id')) {
            $query->where('school_id', (int) $request->input('school_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));
        $rows = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $rows->items(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
                'total' => $rows->total(),
            ],
        ]);
    }

    public function schoolContracts(Request $request, int $school): JsonResponse
    {
        $request->merge(['school_id' => $school]);

        return $this->index($request);
    }

    public function schoolSubscription(int $school): JsonResponse
    {
        $active = Contract::query()
            ->where('school_id', $school)
            ->where('status', Contract::STATUS_ACTIVE)
            ->orderByDesc('ends_at')
            ->first();

        return response()->json([
            'success' => true,
            'subscription' => $active,
        ]);
    }

    public function show(Contract $contract): JsonResponse
    {
        return response()->json([
            'success' => true,
            'contract' => $contract,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateContract($request);
        $contract = Contract::query()->create([
            ...$validated,
            'status' => $validated['status'] ?? Contract::STATUS_DRAFT,
        ]);

        return response()->json([
            'success' => true,
            'contract' => $contract,
        ], 201);
    }

    public function update(Request $request, Contract $contract): JsonResponse
    {
        $validated = $this->validateContract($request, false);
        $contract->forceFill($validated)->save();

        return response()->json([
            'success' => true,
            'contract' => $contract->fresh(),
        ]);
    }

    public function activate(Contract $contract): JsonResponse
    {
        $contract->forceFill([
            'status' => Contract::STATUS_ACTIVE,
            'starts_at' => $contract->starts_at ?? now(),
        ])->save();

        return response()->json(['success' => true, 'contract' => $contract->fresh()]);
    }

    public function suspend(Contract $contract): JsonResponse
    {
        $contract->forceFill(['status' => Contract::STATUS_SUSPENDED])->save();

        return response()->json(['success' => true, 'contract' => $contract->fresh()]);
    }

    public function renew(Request $request, Contract $contract): JsonResponse
    {
        $validated = $request->validate([
            'ends_at' => ['required', 'date', 'after:now'],
            'plan' => ['nullable', 'string', 'max:100'],
        ]);

        $contract->forceFill([
            'status' => Contract::STATUS_ACTIVE,
            'ends_at' => $validated['ends_at'],
            'plan' => $validated['plan'] ?? $contract->plan,
        ])->save();

        return response()->json(['success' => true, 'contract' => $contract->fresh()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateContract(Request $request, bool $creating = true): array
    {
        return $request->validate([
            'school_id' => [$creating ? 'required' : 'sometimes', 'integer', 'min:1'],
            'plan' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:draft,active,suspended,expired'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'meta' => ['nullable', 'array'],
        ]);
    }
}
