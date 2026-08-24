<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Models\Notification;
use App\Models\User;
use App\Services\Notification\NotificationServiceClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ExamNotificationService
{
    public function recipientsForPublishedExam(Exam $exam): Collection
    {
        if ($exam->isOlympiad()) {
            $userIds = $exam->registrations()
                ->whereIn('payment_status', [
                    ExamRegistration::PAYMENT_PAID,
                    ExamRegistration::PAYMENT_ADMIN_PAID,
                ])
                ->whereNotNull('user_id')
                ->pluck('user_id');

            return User::whereIn('id', $userIds)
                ->where('role', 'student')
                ->get();
        }

        return User::where('school_id', $exam->school_id)
            ->where('grade', $exam->class)
            ->where('role', 'student')
            ->get();
    }

    public function notifyExamPublished(Exam $exam, ?Collection $students = null): void
    {
        $students = $students ?? $this->recipientsForPublishedExam($exam);

        if ($students->isEmpty()) {
            return;
        }

        try {
            $client = app(NotificationServiceClient::class);
            if ($client->isEnabled()) {
                $recipients = $students->map(fn (User $student) => [
                    'user_id' => (int) $student->id,
                    'email' => (string) ($student->email ?? ''),
                    'name' => (string) ($student->name ?? 'Student'),
                ])->values()->all();

                $result = $client->emitEvent([
                    'event' => 'exam.published',
                    'exam_id' => (int) $exam->id,
                    'exam_title' => (string) $exam->title,
                    'subject' => (string) ($exam->subject ?? ''),
                    'class' => (string) ($exam->class ?? ''),
                    'exam_type' => (string) ($exam->exam_type ?? 'school'),
                    'school_name' => (string) ($exam->school?->name ?? config('app.name')),
                    'recipients' => $recipients,
                ]);

                if (($result['status'] ?? 500) < 300 && ($result['body']['success'] ?? false)) {
                    return;
                }

                Log::warning('notification-service exam.published failed, using local in-app', [
                    'exam_id' => $exam->id,
                    'status' => $result['status'] ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('notification-service unavailable for exam.published, using local in-app', [
                'exam_id' => $exam->id,
                'message' => $e->getMessage(),
            ]);
        }

        $this->insertLocalInApp($exam, $students);
    }

    public function notifyExamPublishedToStudent(Exam $exam, User $student): void
    {
        if ($exam->status !== 'published' || $student->role !== 'student') {
            return;
        }

        $alreadyNotified = Notification::query()
            ->where('notifiable_id', $student->id)
            ->where('notifiable_type', User::class)
            ->where('type', 'exam')
            ->where('data->exam_id', $exam->id)
            ->exists();

        if ($alreadyNotified) {
            return;
        }

        $this->notifyExamPublished($exam, collect([$student]));
    }

    private function insertLocalInApp(Exam $exam, Collection $students): void
    {
        $notifications = [];
        $now = now();
        $title = ($exam->exam_type === 'mock' ? 'New Mock Exam Available: ' : 'New Exam Published: ').$exam->title;
        $message = "A new exam '{$exam->title}' for subject '{$exam->subject}' has been published.";

        foreach ($students as $student) {
            $notifications[] = [
                'notifiable_id' => $student->id,
                'notifiable_type' => User::class,
                'title' => $title,
                'message' => $message,
                'type' => 'exam',
                'data' => json_encode(['exam_id' => $exam->id]),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($notifications, 200) as $chunk) {
            Notification::insert($chunk);
        }
    }
}
