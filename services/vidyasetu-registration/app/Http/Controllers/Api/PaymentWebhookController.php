<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdminPaymentGatewayCredential;
use App\Models\ExamRegistration;
use App\Models\School;
use App\Services\ExamRegistrationService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Gateway webhooks — validated with gateway secrets, not user JWT.
 * Mounted outside internal-key middleware so Razorpay/Cashfree can POST directly.
 */
class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayService $payments,
        private readonly ExamRegistrationService $registrations,
    ) {}

    public function razorpay(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        $event = $request->json()->all();

        $orderId = (string) data_get($event, 'payload.payment.entity.order_id', '');
        $paymentId = (string) data_get($event, 'payload.payment.entity.id', '');
        $status = (string) data_get($event, 'payload.payment.entity.status', '');

        if ($orderId === '') {
            return response()->json(['message' => 'Missing order id.'], 422);
        }

        $registration = ExamRegistration::query()
            ->with('exam.school')
            ->where('payment_order_id', $orderId)
            ->first();

        if (! $registration) {
            Log::warning('razorpay webhook unknown order', ['order_id' => $orderId]);

            return response()->json(['success' => true, 'ignored' => true]);
        }

        $school = $registration->exam?->school;
        if (! $school) {
            return response()->json(['message' => 'Organizer not found.'], 422);
        }

        $creds = $this->payments->getCredentials($school, AdminPaymentGatewayCredential::GATEWAY_RAZORPAY);
        $webhookSecret = (string) ($creds['webhook_secret'] ?? $creds['key_secret'] ?? '');
        if ($webhookSecret === '' || $signature === '') {
            return response()->json(['message' => 'Webhook secret not configured.'], 401);
        }

        $expected = hash_hmac('sha256', $payload, $webhookSecret);
        if (! hash_equals($expected, $signature)) {
            Log::warning('razorpay webhook bad signature', ['registration_id' => $registration->id]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $eventName = (string) ($event['event'] ?? '');
        if ($eventName === 'payment.failed' || $status === 'failed') {
            $this->registrations->markPaymentFailed($registration, 'Razorpay webhook: '.$status);

            return response()->json(['success' => true, 'failed' => true]);
        }

        if (! in_array($status, ['captured', 'authorized'], true) && $eventName !== 'payment.captured') {
            return response()->json(['success' => true, 'ignored' => true]);
        }

        try {
            $this->registrations->markPaid(
                $registration,
                AdminPaymentGatewayCredential::GATEWAY_RAZORPAY,
                $orderId,
                $paymentId !== '' ? $paymentId : null,
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true]);
    }

    public function cashfree(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('x-webhook-signature', $request->header('X-Webhook-Signature', ''));
        $timestamp = (string) $request->header('x-webhook-timestamp', $request->header('X-Webhook-Timestamp', ''));
        $event = $request->json()->all();

        $orderId = (string) (
            data_get($event, 'data.order.order_id')
            ?? data_get($event, 'order_id')
            ?? data_get($event, 'data.order_id')
            ?? ''
        );

        if ($orderId === '') {
            return response()->json(['message' => 'Missing order id.'], 422);
        }

        $registration = ExamRegistration::query()
            ->with('exam.school')
            ->where('payment_order_id', $orderId)
            ->first();

        if (! $registration) {
            Log::warning('cashfree webhook unknown order', ['order_id' => $orderId]);

            return response()->json(['success' => true, 'ignored' => true]);
        }

        $school = $registration->exam?->school;
        if (! $school instanceof School) {
            return response()->json(['message' => 'Organizer not found.'], 422);
        }

        $creds = $this->payments->getCredentials($school, AdminPaymentGatewayCredential::GATEWAY_CASHFREE);
        $secret = (string) ($creds['secret_key'] ?? '');
        if ($secret === '' || $signature === '' || $timestamp === '') {
            return response()->json(['message' => 'Webhook secret not configured.'], 401);
        }

        $signedPayload = $timestamp.$payload;
        $expected = base64_encode(hash_hmac('sha256', $signedPayload, $secret, true));
        if (! hash_equals($expected, $signature)) {
            Log::warning('cashfree webhook bad signature', ['registration_id' => $registration->id]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $orderStatus = strtoupper((string) (
            data_get($event, 'data.order.order_status')
            ?? data_get($event, 'order_status')
            ?? data_get($event, 'type')
            ?? ''
        ));

        if (str_contains($orderStatus, 'FAIL') || str_contains($orderStatus, 'CANCEL')) {
            $this->registrations->markPaymentFailed($registration, 'Cashfree webhook: '.$orderStatus);

            return response()->json(['success' => true, 'failed' => true]);
        }

        if (! in_array($orderStatus, ['PAID', 'SUCCESS', 'PAYMENT_SUCCESS', 'ORDER_PAID'], true)
            && ! str_contains($orderStatus, 'PAID')
            && ! str_contains($orderStatus, 'SUCCESS')) {
            return response()->json(['success' => true, 'ignored' => true]);
        }

        $paymentId = (string) (
            data_get($event, 'data.payment.cf_payment_id')
            ?? data_get($event, 'cf_payment_id')
            ?? $orderId
        );

        try {
            $this->registrations->markPaid(
                $registration,
                AdminPaymentGatewayCredential::GATEWAY_CASHFREE,
                $orderId,
                $paymentId,
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true]);
    }
}
