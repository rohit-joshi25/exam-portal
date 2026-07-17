<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    public static function sendOtp(string $mobile, string $otp): bool
    {
        $apiKey = (string) config('services.sms.api_key');
        $senderId = (string) config('services.sms.sender_id');

        if ($apiKey === '' || $senderId === '') {
            // Local/testing: allow OTP flows without a real SMS gateway.
            if (app()->environment(['local', 'testing'])) {
                Log::info('SMS skipped in local/testing; OTP accepted as sent', [
                    'mobile' => $mobile,
                ]);

                return true;
            }

            Log::warning('SMS credentials missing in identity microservice');

            return false;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'authkey' => $apiKey,
            ])->post((string) config('services.sms.api_url'), [
                'sender' => $senderId,
                'route' => '4',
                'country' => '91',
                'sms' => [
                    [
                        'message' => 'Your OTP for login is (#var). Do not share it.',
                        'to' => [$mobile],
                        'variables_values' => $otp,
                    ],
                ],
            ]);

            $result = $response->json();
            Log::info('Student auth SMS response', ['response' => $result]);

            return isset($result['ErrorCode']) && (int) $result['ErrorCode'] === 0;
        } catch (\Throwable $e) {
            Log::error('Student auth SMS failed', ['message' => $e->getMessage()]);

            return false;
        }
    }
}
