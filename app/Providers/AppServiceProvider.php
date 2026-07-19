<?php

namespace App\Providers;

use App\Models\Exam;
use App\Observers\ExamObserver;
use App\Services\NotificationDropdownService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Relation::morphMap([
            'admin' => \App\Models\Admin::class,
            'superadmin' => \App\Models\SuperAdmin::class,
            'student' => \App\Models\User::class,
            'web' => \App\Models\User::class,
        ]);

        // Register the observer to create notifications on exam publish
        Exam::observe(ExamObserver::class);

        $this->composeStudentNotifications();
        $this->composeAdminNotifications();
        $this->composeSuperAdminNotifications();
    }

    private function composeStudentNotifications(): void
    {
        View::composer('layouts.student', function ($view) {
            $notificationDropdownService = $this->app->make(NotificationDropdownService::class);
            $user = auth()->user();

            if (!$user || $user->role !== 'student') {
                $view->with($notificationDropdownService->getEmptyDropdownData());
                return;
            }

            $view->with($notificationDropdownService->getDropdownData(
                $user,
                'student.notifications.readAndRedirect',
                true
            ));
        });
    }

    private function composeAdminNotifications(): void
    {
        View::composer('layouts.admin', function ($view) {
            $notificationDropdownService = $this->app->make(NotificationDropdownService::class);
            $user = auth('admin')->user();

            if (!$user) {
                $view->with($notificationDropdownService->getEmptyDropdownData());
                return;
            }

            $this->refreshStubSchoolNameIfNeeded($user);

            $view->with($notificationDropdownService->getDropdownData(
                $user,
                'admin.notifications.readAndRedirect'
            ));
        });
    }

    /**
     * If local school is still a sync stub, refresh name from school-service once per request.
     */
    private function refreshStubSchoolNameIfNeeded($user): void
    {
        $school = $user->school ?? null;
        if ($school === null || ! str_starts_with((string) $school->name, 'Synced School #')) {
            return;
        }

        if (session('admin_school_name_refreshed')) {
            return;
        }

        $token = session('admin_auth_token');
        $refreshToken = session('admin_refresh_token');
        $schools = $this->app->make(\App\Services\School\SchoolServiceClient::class);
        $payload = null;

        // Prefer internal key — admin JWT often 401s against school-service on hybrid server setup.
        if ($school->id) {
            try {
                $result = $schools->internalGetSchoolProfile((int) $school->id);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $payload = $result['body']['school'] ?? null;
                }
            } catch (\Throwable $e) {
                // fall through to JWT profile
            }
        }

        if (! is_array($payload) || empty($payload['name'])) {
            try {
                if (is_string($token) && $token !== '') {
                    $result = $schools->adminGetSchoolProfile($token, is_string($refreshToken) ? $refreshToken : null);
                    if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                        $payload = $result['body']['school'] ?? null;
                    }
                    if (! empty($result['refreshed_token'])) {
                        session(['admin_auth_token' => $result['refreshed_token']]);
                    }
                    if (! empty($result['refreshed_refresh_token'])) {
                        session(['admin_refresh_token' => $result['refreshed_refresh_token']]);
                    }
                }
            } catch (\Throwable $e) {
                // ignore — mark attempted below
            }
        }

        if (! is_array($payload) || empty($payload['name'])) {
            session(['admin_school_name_refreshed' => true]);

            return;
        }

        $school->forceFill(array_filter([
            'name' => $payload['name'] ?? null,
            'code' => $payload['code'] ?? null,
            'status' => $payload['status'] ?? null,
            'city' => $payload['city'] ?? null,
            'state' => $payload['state'] ?? null,
            'address' => $payload['address'] ?? null,
            'email' => $payload['email'] ?? null,
            'contact_number' => $payload['contact_number'] ?? null,
            'logo' => $payload['logo'] ?? null,
            'is_active' => isset($payload['status']) ? $payload['status'] === 'active' : null,
        ], fn ($v) => $v !== null))->save();

        $user->setRelation('school', $school->fresh());
        session(['admin_school_name_refreshed' => true]);
    }

    private function composeSuperAdminNotifications(): void
    {
        View::composer('layouts.superadmin', function ($view) {
            $notificationDropdownService = $this->app->make(NotificationDropdownService::class);
            $user = auth('superadmin')->user();

            if (!$user) {
                $view->with($notificationDropdownService->getEmptyDropdownData());
                return;
            }

            $view->with($notificationDropdownService->getDropdownData(
                $user,
                'superadmin.notifications.readAndRedirect'
            ));
        });
    }
}
