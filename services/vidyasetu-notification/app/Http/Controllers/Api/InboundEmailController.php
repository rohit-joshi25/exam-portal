<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InboundEmailController extends Controller
{
    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'context' => ['nullable', 'array'],
        ]);

        $result = $this->dispatcher->sendEmail(
            $validated['to'],
            $validated['subject'],
            $validated['body'],
            is_array($validated['context'] ?? null) ? $validated['context'] : [],
        );

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'] ?? null,
        ], $result['success'] ? 202 : 502);
    }
}
