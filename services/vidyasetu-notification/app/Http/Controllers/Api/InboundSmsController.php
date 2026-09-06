<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InboundSmsController extends Controller
{
    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:1000'],
            'context' => ['nullable', 'array'],
        ]);

        $result = $this->dispatcher->sendSms(
            $validated['to'],
            $validated['message'],
            is_array($validated['context'] ?? null) ? $validated['context'] : [],
        );

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'] ?? null,
        ], $result['success'] ? 202 : 502);
    }
}
