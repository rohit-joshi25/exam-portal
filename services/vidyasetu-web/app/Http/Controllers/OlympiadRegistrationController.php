<?php

namespace App\Http\Controllers;

use App\Services\RegistrationClient;
use App\Support\OlympiadRegistration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use stdClass;

class OlympiadRegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationClient $registration,
    ) {}

    public function show(string $token): View|RedirectResponse
    {
        $exam = $this->loadExam($token);
        $meta = $this->registrationMeta($exam);
        $resume = $this->resumeFromSession((int) $exam->id);

        if ($resume && $resume->isPaid()) {
            return view('olympiad.completed', [
                'exam' => $exam,
                'resume' => $resume,
            ] + $meta);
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

    public function checkContact(Request $request, string $token): JsonResponse
    {
        $exam = $this->loadExam($token);
        $validated = $request->validate([
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:20',
        ]);

        try {
            $result = $this->registration->checkContact($token, $validated);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            return response()->json([
                'message' => $result['body']['message'] ?? 'Registration service is unavailable.',
            ], (int) ($result['status'] ?? 503));
        }

        if (! ($result['body']['found'] ?? false)) {
            return response()->json(['status' => 'new']);
        }

        $existing = OlympiadRegistration::from($result['body']['registration'] ?? []);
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

    public function saveStep1(Request $request, string $token): RedirectResponse
    {
        $exam = $this->loadExam($token);
        $this->assertCanSubmit($exam);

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

        try {
            $result = $this->registration->step1($token, array_merge($validated, [
                'form_data' => $formData,
                'resume_token' => session('olympiad_resume_'.$exam->id),
            ]));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->withInput()->with('error', $result['body']['message'] ?? 'Registration service is unavailable.');
        }

        $registration = OlympiadRegistration::from($result['body']['registration'] ?? []);
        if (! $registration) {
            return back()->withInput()->with('error', 'Unable to save registration.');
        }

        session(['olympiad_resume_'.$exam->id => $registration->resume_token]);

        return redirect()->route('olympiad.preview', $token);
    }

    public function preview(string $token): View|RedirectResponse
    {
        $exam = $this->loadExam($token);
        $registration = $this->resumeFromSession((int) $exam->id);
        $meta = $this->registrationMeta($exam);

        if (! $registration) {
            return redirect()->route('olympiad.register', $token);
        }

        if ($registration->isPaid()) {
            return view('olympiad.completed', [
                'exam' => $exam,
                'resume' => $registration,
            ] + $meta);
        }

        return view('olympiad.preview', compact('exam', 'registration') + $meta);
    }

    public function confirmPreview(Request $request, string $token): RedirectResponse
    {
        $exam = $this->loadExam($token);
        $this->assertCanSubmit($exam);
        $registration = $this->resumeFromSession((int) $exam->id);

        if (! $registration) {
            return redirect()->route('olympiad.register', $token);
        }

        if ($registration->isPaid()) {
            return redirect()->route('olympiad.success', $registration->resume_token);
        }

        $request->validate(['terms' => 'accepted']);

        try {
            $result = $this->registration->confirmPreview($token, [
                'resume_token' => $registration->resume_token,
            ]);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->with('error', $result['body']['message'] ?? 'Unable to continue payment.');
        }

        $registration = OlympiadRegistration::from($result['body']['registration'] ?? []);
        if (! $registration) {
            return back()->with('error', 'Unable to continue payment.');
        }

        session(['olympiad_resume_'.$exam->id => $registration->resume_token]);

        if (($result['body']['paid'] ?? false) || $registration->isPaid()) {
            return redirect()->route('olympiad.success', $registration->resume_token);
        }

        return redirect()->route('olympiad.payment', $token);
    }

    public function payment(string $token): View|RedirectResponse
    {
        $exam = $this->loadExam($token);
        $this->assertCanSubmit($exam);
        $registration = $this->resumeFromSession((int) $exam->id);

        if (! $registration) {
            return redirect()->route('olympiad.register', $token);
        }

        if ($registration->isPaid()) {
            return redirect()->route('olympiad.success', $registration->resume_token);
        }

        $school = $exam->school ?? null;
        $activeGateway = $school->active_payment_gateway ?? null;
        $meta = $this->registrationMeta($exam);

        return view('olympiad.payment', compact('exam', 'registration', 'school', 'activeGateway') + $meta);
    }

    public function createPaymentOrder(Request $request, string $token): JsonResponse
    {
        $exam = $this->loadExam($token);
        $this->assertCanSubmit($exam);
        $registration = $this->resumeFromSession((int) $exam->id);

        if (! $registration || $registration->isPaid()) {
            return response()->json(['message' => 'Invalid registration state.'], 422);
        }

        try {
            $result = $this->registration->createPaymentOrder($token, [
                'resume_token' => $registration->resume_token,
                'return_base_url' => rtrim((string) config('app.url'), '/'),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        if (($result['status'] ?? 0) >= 400) {
            return response()->json([
                'message' => $result['body']['message'] ?? 'Unable to start payment.',
            ], (int) ($result['status'] ?? 422));
        }

        return response()->json($result['body']);
    }

    public function verifyPayment(Request $request, string $token): JsonResponse
    {
        $exam = $this->loadExam($token);
        $this->assertCanSubmit($exam);
        $registration = $this->resumeFromSession((int) $exam->id);

        if (! $registration) {
            return response()->json(['message' => 'Registration not found.'], 404);
        }

        try {
            $result = $this->registration->verifyPayment($token, array_merge($request->all(), [
                'resume_token' => $registration->resume_token,
            ]));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        if (($result['status'] ?? 0) >= 400 || ! ($result['body']['success'] ?? false)) {
            return response()->json([
                'message' => $result['body']['message'] ?? 'Payment verification failed.',
            ], (int) ($result['status'] ?? 422));
        }

        $resumeToken = $result['body']['resume_token'] ?? $registration->resume_token;

        return response()->json([
            'success' => true,
            'redirect' => route('olympiad.success', $resumeToken),
        ]);
    }

    public function paymentFailed(Request $request, string $token): JsonResponse
    {
        $exam = $this->loadExam($token);
        $registration = $this->resumeFromSession((int) $exam->id);

        if (! $registration || $registration->isPaid()) {
            return response()->json(['message' => 'Invalid registration state.'], 422);
        }

        try {
            $result = $this->registration->markPaymentFailed($token, [
                'resume_token' => $registration->resume_token,
                'reason' => $request->input('reason', 'Payment cancelled or failed'),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            return response()->json([
                'message' => $result['body']['message'] ?? 'Unable to update payment state.',
            ], (int) ($result['status'] ?? 503));
        }

        return response()->json(['success' => true]);
    }

    public function cashfreeReturn(Request $request, string $resumeToken): RedirectResponse
    {
        try {
            $result = $this->registration->verifyCashfree($resumeToken, [
                'order_id' => $request->query('order_id'),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('olympiad.status.check')->with('error', $e->getMessage());
        }

        if (($result['status'] ?? 0) >= 400 || ! ($result['body']['success'] ?? false)) {
            $token = $result['body']['registration_token'] ?? null;
            if ($token) {
                return redirect()->route('olympiad.payment', $token)
                    ->with('error', $result['body']['message'] ?? 'Payment verification failed.');
            }

            return redirect()->route('olympiad.status.check')
                ->with('error', $result['body']['message'] ?? 'Payment verification failed.');
        }

        return redirect()->route('olympiad.success', $result['body']['resume_token'] ?? $resumeToken);
    }

    public function paypalReturn(Request $request, string $resumeToken): RedirectResponse
    {
        try {
            $result = $this->registration->capturePaypal($resumeToken, $request->query());
        } catch (RuntimeException $e) {
            return redirect()->route('olympiad.status.check')->with('error', $e->getMessage());
        }

        if ($result['body']['cancelled'] ?? false) {
            $token = $result['body']['registration_token'] ?? null;
            if ($token) {
                return redirect()->route('olympiad.payment', $token)->with('error', 'Payment was cancelled.');
            }

            return redirect()->route('olympiad.status.check')->with('error', 'Payment was cancelled.');
        }

        if (($result['status'] ?? 0) >= 400 || ! ($result['body']['success'] ?? false)) {
            $token = $result['body']['registration_token'] ?? null;
            if ($token) {
                return redirect()->route('olympiad.payment', $token)
                    ->with('error', $result['body']['message'] ?? 'PayPal capture failed.');
            }

            return redirect()->route('olympiad.status.check')
                ->with('error', $result['body']['message'] ?? 'PayPal capture failed.');
        }

        return redirect()->route('olympiad.success', $result['body']['resume_token'] ?? $resumeToken);
    }

    public function lookupStatus(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'registration_no' => 'required|string|max:40',
            'phone' => 'required|string|max:20',
        ]);

        try {
            $result = $this->registration->lookupStatus([
                'registration_no' => $validated['registration_no'],
                'phone' => $validated['phone'],
                'token' => $token,
            ]);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->withInput()->with('error', $result['body']['message'] ?? 'Unable to lookup registration status.');
        }

        if (! ($result['body']['found'] ?? false)) {
            return back()->withInput()->with('error', 'No registration found. Please check your registration number and mobile number.');
        }

        $registration = OlympiadRegistration::from($result['body']['registration'] ?? []);

        return redirect()->route('olympiad.status', $registration?->resume_token);
    }

    public function checkStatusForm(): View
    {
        return view('olympiad.check-status');
    }

    public function checkStatusLookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'registration_no' => 'required|string|max:40',
            'phone' => 'required|string|max:20',
        ]);

        try {
            $result = $this->registration->lookupStatus($validated);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->withInput()->with('error', $result['body']['message'] ?? 'Unable to lookup registration status.');
        }

        if (! ($result['body']['found'] ?? false)) {
            return back()->withInput()->with('error', 'No registration found. Please check your registration number and mobile number.');
        }

        $registration = OlympiadRegistration::from($result['body']['registration'] ?? []);

        return redirect()->route('olympiad.status', $registration?->resume_token);
    }

    public function success(string $resumeToken): View
    {
        $payload = $this->loadResume($resumeToken);

        return view('olympiad.success', [
            'exam' => $payload['exam'],
            'registration' => $payload['registration'],
            'newAccount' => $payload['new_account'],
        ]);
    }

    public function status(string $resumeToken): View
    {
        $payload = $this->loadResume($resumeToken);

        return view('olympiad.status', [
            'exam' => $payload['exam'],
            'registration' => $payload['registration'],
        ]);
    }

    private function loadExam(string $token): object
    {
        try {
            $result = $this->registration->show($token);
        } catch (RuntimeException $e) {
            abort(503, $e->getMessage());
        }

        if (($result['status'] ?? 0) === 404) {
            abort(404);
        }

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            abort((int) ($result['status'] ?? 503), $result['body']['message'] ?? 'Registration service unavailable.');
        }

        $exam = json_decode(json_encode($result['body']['exam'] ?? []), false);
        if (! $exam || ! isset($exam->id)) {
            abort(404);
        }

        return $exam;
    }

    /**
     * @return array{exam:object,registration:OlympiadRegistration,new_account:bool}
     */
    private function loadResume(string $resumeToken): array
    {
        try {
            $result = $this->registration->resume($resumeToken);
        } catch (RuntimeException $e) {
            abort(503, $e->getMessage());
        }

        if (($result['status'] ?? 0) === 404) {
            abort(404);
        }

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            abort((int) ($result['status'] ?? 503), $result['body']['message'] ?? 'Registration not found.');
        }

        $registration = OlympiadRegistration::from($result['body']['registration'] ?? []);
        $exam = json_decode(json_encode($result['body']['exam'] ?? ($result['body']['registration']['exam'] ?? [])), false)
            ?: new stdClass;

        if (! $registration) {
            abort(404);
        }

        session(['olympiad_resume_'.($exam->id ?? 0) => $registration->resume_token]);

        return [
            'exam' => $exam,
            'registration' => $registration,
            'new_account' => (bool) ($result['body']['new_account'] ?? false),
        ];
    }

    private function resumeFromSession(int $examId): ?OlympiadRegistration
    {
        $resumeToken = session('olympiad_resume_'.$examId);
        if (! $resumeToken) {
            return null;
        }

        try {
            $result = $this->registration->resume((string) $resumeToken);
        } catch (RuntimeException) {
            return null;
        }

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            return null;
        }

        $registration = OlympiadRegistration::from($result['body']['registration'] ?? []);
        if ($registration && (int) ($registration->exam_id ?? 0) !== $examId) {
            return null;
        }

        return $registration;
    }

    /**
     * @return array{windowOpen:bool,canSubmit:bool}
     */
    private function registrationMeta(object $exam): array
    {
        $windowOpen = (bool) ($exam->registration_open ?? false);
        $canSubmit = (bool) ($exam->registration_enabled ?? false) && $windowOpen;

        return compact('windowOpen', 'canSubmit');
    }

    private function assertCanSubmit(object $exam): void
    {
        if (! ($exam->registration_enabled ?? false)) {
            abort(403, 'Registration is not available for this olympiad.');
        }

        if (! ($exam->registration_open ?? false)) {
            abort(403, 'Registration is closed for this olympiad.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationFormPayload(OlympiadRegistration $registration): array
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
}
