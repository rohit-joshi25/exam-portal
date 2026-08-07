<?php

namespace App\Providers;

use App\Services\BffClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
    }

    public function boot(): void
    {
        RateLimiter::for('web-login', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip().'|login|'.$request->path());
        });

        RateLimiter::for('web-otp', function (Request $request) {
            $identity = (string) ($request->input('email')
                ?? $request->input('phone')
                ?? $request->input('mobile')
                ?? '');

            return Limit::perMinute(5)->by($request->ip().'|otp|'.$identity);
        });

        View::composer('layouts.student', function ($view) {
            $empty = [
                'notificationPreviewItems' => collect(),
                'unreadNotificationsCount' => 0,
                'notificationSoundPreference' => [
                    'tone' => 'chime',
                    'custom_sound_name' => null,
                    'custom_sound_url' => null,
                ],
            ];

            $token = (string) session('student_auth_token', '');
            if ($token === '') {
                $view->with($empty);

                return;
            }

            try {
                /** @var BffClient $bff */
                $bff = $this->app->make(BffClient::class);
                $list = $bff->get('student', '/api/v1/notifications', $token, ['per_page' => 8]);
                $count = $bff->get('student', '/api/v1/notifications/unread-count', $token);
                $sound = $bff->get('student', '/api/v1/notifications/sound-preference', $token);

                $items = [];
                if (($list['status'] ?? 500) === 200 && is_array($list['body'] ?? null)) {
                    $rawItems = $list['body']['notifications'] ?? $list['body']['data'] ?? [];
                    if (is_array($rawItems)) {
                        foreach ($rawItems as $row) {
                            if (! is_array($row)) {
                                continue;
                            }
                            $id = (int) ($row['id'] ?? 0);
                            $items[] = [
                                'id' => $id,
                                'title' => (string) ($row['title'] ?? $row['subject'] ?? 'Notification'),
                                'message' => (string) ($row['message'] ?? $row['body'] ?? ''),
                                'time' => (string) ($row['time'] ?? $row['created_at_human'] ?? $row['created_at'] ?? ''),
                                'is_read' => (bool) ($row['is_read'] ?? $row['read_at'] ?? false),
                                'url' => $id > 0
                                    ? route('student.notifications.readAndRedirect', $id)
                                    : route('student.notifications'),
                            ];
                        }
                    }
                }

                $unread = 0;
                if (($count['status'] ?? 500) === 200 && is_array($count['body'] ?? null)) {
                    $unread = (int) ($count['body']['count'] ?? $count['body']['unread_count'] ?? 0);
                }

                $pref = [
                    'tone' => 'chime',
                    'custom_sound_name' => null,
                    'custom_sound_url' => null,
                ];
                if (($sound['status'] ?? 500) === 200 && is_array($sound['body'] ?? null)) {
                    $raw = $sound['body']['preference'] ?? $sound['body']['sound_preference'] ?? $sound['body'];
                    if (is_array($raw)) {
                        $pref = array_merge($pref, $raw);
                    }
                }

                $view->with([
                    'notificationPreviewItems' => collect($items),
                    'unreadNotificationsCount' => $unread,
                    'notificationSoundPreference' => $pref,
                ]);
            } catch (\Throwable) {
                $view->with($empty);
            }
        });
    }
}
