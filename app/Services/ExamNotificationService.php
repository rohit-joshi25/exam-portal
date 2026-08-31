<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Models\Notification;
use App\Models\User;
use App\Services\AttemptAnswerSheetPdf;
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
            ->where('role', 'student')
            ->where(function ($q) use ($exam) {
                $class = trim((string) ($exam->class ?? ''));
                if ($class === '') {
                    $q->whereRaw('1 = 0');

                    return;
                }

                $variants = array_values(array_unique(array_filter([
                    $class,
                    preg_replace('/^class\s+/i', '', $class),
                    'Class '.$class,
                    'Class '.preg_replace('/^class\s+/i', '', $class),
                ])));

                $q->whereIn('grade', $variants);
            })
            ->get();
    }

    public function notifyExamPublished(Exam $exam, ?Collection $students = null): void
    {
        $this->notifyExamScheduleChange($exam, false, $students);
    }

    public function notifyExamRescheduled(Exam $exam, ?Collection $students = null): void
    {
        $this->notifyExamScheduleChange($exam, true, $students);
    }

    private function notifyExamScheduleChange(Exam $exam, bool $isRescheduled, ?Collection $students = null): void
    {
        $students = $students ?? $this->recipientsForPublishedExam($exam);

        if ($students->isEmpty()) {
            return;
        }

        $exam->loadMissing('schedule', 'school');
        $scheduleLabels = $this->examScheduleLabels($exam);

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
                    'is_rescheduled' => $isRescheduled,
                    'exam_id' => (int) $exam->id,
                    'exam_title' => (string) $exam->title,
                    'subject' => (string) ($exam->subject ?? ''),
                    'class' => (string) ($exam->class ?? ''),
                    'exam_type' => (string) ($exam->exam_type ?? 'school'),
                    'school_name' => (string) ($exam->school?->name ?? config('app.name')),
                    'start_at_label' => $scheduleLabels['start'],
                    'end_at_label' => $scheduleLabels['end'],
                    'recipients' => $recipients,
                ]);

                if (($result['status'] ?? 500) < 300 && ($result['body']['success'] ?? false)) {
                    return;
                }

                Log::warning('notification-service exam.published failed, using local in-app', [
                    'exam_id' => $exam->id,
                    'status' => $result['status'] ?? null,
                    'is_rescheduled' => $isRescheduled,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('notification-service unavailable for exam.published, using local in-app', [
                'exam_id' => $exam->id,
                'message' => $e->getMessage(),
                'is_rescheduled' => $isRescheduled,
            ]);
        }

        $this->insertLocalInApp($exam, $students, $isRescheduled, $scheduleLabels);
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

    public function notifyResultApproved(ExamAttempt $attempt): void
    {
        $attempt->loadMissing(['user', 'exam.institution']);
        $student = $attempt->user;
        $exam = $attempt->exam;

        if (! $student || ! $exam || $exam->exam_type === 'mock') {
            return;
        }

        if ($attempt->approval_status !== 'approved') {
            return;
        }

        try {
            $client = app(NotificationServiceClient::class);
            if ($client->isEnabled()) {
                $payload = [
                    'event' => 'result.approved',
                    'exam_id' => (int) $exam->id,
                    'attempt_id' => (int) $attempt->id,
                    'exam_title' => (string) $exam->title,
                    'subject' => (string) ($exam->subject ?? ''),
                    'class' => (string) ($exam->class ?? ''),
                    'score' => $attempt->score,
                    'total_marks' => $exam->total_marks,
                    'pass_marks' => $exam->pass_marks,
                    'school_name' => (string) ($exam->school?->name ?? config('app.name')),
                    'recipients' => [[
                        'user_id' => (int) $student->id,
                        'email' => (string) ($student->email ?? ''),
                        'name' => (string) ($student->name ?? 'Student'),
                    ]],
                ];

                try {
                    $pdf = app(AttemptAnswerSheetPdf::class)->make($attempt);
                    if ($pdf !== null) {
                        $payload['pdf_base64'] = base64_encode($pdf['binary']);
                        $payload['pdf_filename'] = $pdf['filename'];
                    }
                } catch (\Throwable $pdfError) {
                    Log::warning('result answer-sheet PDF generation failed', [
                        'attempt_id' => $attempt->id,
                        'message' => $pdfError->getMessage(),
                    ]);
                }

                $result = $client->emitEvent($payload);

                if (($result['status'] ?? 500) < 300 && ($result['body']['success'] ?? false)) {
                    return;
                }

                Log::warning('notification-service result.approved failed, using local in-app', [
                    'attempt_id' => $attempt->id,
                    'status' => $result['status'] ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('notification-service unavailable for result.approved, using local in-app', [
                'attempt_id' => $attempt->id,
                'message' => $e->getMessage(),
            ]);
        }

        $now = now();
        Notification::insert([[
            'notifiable_id' => $student->id,
            'notifiable_type' => User::class,
            'title' => 'Result declared: '.$exam->title,
            'message' => "Your result for '{$exam->title}' is now available.",
            'type' => 'result',
            'data' => json_encode([
                'exam_id' => $exam->id,
                'attempt_id' => $attempt->id,
            ]),
            'created_at' => $now,
            'updated_at' => $now,
        ]]);
    }

    private function insertLocalInApp(Exam $exam, Collection $students, bool $isRescheduled = false, array $scheduleLabels = []): void
    {
        $notifications = [];
        $now = now();

        if ($isRescheduled) {
            $title = 'Exam rescheduled: '.$exam->title;
            $message = "The schedule for '{$exam->title}' has been updated.";
            if (($scheduleLabels['start'] ?? '') !== '' && ($scheduleLabels['end'] ?? '') !== '') {
                $message .= " New window: {$scheduleLabels['start']} to {$scheduleLabels['end']}.";
            }
        } else {
            $title = ($exam->exam_type === 'mock' ? 'New Mock Exam Available: ' : 'New Exam Published: ').$exam->title;
            $message = "A new exam '{$exam->title}' for subject '{$exam->subject}' has been published.";
        }

        foreach ($students as $student) {
            $notifications[] = [
                'notifiable_id' => $student->id,
                'notifiable_type' => User::class,
                'title' => $title,
                'message' => $message,
                'type' => 'exam',
                'data' => json_encode(['exam_id' => $exam->id, 'is_rescheduled' => $isRescheduled]),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($notifications, 200) as $chunk) {
            Notification::insert($chunk);
        }
    }

    /**
     * @return array{start:string,end:string}
     */
    private function examScheduleLabels(Exam $exam): array
    {
        $tz = (string) config('app.timezone', 'Asia/Kolkata');
        $start = $exam->schedule?->start_at?->timezone($tz);
        $end = $exam->schedule?->end_at?->timezone($tz);

        return [
            'start' => $start ? $start->format('d M Y, h:i A').' IST' : '',
            'end' => $end ? $end->format('d M Y, h:i A').' IST' : '',
        ];
    }
}
