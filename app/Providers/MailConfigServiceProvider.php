<?php

namespace App\Providers;

use App\Exceptions\SettingsServiceException;
use App\Services\Settings\SettingsServiceClient;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

class MailConfigServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        try {
            /** @var SettingsServiceClient $settingsClient */
            $settingsClient = app(SettingsServiceClient::class);
            if (! $settingsClient->isEnabled()) {
                return;
            }

            $keys = [
                'mail_mailer',
                'mail_host',
                'mail_port',
                'mail_encryption',
                'mail_username',
                'mail_password',
                'mail_from_address',
                'mail_from_name',
            ];
            $settings = [];
            foreach ($keys as $key) {
                $result = $settingsClient->getKey($key);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    $settings[$key] = $result['body']['value'] ?? null;
                }
            }

            if (! empty($settings['mail_mailer'])) {
                $driver = (string) $settings['mail_mailer'];
                $mailerConfig = config("mail.mailers.{$driver}", []);

                $dbConfig = [
                    'transport'  => $driver,
                    'host'       => $settings['mail_host'] ?? null,
                    'port'       => isset($settings['mail_port']) ? (int) $settings['mail_port'] : null,
                    'encryption' => $settings['mail_encryption'] ?? null,
                    'username'   => $settings['mail_username'] ?? null,
                    'password'   => $settings['mail_password'] ?? null,
                ];

                Config::set('mail.default', $driver);
                Config::set("mail.mailers.{$driver}", array_merge($mailerConfig, array_filter($dbConfig, fn($v) => !is_null($v))));
                Config::set('mail.from.address', $settings['mail_from_address'] ?? null);
                Config::set('mail.from.name', $settings['mail_from_name'] ?? config('app.name', 'VidyaSetu'));
            }
        } catch (SettingsServiceException|\Throwable $e) {
            // Fail silently and keep .env defaults if service is unavailable at boot.
        }
    }
}
