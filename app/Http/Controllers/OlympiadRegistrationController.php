<?php

namespace App\Http\Controllers;

use App\Models\AdminPaymentGatewayCredential;
use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Exceptions\RegistrationServiceException;
use App\Services\ExamRegistrationService;
use App\Services\PaymentGatewayService;
use App\Services\Registration\RegistrationServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OlympiadRegistrationController extends Controller
{
    public function __construct(
        protected ExamRegistrationService $registrationService,
        protected PaymentGatewayService $paymentService,
        protected RegistrationServiceClient $registrationClient,
    ) {}

    protected function findExamByToken(string $token): Exam
    {
        return Exam::with(['school', 'schedule'])
            ->where('registration_token', $token)
            ->where(function ($query) {
                $query->where('exam_mode', 'olympiad')
                    ->orWhere('registration_enabled', true);
            })
            ->firstOrFail();
    }

    protected function registrationMeta(Exam $exam): array
    {
        $windowOpen = $this->registrationWindowOpen($exam);
        $canSubmit = $exam->registration_enabled && $windowOpen;

        return compact('windowOpen', 'canSubmit');
    }

    protected function registrationWindowOpen(Exam $exam): bool
    {
        if ($exam->registration_opens_at && now()->lt($exam->registration_opens_at)) {
            return false;
        }

        if ($exam->registration_closes_at && now()->gt($exam->registration_closes_at)) {
            return false;
        }

        return true;
    }

    protected function assertCanSubmitRegistration(Exam $exam): void
    {
        if (!$exam->registration_enabled) {
            abort(403, 'Registration is not available for this olympiad.');
        }

        if ($exam->registration_opens_at && now()->lt($exam->registration_opens_at)) {
            abort(403, 'Registration has not opened yet.');
        }

        if ($exam->registration_closes_at && now()->gt($exam->registration_closes_at)) {
            abort(403, 'Registration is closed for this olympiad.');
        }
    }

    public function show(string $token)
    {
        $exam = $this->findExamByToken($token);
        $resume = $this->resumeRegistration($exam);
        $meta = $this->registrationMeta($exam);

        if ($resume && $resume->isPaid()) {
            return view('olympiad.completed', compact('exam', 'resume') + $meta);
        }

        if ($resume && $resume->canResumePayment()) {
            return redirect()->route('olympiad.preview', $token);
        }

        return view('olympiad.register', [
            'exam' => $exam,
            'registration' => $resume,
            'step' => 1,
        ] + $meta);
    }

    public function checkContact(Request $request, string $token)
    {
        $exam = $this->findExamByToken($token);

        $validated = $request->validate([
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:20',
        ]);

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->checkContact($token, $validated);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    if (! ($result['body']['found'] ?? false)) {
                        return response()->json(['status' => 'new']);
                    }

                    $existing = $this->hydrateRegistration($result['body']['registration'] ?? []);
                    if ($existing->isPaid()) {
                        return response()->json([
                            'status' => 'paid',
                            'message' => 'You are already registered for this olympiad. Your slot details will be sent by email/SMS once assigned.',
                            'registration_no' => $existing->registration_no,
                        ]);
                    }

                    session(['olympiad_resume_' . $exam->id => $existing->resume_token]);

                    return response()->json([
                        'status' => 'resume',
                        'message' => 'Already registered. You can review your details and continue payment.',
                        'redirect' => route('olympiad.preview', $token),
                        'registration' => $this->registrationFormPayload($existing),
                    ]);
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for check contact', ['message' => $e->getMessage()]);
            }
        }

        $existing = $this->registrationService->findExisting(
            $exam,
            $validated['email'] ?? null,
            $validated['phone']
        );

        if (!$existing) {
            return response()->json(['status' => 'new']);
        }

        if ($existing->isPaid()) {
            return response()->json([
                'status' => 'paid',
                'message' => 'You are already registered for this olympiad. Your slot details will be sent by email/SMS once assigned.',
                'registration_no' => $existing->registration_no,
            ]);
        }

        session(['olympiad_resume_' . $exam->id => $existing->resume_token]);

        return response()->json([
            'status' => 'resume',
            'message' => 'Already registered. You can review your details and continue payment.',
            'redirect' => route('olympiad.preview', $token),
            'registration' => $this->registrationFormPayload($existing),
        ]);
    }

    public function saveStep1(Request $request, string $token)
    {
        $exam = $this->findExamByToken($token);
        $this->assertCanSubmitRegistration($exam);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:20',
            'grade' => 'required|string|max:50',
            'school_name' => 'required|string|max:255',
            'city' => 'required|string|max:120',
            'state' => 'required|string|max:120',
            'pincode' => 'nullable|string|max:10',
            'address' => 'required|string|max:500',
            'date_of_birth' => 'required|date|before:today',
            'gender' => 'required|in:male,female,other',
            'parent_name' => 'required|string|max:255',
            'parent_relation' => 'required|in:father,mother,guardian',
            'parent_phone' => 'required|string|max:20',
            'parent_email' => 'nullable|email|max:255',
        ]);

        $existing = $this->registrationService->findExisting($exam, $validated['email'] ?? null, $validated['phone']);
        if ($existing && $existing->isPaid()) {
            return redirect()->route('olympiad.register', $token)
                ->with('info', 'You are already registered for this olympiad.');
        }

        $formData = [
            'date_of_birth' => $validated['date_of_birth'],
            'gender' => $validated['gender'],
            'address' => $validated['address'],
            'pincode' => $validated['pincode'] ?? null,
            'parent_name' => $validated['parent_name'],
            'parent_relation' => $validated['parent_relation'],
            'parent_phone' => $validated['parent_phone'],
            'parent_email' => $validated['parent_email'] ?? null,
        ];

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->olympiadStep1($token, array_merge($validated, [
                    'form_data' => $formData,
                    'resume_token' => session('olympiad_resume_' . $exam->id),
                ]));
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    $registration = $this->hydrateRegistration($result['body']['registration'] ?? []);
                    session(['olympiad_resume_' . $exam->id => $registration->resume_token]);

                    return redirect()->route('olympiad.preview', $token);
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for step1', ['message' => $e->getMessage()]);
            }
        }

        $existing = $this->registrationService->findExisting($exam, $validated['email'] ?? null, $validated['phone']);
        if ($existing && $existing->isPaid()) {
            return redirect()->route('olympiad.register', $token)
                ->with('info', 'You are already registered for this olympiad.');
        }

        $registration = $this->registrationService->saveDetails($exam, array_merge($validated, [
            'form_data' => $formData,
        ]), $existing);

        session(['olympiad_resume_' . $exam->id => $registration->resume_token]);

        return redirect()->route('olympiad.preview', $token);
    }

    public function preview(string $token)
    {
        $exam = $this->findExamByToken($token);
        $registration = $this->resumeRegistration($exam);
        $meta = $this->registrationMeta($exam);

        if (!$registration) {
            return redirect()->route('olympiad.register', $token);
        }

        if ($registration->isPaid()) {
            return view('olympiad.completed', compact('exam', 'registration') + $meta);
        }

        return view('olympiad.preview', compact('exam', 'registration') + $meta);
    }

    public function confirmPreview(Request $request, string $token)
    {
        $exam = $this->findExamByToken($token);
        $this->assertCanSubmitRegistration($exam);
        $registration = $this->resumeRegistration($exam);

        if (!$registration) {
            return redirect()->route('olympiad.register', $token);
        }

        if ($registration->isPaid()) {
            return redirect()->route('olympiad.success', $registration->resume_token);
        }

        $request->validate(['terms' => 'accepted']);

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->confirmPreview($token, [
                    'resume_token' => $registration->resume_token,
                ]);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    $registration = $this->hydrateRegistration($result['body']['registration'] ?? []);
                    session(['olympiad_resume_' . $exam->id => $registration->resume_token]);

                    if (($result['body']['paid'] ?? false) || $registration->isPaid()) {
                        return redirect()->route('olympiad.success', $registration->resume_token);
                    }

                    return redirect()->route('olympiad.payment', $token);
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for confirm preview', ['message' => $e->getMessage()]);
            }
        }

        $this->registrationService->confirmPreview($registration);

        return redirect()->route('olympiad.payment', $token);
    }

    public function payment(string $token)
    {
        $exam = $this->findExamByToken($token);
        $this->assertCanSubmitRegistration($exam);
        $registration = $this->resumeRegistration($exam);

        if (!$registration) {
            return redirect()->route('olympiad.register', $token);
        }

        if ($registration->isPaid()) {
            return redirect()->route('olympiad.success', $registration->resume_token);
        }

        $school = $exam->school;
        $activeGateway = $school?->active_payment_gateway;
        $meta = $this->registrationMeta($exam);

        return view('olympiad.payment', compact('exam', 'registration', 'school', 'activeGateway') + $meta);
    }

    public function createPaymentOrder(Request $request, string $token)
    {
        $exam = $this->findExamByToken($token);
        $this->assertCanSubmitRegistration($exam);
        $registration = $this->resumeRegistration($exam);

        if (!$registration || $registration->isPaid()) {
            return response()->json(['message' => 'Invalid registration state.'], 422);
        }

        $school = $exam->school()->firstOrFail();
        if ((float) $registration->amount > 0 && !$school->active_payment_gateway) {
            return response()->json(['message' => 'Payment gateway is not configured for this organizer.'], 422);
        }

        try {
            $order = $this->paymentService->createOrder($school, $registration);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($order);
    }

    public function verifyPayment(Request $request, string $token)
    {
        $exam = $this->findExamByToken($token);
        $this->assertCanSubmitRegistration($exam);
        $registration = $this->resumeRegistration($exam);

        if (!$registration) {
            return response()->json(['message' => 'Registration not found.'], 404);
        }

        $school = $exam->school()->firstOrFail();
        $gateway = $school->active_payment_gateway;

        $registration = match ($gateway) {
            AdminPaymentGatewayCredential::GATEWAY_RAZORPAY => $this->paymentService->verifyRazorpayPayment($school, $request->all()),
            AdminPaymentGatewayCredential::GATEWAY_CASHFREE => $this->paymentService->verifyCashfreePayment(
                $school,
                $request->input('order_id', $registration->payment_order_id)
            ),
            default => throw new \RuntimeException('Payment verification not implemented for this gateway.'),
        };

        return response()->json([
            'success' => true,
            'redirect' => route('olympiad.success', $registration->resume_token),
        ]);
    }

    public function paymentFailed(Request $request, string $token)
    {
        $exam = $this->findExamByToken($token);
        $registration = $this->resumeRegistration($exam);

        if (!$registration || $registration->isPaid()) {
            return response()->json(['message' => 'Invalid registration state.'], 422);
        }

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->markPaymentFailed($token, [
                    'resume_token' => $registration->resume_token,
                    'reason' => $request->input('reason', 'Payment cancelled or failed'),
                ]);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    return response()->json(['success' => true]);
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for payment failed', ['message' => $e->getMessage()]);
            }
        }

        $this->registrationService->markPaymentFailed(
            $registration,
            $request->input('reason', 'Payment cancelled or failed')
        );

        return response()->json(['success' => true]);
    }

    public function cashfreeReturn(Request $request, string $resumeToken)
    {
        $registration = ExamRegistration::with('exam.school')
            ->where('resume_token', $resumeToken)
            ->firstOrFail();

        $orderId = $request->query('order_id', $registration->payment_order_id);

        try {
            $this->paymentService->verifyCashfreePayment($registration->exam->school, $orderId);

            return redirect()->route('olympiad.success', $registration->resume_token);
        } catch (\Throwable $e) {
            return redirect()
                ->route('olympiad.payment', $registration->exam->registration_token)
                ->with('error', $e->getMessage());
        }
    }

    public function paypalReturn(Request $request, string $resumeToken)
    {
        $registration = ExamRegistration::with('exam.school')
            ->where('resume_token', $resumeToken)
            ->firstOrFail();

        $paypalOrderId = $request->query('token', $registration->payment_order_id);

        if ($request->query('cancel')) {
            $this->registrationService->markPaymentFailed($registration, 'PayPal payment cancelled');

            return redirect()
                ->route('olympiad.payment', $registration->exam->registration_token)
                ->with('error', 'Payment was cancelled.');
        }

        try {
            $this->paymentService->capturePaypalOrder($registration->exam->school, $paypalOrderId);

            return redirect()->route('olympiad.success', $registration->resume_token);
        } catch (\Throwable $e) {
            return redirect()
                ->route('olympiad.payment', $registration->exam->registration_token)
                ->with('error', $e->getMessage());
        }
    }

    public function lookupStatus(Request $request, string $token)
    {
        $exam = $this->findExamByToken($token);

        $validated = $request->validate([
            'registration_no' => 'required|string|max:40',
            'phone' => 'required|string|max:20',
        ]);

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->lookupStatus([
                    'registration_no' => $validated['registration_no'],
                    'phone' => $validated['phone'],
                    'token' => $token,
                ]);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false) && ($result['body']['found'] ?? false)) {
                    $registration = $this->hydrateRegistration($result['body']['registration'] ?? []);

                    return redirect()->route('olympiad.status', $registration->resume_token);
                }
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false) && ! ($result['body']['found'] ?? false)) {
                    return back()->withInput()->with('error', 'No registration found. Please check your registration number and mobile number.');
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for status lookup', ['message' => $e->getMessage()]);
            }
        }

        $registration = $this->registrationService->findByRegistrationNumber(
            $exam,
            $validated['registration_no'],
            $validated['phone']
        );

        if (!$registration) {
            return back()
                ->withInput()
                ->with('error', 'No registration found. Please check your registration number and mobile number.');
        }

        return redirect()->route('olympiad.status', $registration->resume_token);
    }

    public function checkStatusForm()
    {
        return view('olympiad.check-status');
    }

    public function checkStatusLookup(Request $request)
    {
        $validated = $request->validate([
            'registration_no' => 'required|string|max:40',
            'phone' => 'required|string|max:20',
        ]);

        if ($this->registrationClient->isEnabled()) {
            try {
                $result = $this->registrationClient->lookupStatus($validated);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false) && ($result['body']['found'] ?? false)) {
                    $registration = $this->hydrateRegistration($result['body']['registration'] ?? []);

                    return redirect()->route('olympiad.status', $registration->resume_token);
                }
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false) && ! ($result['body']['found'] ?? false)) {
                    return back()->withInput()->with('error', 'No registration found. Please check your registration number and mobile number.');
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for global status lookup', ['message' => $e->getMessage()]);
            }
        }

        $registration = $this->registrationService->findByRegistrationNumberGlobal(
            $validated['registration_no'],
            $validated['phone']
        );

        if (!$registration) {
            return back()
                ->withInput()
                ->with('error', 'No registration found. Please check your registration number and mobile number.');
        }

        return redirect()->route('olympiad.status', $registration->resume_token);
    }

    public function success(string $resumeToken)
    {
        $registration = ExamRegistration::with('exam.school', 'slot', 'user')
            ->where('resume_token', $resumeToken)
            ->firstOrFail();

        return view('olympiad.success', [
            'exam' => $registration->exam,
            'registration' => $registration,
            'newAccount' => (bool) $registration->user?->must_change_password,
        ]);
    }

    public function status(string $resumeToken)
    {
        $registration = ExamRegistration::with('exam', 'slot')
            ->where('resume_token', $resumeToken)
            ->firstOrFail();

        return view('olympiad.status', [
            'registration' => $registration,
            'exam' => $registration->exam,
        ]);
    }

    protected function resumeRegistration(Exam $exam): ?ExamRegistration
    {
        $resumeToken = session('olympiad_resume_' . $exam->id);
        if (!$resumeToken) {
            return null;
        }

        return ExamRegistration::where('exam_id', $exam->id)
            ->where('resume_token', $resumeToken)
            ->first();
    }

    protected function registrationFormPayload(ExamRegistration $registration): array
    {
        return [
            'name' => $registration->name,
            'email' => $registration->email,
            'phone' => $registration->phone,
            'grade' => $registration->grade,
            'school_name' => $registration->school_name,
            'city' => $registration->city,
            'state' => $registration->state,
            'pincode' => $registration->formValue('pincode'),
            'address' => $registration->formValue('address'),
            'date_of_birth' => $registration->formValue('date_of_birth'),
            'gender' => $registration->formValue('gender'),
            'parent_name' => $registration->formValue('parent_name'),
            'parent_relation' => $registration->formValue('parent_relation'),
            'parent_phone' => $registration->formValue('parent_phone'),
            'parent_email' => $registration->formValue('parent_email'),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function hydrateRegistration(array $row): ExamRegistration
    {
        return (new ExamRegistration)->newFromBuilder($row);
    }
}
