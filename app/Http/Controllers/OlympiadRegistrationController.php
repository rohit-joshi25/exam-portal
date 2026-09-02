<?php

namespace App\Http\Controllers;

use App\Exceptions\RegistrationServiceException;
use App\Models\AdminPaymentGatewayCredential;
use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Services\ExamRegistrationService;
use App\Services\PaymentGatewayService;
use App\Services\Registration\RegistrationServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OlympiadRegistrationController extends Controller
{
    public function __construct(
        protected ExamRegistrationService $registrationService,
        protected PaymentGatewayService $paymentService,
        protected RegistrationServiceClient $registrationApi,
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

        if ($this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->checkContact($token, $validated);
                if (($result['status'] ?? 500) === 200) {
                    $existing = $result['body']['found'] ?? false
                        ? $this->registrationFromPayload($result['body']['registration'] ?? null)
                        : null;

                    if (! $existing) {
                        return response()->json(['status' => 'new']);
                    }

                    if ($existing->isPaid()) {
                        return response()->json([
                            'status' => 'paid',
                            'message' => 'You are already registered for this olympiad. Your slot details will be sent by email/SMS once assigned.',
                            'registration_no' => $existing->registration_no,
                        ]);
                    }

                    session(['olympiad_resume_'.$exam->id => $existing->resume_token]);

                    return response()->json([
                        'status' => 'resume',
                        'message' => 'Already registered. You can review your details and continue payment.',
                        'redirect' => route('olympiad.preview', $token),
                        'registration' => $this->registrationFormPayload($existing),
                    ]);
                }

                Log::warning('Registration checkContact micro failed, falling back', ['status' => $result['status'] ?? null]);
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for checkContact', ['message' => $e->getMessage()]);
            }
        }

        $existing = $this->registrationService->findExisting(
            $exam,
            $validated['email'] ?? null,
            $validated['phone']
        );

        if (! $existing) {
            return response()->json(['status' => 'new']);
        }

        if ($existing->isPaid()) {
            return response()->json([
                'status' => 'paid',
                'message' => 'You are already registered for this olympiad. Your slot details will be sent by email/SMS once assigned.',
                'registration_no' => $existing->registration_no,
            ]);
        }

        session(['olympiad_resume_'.$exam->id => $existing->resume_token]);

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

        $request->merge([
            'institution_name' => $request->input('institution_name') ?: $request->input('school_name'),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'grade' => 'required|string|max:50',
            'institution_name' => 'required|string|max:255',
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
        $validated['school_name'] = $validated['institution_name'];

        $existing = $this->registrationService->findExisting($exam, $validated['email'], $validated['phone']);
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

        if ($this->registrationApi->isEnabled()) {
            try {
                $payload = array_merge($validated, [
                    'form_data' => $formData,
                    'resume_token' => $existing?->resume_token ?? session('olympiad_resume_'.$exam->id),
                ]);
                $result = $this->registrationApi->saveStep1($token, $payload);
                if (in_array($result['status'] ?? 500, [200, 201], true) && ($result['body']['success'] ?? false)) {
                    $registration = $this->registrationFromPayload($result['body']['registration'] ?? null)
                        ?? $this->registrationService->findExisting($exam, $validated['email'], $validated['phone']);
                    if ($registration) {
                        session(['olympiad_resume_'.$exam->id => $registration->resume_token]);

                        return redirect()->route('olympiad.preview', $token);
                    }
                }
                if (($result['status'] ?? 0) === 422) {
                    return redirect()->route('olympiad.register', $token)
                        ->withInput()
                        ->with('error', $result['body']['message'] ?? 'Unable to save registration.');
                }
                Log::warning('Registration step1 micro failed, falling back', ['status' => $result['status'] ?? null]);
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for step1', ['message' => $e->getMessage()]);
            }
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

        if ($this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->confirmPreview($token, [
                    'resume_token' => $registration->resume_token,
                ]);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    if (! empty($result['body']['paid'])) {
                        return redirect()->route('olympiad.success', $registration->resume_token);
                    }

                    return redirect()->route('olympiad.payment', $token);
                }
                if (($result['status'] ?? 0) === 422) {
                    return redirect()->route('olympiad.preview', $token)
                        ->with('error', $result['body']['message'] ?? 'Unable to confirm registration.');
                }
                Log::warning('Registration confirmPreview micro failed, falling back', ['status' => $result['status'] ?? null]);
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration service unavailable for confirmPreview', ['message' => $e->getMessage()]);
            }
        }

        $this->registrationService->confirmPreview($registration);

        $school = $exam->school;
        $bypass = config('services.registration.payment_bypass') && ! $school?->active_payment_gateway;
        if ((float) $exam->registration_fee <= 0 || $bypass) {
            $this->registrationService->markPaid(
                $registration,
                (float) $exam->registration_fee <= 0 ? 'free' : 'bypass',
                null,
                ((float) $exam->registration_fee <= 0 ? 'FREE-' : 'BYPASS-') . strtoupper(Str::random(8))
            );

            return redirect()->route('olympiad.success', $registration->resume_token);
        }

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
        $paymentBypass = (bool) config('services.registration.payment_bypass') && ! $activeGateway;
        $meta = $this->registrationMeta($exam);

        return view('olympiad.payment', compact('exam', 'registration', 'school', 'activeGateway', 'paymentBypass') + $meta);
    }

    public function createPaymentOrder(Request $request, string $token)
    {
        $exam = $this->findExamByToken($token);
        $this->assertCanSubmitRegistration($exam);
        $registration = $this->resumeRegistration($exam);

        if (!$registration || $registration->isPaid()) {
            return response()->json(['message' => 'Invalid registration state.'], 422);
        }

        if ($this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->createPaymentOrder($token, [
                    'resume_token' => $registration->resume_token,
                    'return_base_url' => rtrim((string) config('app.url'), '/'),
                ]);
                if (($result['status'] ?? 500) === 200) {
                    return response()->json($result['body']);
                }

                return response()->json([
                    'message' => $result['body']['message'] ?? 'Unable to create payment order.',
                ], $result['status'] ?? 422);
            } catch (RegistrationServiceException $e) {
                return response()->json(['message' => $e->getMessage()], 503);
            }
        }

        $school = $exam->school()->firstOrFail();
        if ((float) $registration->amount > 0
            && ! $school->active_payment_gateway
            && ! config('services.registration.payment_bypass')) {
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

        if ($this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->verifyPayment($token, array_merge($request->all(), [
                    'resume_token' => $registration->resume_token,
                ]));
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $resume = $result['body']['resume_token'] ?? $registration->resume_token;

                    return response()->json([
                        'success' => true,
                        'redirect' => route('olympiad.success', $resume),
                    ]);
                }

                return response()->json([
                    'message' => $result['body']['message'] ?? 'Payment verification failed.',
                ], $result['status'] ?? 422);
            } catch (RegistrationServiceException $e) {
                return response()->json(['message' => $e->getMessage()], 503);
            }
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

        if ($this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->markPaymentFailed($token, [
                    'resume_token' => $registration->resume_token,
                    'reason' => $request->input('reason', 'Payment cancelled or failed'),
                ]);
                if (($result['status'] ?? 500) === 200) {
                    return response()->json(['success' => true]);
                }

                return response()->json([
                    'message' => $result['body']['message'] ?? 'Unable to mark payment failed.',
                ], $result['status'] ?? 422);
            } catch (RegistrationServiceException $e) {
                return response()->json(['message' => $e->getMessage()], 503);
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
        if ($this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->verifyCashfreeByResume($resumeToken, [
                    'order_id' => $request->query('order_id'),
                ]);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return redirect()->route('olympiad.success', $result['body']['resume_token'] ?? $resumeToken);
                }

                $registration = ExamRegistration::with('exam')->where('resume_token', $resumeToken)->first();

                return redirect()
                    ->route('olympiad.payment', $regToken ?: $registration?->exam?->registration_token)
                    ->with('error', $result['body']['message'] ?? 'Cashfree verification failed.');
            } catch (RegistrationServiceException|\Throwable $e) {
                $registration = ExamRegistration::with('exam')->where('resume_token', $resumeToken)->first();

                return redirect()
                    ->route('olympiad.payment', $registration?->exam?->registration_token)
                    ->with('error', $e->getMessage());
            }
        }

        $registration = ExamRegistration::with('exam.institution')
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
        if ($this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->capturePaypalByResume($resumeToken, [
                    'token' => $request->query('token'),
                    'cancel' => $request->boolean('cancel') || $request->query('cancel'),
                ]);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return redirect()->route('olympiad.success', $result['body']['resume_token'] ?? $resumeToken);
                }

                $regToken = $result['body']['registration_token'] ?? null;
                $registration = ExamRegistration::with('exam')->where('resume_token', $resumeToken)->first();

                return redirect()
                    ->route('olympiad.payment', $regToken ?: $registration?->exam?->registration_token)
                    ->with('error', $result['body']['message'] ?? 'PayPal capture failed.');
            } catch (RegistrationServiceException|\Throwable $e) {
                $registration = ExamRegistration::with('exam')->where('resume_token', $resumeToken)->first();

                return redirect()
                    ->route('olympiad.payment', $registration?->exam?->registration_token)
                    ->with('error', $e->getMessage());
            }
        }

        $registration = ExamRegistration::with('exam.institution')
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

        if ($this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->lookupStatus(array_merge($validated, ['token' => $token]));
                if (($result['status'] ?? 500) === 200 && ($result['body']['found'] ?? false)) {
                    $registration = $this->registrationFromPayload($result['body']['registration'] ?? null);
                    if ($registration?->resume_token) {
                        return redirect()->route('olympiad.status', $registration->resume_token);
                    }
                }
                if (($result['status'] ?? 500) === 200) {
                    return back()
                        ->withInput()
                        ->with('error', 'No registration found. Please check your registration number and mobile number.');
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration lookupStatus unavailable', ['message' => $e->getMessage()]);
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

    public function checkStatusLookup(Request $request)
    {
        $validated = $request->validate([
            'registration_no' => 'required|string|max:40',
            'phone' => 'required|string|max:20',
        ]);

        if ($this->registrationApi->isEnabled()) {
            try {
                $result = $this->registrationApi->lookupStatus($validated);
                if (($result['status'] ?? 500) === 200 && ($result['body']['found'] ?? false)) {
                    $registration = $this->registrationFromPayload($result['body']['registration'] ?? null);
                    if ($registration?->resume_token) {
                        return redirect()->route('olympiad.status', $registration->resume_token);
                    }
                }
                if (($result['status'] ?? 500) === 200) {
                    return back()
                        ->withInput()
                        ->with('error', 'No registration found. Please check your registration number and mobile number.');
                }
            } catch (RegistrationServiceException $e) {
                Log::warning('Registration global lookup unavailable', ['message' => $e->getMessage()]);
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

    public function checkStatusForm()
    {
        return view('olympiad.check-status');
    }

    public function success(string $resumeToken)
    {
        $registration = ExamRegistration::with('exam.institution', 'slot', 'user')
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

    /**
     * Hydrate a local Eloquent row from micro JSON (shared DB) when possible.
     */
    protected function registrationFromPayload(mixed $payload): ?ExamRegistration
    {
        if (! is_array($payload)) {
            return null;
        }

        $id = (int) ($payload['id'] ?? 0);
        $resume = (string) ($payload['resume_token'] ?? '');

        if ($id > 0) {
            $row = ExamRegistration::query()->find($id);
            if ($row) {
                return $row;
            }
        }

        if ($resume !== '') {
            return ExamRegistration::query()->where('resume_token', $resume)->first();
        }

        return null;
    }

    protected function registrationFormPayload(ExamRegistration $registration): array
    {
        return [
            'name' => $registration->name,
            'email' => $registration->email,
            'phone' => $registration->phone,
            'grade' => $registration->grade,
            'school_name' => $registration->school_name,
            'institution_name' => $registration->school_name,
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
}
