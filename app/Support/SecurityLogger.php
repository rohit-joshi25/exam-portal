<?php

namespace App\Support;

use App\Exceptions\ReportingServiceException;
use App\Services\Reporting\ReportingServiceClient;
use Throwable;

class SecurityLogger
{
    public static function log(
        string $guard,
        ?int $userId,
        string $event,
        ?string $description = null,
        array $payload = []
    ): void {
        try {
            $client = app(ReportingServiceClient::class);
            if ($client->isEnabled()) {
                $client->createSecurityLog([
                    'guard' => $guard,
                    'user_id' => $userId,
                    'event' => $event,
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                    'description' => $description,
                    'payload' => empty($payload) ? null : $payload,
                ]);

                return;
            }

            throw new ReportingServiceException('Reporting service is disabled.');
        } catch (Throwable $e) {
            // never break auth flow because of logging
            logger()->error('SecurityLogger failed: '.$e->getMessage());
        }
    }
}
