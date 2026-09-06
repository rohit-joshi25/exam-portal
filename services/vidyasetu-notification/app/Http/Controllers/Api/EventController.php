<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'event' => ['required', 'string', 'max:100'],
            'registration_id' => ['nullable', 'integer'],
            'exam_id' => ['nullable', 'integer'],
            'attempt_id' => ['nullable', 'integer'],
            'ticket_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'school_id' => ['nullable', 'integer'],
            'registration_no' => ['nullable', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'parent_email' => ['nullable', 'email', 'max:255'],
            'is_new_account' => ['nullable', 'boolean'],
            'login_email' => ['nullable', 'email', 'max:255'],
            'temporary_password' => ['nullable', 'string', 'max:255'],
            'login_url' => ['nullable', 'string', 'max:500'],
            'exam_title' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'class' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:100'],
            'exam_type' => ['nullable', 'string', 'max:50'],
            'school_name' => ['nullable', 'string', 'max:255'],
            'school_code' => ['nullable', 'string', 'max:100'],
            'slot_name' => ['nullable', 'string', 'max:255'],
            'slot_time' => ['nullable', 'string', 'max:255'],
            'amount' => ['nullable', 'numeric'],
            'score' => ['nullable', 'numeric'],
            'total_marks' => ['nullable', 'numeric'],
            'pass_marks' => ['nullable', 'numeric'],
            'payment_status' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:50'],
            'action_url' => ['nullable', 'string', 'max:500'],
            'headline' => ['nullable', 'string', 'max:255'],
            'intro' => ['nullable', 'string', 'max:2000'],
            'public_id' => ['nullable', 'string', 'max:100'],
            'ticket_subject' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'string', 'max:50'],
            'occurred_at' => ['nullable', 'string', 'max:64'],
            'otp' => ['nullable', 'string', 'max:20'],
            'role' => ['nullable', 'string', 'max:50'],
            'institution' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'to' => ['nullable', 'email', 'max:255'],
            'recipients' => ['nullable', 'array', 'max:500'],
            'recipients.*.user_id' => ['nullable', 'integer'],
            'recipients.*.email' => ['nullable', 'email', 'max:255'],
            'recipients.*.name' => ['nullable', 'string', 'max:255'],
            'pdf_base64' => ['nullable', 'string'],
            'pdf_filename' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->dispatcher->handleEvent($validated);

        return response()->json([
            'success' => $result['success'],
            'handled' => $result['handled'],
            'channels' => $result['channels'],
            'message' => $result['message'] ?? null,
        ], $result['success'] ? 202 : 502);
    }
}
