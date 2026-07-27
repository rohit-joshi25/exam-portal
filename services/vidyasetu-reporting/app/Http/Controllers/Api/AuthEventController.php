<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthEventController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'event' => ['required', 'string', 'max:100'],
            'actor' => ['required', 'string', 'max:50'],
            'subject_id' => ['nullable', 'integer'],
            'school_id' => ['nullable', 'integer'],
            'method' => ['nullable', 'string', 'max:50'],
            'occurred_at' => ['nullable', 'date'],
            'context' => ['nullable', 'array'],
        ]);

        $context = $validated['context'] ?? [];

        $log = SecurityLog::query()->create([
            'guard' => $validated['actor'],
            'user_id' => $validated['subject_id'] ?? null,
            'event' => $validated['event'],
            'ip_address' => data_get($context, 'ip') ?? $request->ip(),
            'user_agent' => data_get($context, 'user_agent') ?? $request->userAgent(),
            'description' => sprintf(
                'Auth event via %s',
                $validated['method'] ?? 'unknown'
            ),
            'payload' => [
                'school_id' => $validated['school_id'] ?? null,
                'method' => $validated['method'] ?? null,
                'occurred_at' => $validated['occurred_at'] ?? now()->toIso8601String(),
                'context' => $context,
            ],
        ]);

        return response()->json([
            'success' => true,
            'id' => $log->id,
        ], 201);
    }
}
