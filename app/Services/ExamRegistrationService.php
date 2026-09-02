<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Models\ExamSlot;
use App\Models\User;
use App\Support\OlympiadRegistrationNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExamRegistrationService
{
    public function findExisting(Exam $exam, ?string $email, ?string $phone): ?ExamRegistration
    {
        $email = $this->normalizeEmail($email);
        $phone = $this->normalizePhone($phone);

        return ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->where(function ($query) use ($email, $phone) {
                if ($email) {
                    $query->orWhere('email', $email);
                }
                if ($phone) {
                    $query->orWhere('phone', $phone);
                }
            })
            ->first();
    }

    public function saveDetails(Exam $exam, array $data, ?ExamRegistration $existing = null): ExamRegistration
    {
        $email = $this->normalizeEmail($data['email'] ?? null);
        $phone = $this->normalizePhone($data['phone'] ?? null);

        if (!$existing) {
            $existing = $this->findExisting($exam, $email, $phone);
        }

        if ($existing && $existing->isPaid()) {
            return $existing;
        }

        $payload = [
            'name' => trim($data['name']),
            'email' => $email,
            'phone' => $phone,
            'grade' => $data['grade'] ?? null,
            'school_name' => $data['school_name'] ?? $data['institution_name'] ?? null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'form_data' => array_merge($existing?->form_data ?? [], $data['form_data'] ?? []),
            'amount' => $exam->registration_fee,
            'step' => ExamRegistration::STEP_PREVIEW,
        ];

        if ($existing) {
            $existing->update($payload);
            return $existing->fresh();
        }

        return ExamRegistration::create(array_merge($payload, [
            'exam_id' => $exam->id,
            'payment_status' => ExamRegistration::PAYMENT_PENDING,
            'source' => ExamRegistration::SOURCE_STUDENT,
        ]));
    }

    public function confirmPreview(ExamRegistration $registration): ExamRegistration
    {
        $registration->update(['step' => ExamRegistration::STEP_PAYMENT]);
        return $registration->fresh();
    }

    public function markPaid(ExamRegistration $registration, string $gateway, ?string $orderId, ?string $transactionId): ExamRegistration
    {
        return DB::transaction(function () use ($registration, $gateway, $orderId, $transactionId) {
            $registration->refresh();

            if ($registration->isPaid()) {
                return $registration;
            }

            if (!$registration->registration_no) {
                $registration->registration_no = OlympiadRegistrationNumber::generate($registration->exam);
            }

            $account = $this->ensureUserAccount($registration);
            $user = $account['user'];

            $registration->update([
                'user_id' => $user->id,
                'registration_no' => $registration->registration_no,
                'payment_status' => ExamRegistration::PAYMENT_PAID,
                'payment_gateway' => $gateway,
                'payment_order_id' => $orderId,
                'payment_transaction_id' => $transactionId,
                'paid_at' => now(),
                'step' => ExamRegistration::STEP_COMPLETED,
            ]);

            $registration = $registration->fresh();
            $registration = $this->autoAssignSlotIfConfigured($registration);
            app(OlympiadNotificationService::class)->sendRegistrationConfirmed($registration, $account);
            $this->notifyPublishedExamIfNeeded($registration);

            return $registration;
        });
    }

    public function markPaymentFailed(ExamRegistration $registration, ?string $reason = null): ExamRegistration
    {
        if ($registration->isPaid()) {
            return $registration;
        }

        $registration->update([
            'payment_status' => ExamRegistration::PAYMENT_FAILED,
            'form_data' => array_merge($registration->form_data ?? [], array_filter([
                'payment_failure_reason' => $reason,
                'payment_failed_at' => now()->toIso8601String(),
            ])),
            'step' => ExamRegistration::STEP_PAYMENT,
        ]);

        return $registration->fresh();
    }

    public function markRefunded(ExamRegistration $registration, int $adminId, ?string $note = null): ExamRegistration
    {
        if (!in_array($registration->payment_status, [
            ExamRegistration::PAYMENT_PAID,
            ExamRegistration::PAYMENT_ADMIN_PAID,
        ], true)) {
            throw new \RuntimeException('Only paid registrations can be marked as refunded.');
        }

        $registration->update([
            'payment_status' => ExamRegistration::PAYMENT_REFUNDED,
            'form_data' => array_merge($registration->form_data ?? [], array_filter([
                'refunded_at' => now()->toIso8601String(),
                'refunded_by_admin_id' => $adminId,
                'refund_note' => $note,
            ])),
        ]);

        return $registration->fresh();
    }

    public function markAdminPaid(ExamRegistration $registration, ?int $slotId, int $adminId): ExamRegistration
    {
        return DB::transaction(function () use ($registration, $slotId, $adminId) {
            if (!$registration->registration_no) {
                $registration->registration_no = OlympiadRegistrationNumber::generate($registration->exam);
            }

            $account = $this->ensureUserAccount($registration);
            $user = $account['user'];

            $registration->update([
                'user_id' => $user->id,
                'registration_no' => $registration->registration_no,
                'payment_status' => ExamRegistration::PAYMENT_ADMIN_PAID,
                'payment_gateway' => 'admin_manual',
                'paid_at' => now(),
                'step' => ExamRegistration::STEP_COMPLETED,
                'source' => ExamRegistration::SOURCE_ADMIN,
                'created_by_admin_id' => $adminId,
                'exam_slot_id' => $slotId,
                'slot_assigned_at' => $slotId ? now() : null,
                'slot_assigned_by' => $slotId ? $adminId : null,
            ]);

            $registration = $registration->fresh();
            $notifier = app(OlympiadNotificationService::class);
            $notifier->sendRegistrationConfirmed($registration, $account);
            if ($slotId) {
                $notifier->sendSlotAssigned($registration);
            }

            $this->notifyPublishedExamIfNeeded($registration);

            return $registration;
        });
    }

    public function assignSlot(ExamRegistration $registration, int $slotId, ?int $adminId = null): ExamRegistration
    {
        $previousSlotId = $registration->exam_slot_id;

        $registration->update([
            'exam_slot_id' => $slotId,
            'slot_assigned_at' => now(),
            'slot_assigned_by' => $adminId,
        ]);

        $registration = $registration->fresh();

        if ($previousSlotId !== $slotId) {
            app(OlympiadNotificationService::class)->sendSlotAssigned($registration);
        }

        return $registration;
    }

    public function autoAssignSlotIfConfigured(ExamRegistration $registration): ExamRegistration
    {
        if ($registration->exam_slot_id || ! $registration->isPaid()) {
            return $registration;
        }

        $exam = $registration->exam;
        if (! $exam) {
            return $registration;
        }

        $mode = strtolower(trim((string) ($exam->slot_auto_assign_mode ?? 'off')));
        if (! in_array($mode, ['sequential', 'random'], true)) {
            return $registration;
        }

        $capacity = $exam->slot_auto_capacity !== null ? (int) $exam->slot_auto_capacity : null;
        if ($capacity !== null && $capacity < 1) {
            $capacity = null;
        }

        $slots = ExamSlot::query()
            ->where('exam_id', $exam->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($slots->isEmpty()) {
            return $registration;
        }

        $counts = ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
            ->whereNotNull('exam_slot_id')
            ->selectRaw('exam_slot_id, COUNT(*) as c')
            ->groupBy('exam_slot_id')
            ->pluck('c', 'exam_slot_id');

        $available = $slots->filter(function (ExamSlot $slot) use ($counts, $capacity) {
            return $capacity === null || (int) ($counts[$slot->id] ?? 0) < $capacity;
        })->values();

        if ($available->isEmpty()) {
            return $registration;
        }

        $chosen = $mode === 'random'
            ? $available->random()
            : $available->sortBy(fn (ExamSlot $slot) => [(int) ($counts[$slot->id] ?? 0), (int) $slot->sort_order, (int) $slot->id])->first();

        return $chosen ? $this->assignSlot($registration, (int) $chosen->id, null) : $registration;
    }

    public function createManualRegistration(Exam $exam, array $data, int $adminId, ?int $slotId = null): ExamRegistration
    {
        $email = $this->normalizeEmail($data['email'] ?? null);
        $phone = $this->normalizePhone($data['phone']);

        if ($email === null) {
            throw new \RuntimeException('Student email address is required.');
        }

        $existing = $this->findExisting($exam, $email, $phone);
        if ($existing) {
            throw new \RuntimeException('This email or phone is already registered for this olympiad.');
        }

        $registration = ExamRegistration::create([
            'exam_id' => $exam->id,
            'name' => trim($data['name']),
            'email' => $email,
            'phone' => $phone,
            'grade' => $data['grade'] ?? null,
            'school_name' => $data['school_name'] ?? $data['institution_name'] ?? null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'form_data' => $data['form_data'] ?? [],
            'amount' => $exam->registration_fee,
            'step' => ExamRegistration::STEP_COMPLETED,
            'payment_status' => ExamRegistration::PAYMENT_ADMIN_PAID,
            'payment_gateway' => 'admin_manual',
            'paid_at' => now(),
            'source' => ExamRegistration::SOURCE_ADMIN,
            'created_by_admin_id' => $adminId,
            'exam_slot_id' => $slotId,
            'slot_assigned_at' => $slotId ? now() : null,
            'slot_assigned_by' => $slotId ? $adminId : null,
            'registration_no' => OlympiadRegistrationNumber::generate($exam),
        ]);

        $account = $this->ensureUserAccount($registration);
        $registration->update(['user_id' => $account['user']->id]);

        $registration = $registration->fresh();
        $notifier = app(OlympiadNotificationService::class);
        $notifier->sendRegistrationConfirmed($registration, $account);
        if ($slotId) {
            $notifier->sendSlotAssigned($registration);
        }

        $this->notifyPublishedExamIfNeeded($registration);

        return $registration;
    }

    public function createManualRegistrationFromUser(Exam $exam, User $user, int $adminId, ?int $slotId = null): ExamRegistration
    {
        $phone = $this->normalizePhone($user->phone_number);
        if (! $phone) {
            throw new \RuntimeException('Student does not have a phone number on file.');
        }

        $studentEmail = $this->normalizeEmail($user->email);
        if ($studentEmail === null) {
            throw new \RuntimeException('Student must have an email address on file.');
        }

        $existing = $this->findExisting($exam, $user->email, $phone);
        if ($existing) {
            if ($existing->payment_status === ExamRegistration::PAYMENT_REFUNDED) {
                $existing->delete();
            } else {
                throw new \RuntimeException('This student is already registered for this olympiad.');
            }
        }

        $school = $exam->school;

        return $this->createManualRegistration($exam, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $phone,
            'grade' => $user->grade ?: $exam->class,
            'school_name' => $school?->name,
            'city' => $school?->city,
            'state' => $school?->state,
            'form_data' => [
                'registered_from_user_id' => $user->id,
            ],
        ], $adminId, $slotId);
    }

    public function findByRegistrationNumber(Exam $exam, string $registrationNo, string $phone): ?ExamRegistration
    {
        $phone = $this->normalizePhone($phone);
        $registrationNo = trim($registrationNo);

        if (!$phone || $registrationNo === '') {
            return null;
        }

        return ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->where('registration_no', $registrationNo)
            ->where('phone', $phone)
            ->first();
    }

    public function findByRegistrationNumberGlobal(string $registrationNo, string $phone): ?ExamRegistration
    {
        $phone = $this->normalizePhone($phone);
        $registrationNo = trim($registrationNo);

        if (!$phone || $registrationNo === '') {
            return null;
        }

        return ExamRegistration::query()
            ->where('registration_no', $registrationNo)
            ->where('phone', $phone)
            ->first();
    }

    /**
     * @return array{user: User, is_new_account: bool, login_email: string, plain_password: ?string}
     */
    protected function ensureUserAccount(ExamRegistration $registration): array
    {
        if ($registration->user_id) {
            $user = User::find($registration->user_id);
            if ($user) {
                return [
                    'user' => $user,
                    'is_new_account' => false,
                    'login_email' => $user->email,
                    'plain_password' => null,
                ];
            }
        }

        $email = $this->normalizeEmail($registration->email);
        if ($email === null) {
            throw new \RuntimeException('Student email address is required.');
        }

        $exam = $registration->exam;

        $user = User::where('email', $email)->first();
        if (!$user && $registration->phone) {
            $user = User::where('phone_number', $registration->phone)
                ->where('school_id', $exam->school_id)
                ->where('role', 'student')
                ->first();
        }

        if ($user) {
            $user->update([
                'name' => $registration->name,
                'phone_number' => $registration->phone,
                'grade' => $registration->grade ?: $user->grade,
            ]);

            return [
                'user' => $user,
                'is_new_account' => false,
                'login_email' => $user->email,
                'plain_password' => null,
            ];
        }

        $password = Str::random(10);

        $user = User::create([
            'name' => $registration->name,
            'email' => $email,
            'password' => $password,
            'phone_number' => $registration->phone,
            'role' => 'student',
            'school_id' => $exam->school_id,
            'status' => 'active',
            'grade' => $registration->grade,
            'admission_number' => $registration->registration_no,
            'must_change_password' => true,
        ]);

        return [
            'user' => $user,
            'is_new_account' => true,
            'login_email' => $email,
            'plain_password' => $password,
        ];
    }

    protected function placeholderEmail(string $phone): string
    {
        return 'phone_' . preg_replace('/\D+/', '', $phone) . '@olympiad.local';
    }

    protected function normalizeEmail(?string $email): ?string
    {
        $email = trim((string) $email);
        return $email !== '' ? strtolower($email) : null;
    }

    protected function normalizePhone(?string $phone): ?string
    {
        $phone = preg_replace('/\s+/', '', trim((string) $phone));
        return $phone !== '' ? $phone : null;
    }

    protected function notifyPublishedExamIfNeeded(ExamRegistration $registration): void
    {
        $registration->loadMissing('exam');
        $exam = $registration->exam;

        if (!$exam || $exam->status !== 'published' || !$registration->user_id) {
            return;
        }

        $user = User::find($registration->user_id);
        if ($user) {
            app(ExamNotificationService::class)->notifyExamPublishedToStudent($exam, $user);
        }
    }
}
