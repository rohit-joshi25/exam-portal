<?php

namespace App\Services;

use App\Services\Notification\NotificationServiceClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    public static function sendMessage(string $mobile, string $message): bool
    {
        if (self::sendViaNotification($mobile, $message, ['kind' => 'message'])) {
            return true;
        }

        return self::sendDirect($mobile, $message);
    }

    public static function sendOtp($mobile, $otp): bool
    {
        $message = 'Your OTP for login is '.$otp.'. Do not share it.';

        if (self::sendViaNotification((string) $mobile, $message, ['kind' => 'otp'])) {
            return true;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'authkey' => env('SMS_API_KEY'),
            ])->post(env('SMS_API_URL', 'http://103.153.58.130/api/v2/SendSMS'), [
                'sender' => env('SMS_SENDER_ID'),
                'route' => '4',
                'country' => '91',
                'sms' => [[
                    'message' => 'Your OTP for login is (#var). Do not share it.',
                    'to' => [$mobile],
                    'variables_values' => $otp,
                ]],
            ]);

            $result = $response->json();
            Log::info('SMS FULL RESPONSE: ', is_array($result) ? $result : []);

            return isset($result['ErrorCode']) && (int) $result['ErrorCode'] === 0;
        } catch (\Exception $e) {
            Log::error('SMS Failed: '.$e->getMessage());

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function sendViaNotification(string $mobile, string $message, array $context = []): bool
    {
        try {
            $client = app(NotificationServiceClient::class);
            if (! $client->isEnabled()) {
                return false;
            }

            $result = $client->sendSms($mobile, $message, $context);

            return ($result['status'] ?? 500) < 300 && ($result['body']['success'] ?? false);
        } catch (\Throwable $e) {
            Log::warning('notification-service SMS unavailable, using direct gateway', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private static function sendDirect(string $mobile, string $message): bool
    {
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'authkey' => env('SMS_API_KEY'),
            ])->post(env('SMS_API_URL', 'http://103.153.58.130/api/v2/SendSMS'), [
                'sender' => env('SMS_SENDER_ID'),
                'route' => '4',
                'country' => '91',
                'sms' => [[
                    'message' => $message,
                    'to' => [$mobile],
                ]],
            ]);

            $result = $response->json();
            Log::info('SMS FULL RESPONSE: ', is_array($result) ? $result : []);

            return isset($result['ErrorCode']) && (int) $result['ErrorCode'] === 0;
        } catch (\Exception $e) {
            Log::error('SMS Failed: '.$e->getMessage());

            return false;
        }
    }
}
