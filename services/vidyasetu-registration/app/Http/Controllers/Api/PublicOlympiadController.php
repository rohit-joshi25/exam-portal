<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Services\ExamRegistrationService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicOlympiadController extends Controller
{
    public function __construct(
        private readonly ExamRegistrationService $registrations,
        private readonly PaymentGatewayService $payments,
    ) {}

    public function show(string $token): JsonResponse
    {
        $exam = $this->examByToken($token);

        return response()->json([
            'success' => true,
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'class' => $exam->class,
                'subject' => $exam->subject,
                'registration_token' => $exam->registration_token,
                'registration_fee' => $exam->registration_fee,
                'registration_enabled' => $exam->registration_enabled,
                'registration_opens_at' => $exam->registration_opens_at,
                'registration_closes_at' => $exam->registration_closes_at,
                'registration_open' => $exam->registrationIsOpen(),
                'school' => $exam->school ? [
                    'id' => $exam->school->id,
                    'name' => $exam->school->name,
                    'active_payment_gateway' => $exam->school->active_payment_gateway,
                ] : null,
            ],
        ]);
    }

    public function checkContact(Request $request, string $token): JsonResponse
    {
        $exam = $this->examByToken($token);
        $validated = $request->validate([
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $existing = $this->registrations->findExisting(
            $exam,
            $validated['email'] ?? null,
            $validated['phone'] ?? null,
        );

        return response()->json([
            'success' => true,
            'found' => $existing !== null,
            'registration' => $existing,
        ]);
    }

    public function saveStep1(Request $request, string $token): JsonResponse
    {
        $exam = $this->examByToken($token);
        abort_unless($exam->registrationIsOpen(), 422, 'Registration is closed.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'grade' => ['nullable', 'string', 'max:50'],
            'school_name' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'form_data' => ['nullable', 'array'],
            'resume_token' => ['nullable', 'uuid'],
        ]);

        $existing = null;
        if (! empty($validated['resume_token'])) {
            $existing = ExamRegistration::query()
                ->where('exam_id', $exam->id)
                ->where('resume_token', $validated['resume_token'])
                ->first();
        }

        $registration = $this->registrations->saveDetails($exam, $validated, $existing);

        return response()->json([
            'success' => true,
            'registration' => $registration,
        ]);
    }

    public function confirmPreview(Request $request, string $token): JsonResponse
    {
        $exam = $this->examByToken($token);
        $validated = $request->validate([
            'resume_token' => ['required', 'uuid'],
        ]);

        $registration = ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->where('resume_token', $validated['resume_token'])
            ->firstOrFail();

        if ($registration->isPaid()) {
            return response()->json(['success' => true, 'registration' => $registration]);
        }

        // Zero-fee: auto-complete payment
        if ((float) $exam->registration_fee <= 0) {
            $registration = $this->registrations->confirmPreview($registration);
            $registration = $this->registrations->markPaid($registration, 'free', null, null);

            return response()->json(['success' => true, 'registration' => $registration, 'paid' => true]);
        }

        $registration = $this->registrations->confirmPreview($registration);

        return response()->json(['success' => true, 'registration' => $registration, 'paid' => false]);
    }

    public function resume(string $resumeToken): JsonResponse
    {
        $registration = ExamRegistration::query()
            ->with(['exam.school', 'slot', 'user'])
            ->where('resume_token', $resumeToken)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'registration' => $registration,
            'exam' => $registration->exam ? [
                'id' => $registration->exam->id,
                'title' => $registration->exam->title,
                'class' => $registration->exam->class,
                'subject' => $registration->exam->subject,
                'registration_token' => $registration->exam->registration_token,
                'registration_fee' => $registration->exam->registration_fee,
                'registration_enabled' => $registration->exam->registration_enabled,
                'registration_opens_at' => $registration->exam->registration_opens_at,
                'registration_closes_at' => $registration->exam->registration_closes_at,
                'registration_open' => $registration->exam->registrationIsOpen(),
                'school' => $registration->exam->school ? [
                    'id' => $registration->exam->school->id,
                    'name' => $registration->exam->school->name,
                    'active_payment_gateway' => $registration->exam->school->active_payment_gateway,
                ] : null,
            ] : null,
            'new_account' => (bool) ($registration->user?->must_change_password),
        ]);
    }

    public function lookupStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'registration_no' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:20'],
            'token' => ['nullable', 'string'],
        ]);

        if (! empty($validated['token'])) {
            $exam = $this->examByToken($validated['token']);
            $registration = $this->registrations->findByRegistrationNumber(
                $exam,
                $validated['registration_no'],
                $validated['phone'],
            );
        } else {
            $registration = $this->registrations->findByRegistrationNumberGlobal(
                $validated['registration_no'],
                $validated['phone'],
            );
        }

        return response()->json([
            'success' => true,
            'found' => $registration !== null,
            'registration' => $registration?->load(['exam', 'slot']),
        ]);
    }

    public function markPaymentFailed(Request $request, string $token): JsonResponse
    {
        $exam = $this->examByToken($token);
        $validated = $request->validate([
            'resume_token' => ['required', 'uuid'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $registration = ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->where('resume_token', $validated['resume_token'])
            ->firstOrFail();

        $registration = $this->registrations->markPaymentFailed($registration, $validated['reason'] ?? null);

        return response()->json(['success' => true, 'registration' => $registration]);
    }

    public function markPaymentPaid(Request $request, string $token): JsonResponse
    {
        $exam = $this->examByToken($token);
        $validated = $request->validate([
            'resume_token' => ['required', 'uuid'],
            'gateway' => ['required', 'string', 'max:50'],
            'order_id' => ['nullable', 'string', 'max:191'],
            'transaction_id' => ['nullable', 'string', 'max:191'],
        ]);

        $registration = ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->where('resume_token', $validated['resume_token'])
            ->firstOrFail();

        if (! $registration->isPaid()) {
            $registration = $this->registrations->markPaid(
                $registration,
                $validated['gateway'],
                $validated['order_id'] ?? null,
                $validated['transaction_id'] ?? null,
            );
        }

        return response()->json(['success' => true, 'registration' => $registration->fresh()]);
    }

    public function createPaymentOrder(Request $request, string $token): JsonResponse
    {
        $exam = $this->examByToken($token);
        abort_unless($exam->registrationIsOpen(), 422, 'Registration is closed.');

        $validated = $request->validate([
            'resume_token' => ['required', 'uuid'],
            'return_base_url' => ['required', 'url'],
        ]);

        $registration = ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->where('resume_token', $validated['resume_token'])
            ->firstOrFail();

        if ($registration->isPaid()) {
            return response()->json(['message' => 'Invalid registration state.'], 422);
        }

        $school = $exam->school;
        if (! $school) {
            return response()->json(['message' => 'Organizer school not found.'], 422);
        }

        if ((float) $registration->amount > 0 && ! $school->active_payment_gateway) {
            return response()->json(['message' => 'Payment gateway is not configured for this organizer.'], 422);
        }

        try {
            $order = $this->payments->createOrder($school, $registration, $validated['return_base_url']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($order);
    }

    public function verifyPayment(Request $request, string $token): JsonResponse
    {
        $exam = $this->examByToken($token);
        $validated = $request->validate([
            'resume_token' => ['required', 'uuid'],
        ]);

        $registration = ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->where('resume_token', $validated['resume_token'])
            ->firstOrFail();

        $school = $exam->school;
        if (! $school) {
            return response()->json(['message' => 'Organizer school not found.'], 422);
        }

        $gateway = $school->active_payment_gateway;

        try {
            $registration = match ($gateway) {
                'razorpay' => $this->payments->verifyRazorpayPayment($school, $request->all()),
                'cashfree' => $this->payments->verifyCashfreePayment(
                    $school,
                    (string) $request->input('order_id', $registration->payment_order_id)
                ),
                default => throw new \RuntimeException('Payment verification not implemented for this gateway.'),
            };
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'resume_token' => $registration->resume_token,
        ]);
    }

    public function verifyCashfreeByResume(Request $request, string $resumeToken): JsonResponse
    {
        $registration = ExamRegistration::query()
            ->with('exam.school')
            ->where('resume_token', $resumeToken)
            ->firstOrFail();

        $school = $registration->exam?->school;
        if (! $school) {
            return response()->json(['message' => 'Organizer school not found.'], 422);
        }

        $orderId = (string) ($request->input('order_id') ?: $request->query('order_id', $registration->payment_order_id));

        try {
            $registration = $this->payments->verifyCashfreePayment($school, $orderId);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'registration_token' => $registration->exam?->registration_token,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'resume_token' => $registration->resume_token,
            'registration_token' => $registration->exam?->registration_token,
        ]);
    }

    public function capturePaypalByResume(Request $request, string $resumeToken): JsonResponse
    {
        $registration = ExamRegistration::query()
            ->with('exam.school')
            ->where('resume_token', $resumeToken)
            ->firstOrFail();

        $school = $registration->exam?->school;
        if (! $school) {
            return response()->json(['message' => 'Organizer school not found.'], 422);
        }

        if ($request->boolean('cancel') || $request->query('cancel') || $request->input('cancel')) {
            $this->registrations->markPaymentFailed($registration, 'PayPal payment cancelled');

            return response()->json([
                'success' => false,
                'cancelled' => true,
                'registration_token' => $registration->exam?->registration_token,
                'message' => 'Payment was cancelled.',
            ]);
        }

        $paypalOrderId = (string) ($request->input('token') ?: $request->query('token', $registration->payment_order_id));

        try {
            $registration = $this->payments->capturePaypalOrder($school, $paypalOrderId);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'registration_token' => $registration->exam?->registration_token,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'resume_token' => $registration->resume_token,
        ]);
    }

    private function examByToken(string $token): Exam
    {
        return Exam::query()
            ->with('school')
            ->where('registration_token', $token)
            ->where(function ($q) {
                $q->where('exam_mode', 'olympiad')->orWhere('registration_enabled', true);
            })
            ->firstOrFail();
    }
}
