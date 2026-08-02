<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OutboundNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DispatchController extends Controller
{
    public function __construct(
        private readonly OutboundNotificationService $outbound,
    ) {}

    public function createInApp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notifiable_id' => ['required', 'integer', 'min:1'],
            'notifiable_type' => ['required', 'string', 'max:191'],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['nullable', 'string'],
            'type' => ['nullable', 'string', 'max:100'],
            'data' => ['nullable', 'array'],
        ]);

        $notification = $this->outbound->createInApp(
            (int) $validated['notifiable_id'],
            $validated['notifiable_type'],
            $validated['title'],
            $validated['message'] ?? null,
            $validated['type'] ?? null,
            $validated['data'] ?? [],
        );

        return response()->json([
            'success' => true,
            'notification' => $notification,
        ], 201);
    }

    public function email(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'context' => ['nullable', 'array'],
        ]);

        $ok = $this->outbound->sendEmail(
            $validated['to'],
            $validated['subject'],
            $validated['body'],
            $validated['context'] ?? [],
        );

        return response()->json([
            'success' => $ok,
            'message' => $ok ? 'Email accepted.' : 'Email failed.',
        ], $ok ? 202 : 502);
    }

    public function sms(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'string', 'max:32'],
            'message' => ['required', 'string', 'max:1000'],
            'context' => ['nullable', 'array'],
        ]);

        $ok = $this->outbound->sendSms(
            $validated['to'],
            $validated['message'],
            $validated['context'] ?? [],
        );

        return response()->json([
            'success' => $ok,
            'message' => $ok ? 'SMS accepted.' : 'SMS failed.',
        ], $ok ? 202 : 502);
    }
}
