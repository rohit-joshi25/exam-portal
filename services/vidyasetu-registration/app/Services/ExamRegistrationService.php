<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Models\ExamSlot;
use App\Models\User;
use App\Support\OlympiadRegistrationNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ExamRegistrationService
{
    public function __construct(
        private readonly IdentityClient $identity,
        private readonly NotificationClient $notifications,
    ) {}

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

        if (! $existing) {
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
            'school_name' => $data['school_name'] ?? null,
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
            /** @var ExamRegistration $registration */
            $registration = ExamRegistration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($registration->isPaid()) {
                if ($orderId
                    && $registration->payment_order_id
                    && $registration->payment_order_id !== $orderId) {
                    throw new \RuntimeException('Registration already paid under a different order.');
                }

                return $registration;
            }

            if ($orderId) {
                $conflict = ExamRegistration::query()
                    ->where('payment_order_id', $orderId)
                    ->whereIn('payment_status', [
                        ExamRegistration::PAYMENT_PAID,
                        ExamRegistration::PAYMENT_ADMIN_PAID,
                    ])
                    ->where('id', '!=', $registration->id)
                    ->lockForUpdate()
                    ->exists();

                if ($conflict) {
                    throw new \RuntimeException('This payment order was already marked paid.');
                }
            }

            if (! $registration->registration_no) {
                $registration->registration_no = OlympiadRegistrationNumber::generate($registration->exam);
            }

            $account = $this->ensureUserAccount($registration);

            $registration->update([
                'user_id' => $account['user_id'],
                'registration_no' => $registration->registration_no,
                'payment_status' => ExamRegistration::PAYMENT_PAID,
                'payment_gateway' => $gateway,
                'payment_order_id' => $orderId ?? $registration->payment_order_id,
                'payment_transaction_id' => $transactionId,
                'paid_at' => now(),
                'step' => ExamRegistration::STEP_COMPLETED,
            ]);

            $fresh = $registration->fresh();

            Log::info('Olympiad registration paid', [
                'registration_id' => $fresh->id,
                'gateway' => $gateway,
                'is_new_account' => $account['is_new_account'],
            ]);

            $fresh = $this->autoAssignSlotIfConfigured($fresh);

            $this->notifications->emitRegistrationPaid([
                'registration_id' => (int) $fresh->id,
                'exam_id' => (int) $fresh->exam_id,
                'user_id' => $account['user_id'],
                'registration_no' => $fresh->registration_no,
                'name' => (string) $fresh->name,
                'email' => $fresh->email,
                'phone' => $fresh->phone,
                'is_new_account' => $account['is_new_account'],
                'login_email' => $account['login_email'],
                'temporary_password' => $account['temporary_password'],
            ]);

            return $fresh;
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
        if (! in_array($registration->payment_status, [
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

    public function assignSlot(ExamRegistration $registration, int $slotId, ?int $adminId = null): ExamRegistration
    {
        $registration->update([
            'exam_slot_id' => $slotId,
            'slot_assigned_at' => now(),
            'slot_assigned_by' => $adminId,
        ]);

        return $registration->fresh();
    }

    /**
     * When olympiad slots exist and exam.slot_auto_assign_mode is sequential|random,
     * place an unassigned paid registration into a slot under capacity.
     */
    public function autoAssignSlotIfConfigured(ExamRegistration $registration): ExamRegistration
    {
        if ($registration->exam_slot_id || ! $registration->isPaid()) {
            return $registration;
        }

        $exam = $registration->exam()->first() ?? Exam::query()->find($registration->exam_id);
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
            ->where(function ($query) {
                $query->where('is_active', true)->orWhereNull('is_active');
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($slots->isEmpty()) {
            return $registration;
        }

        $paidStatuses = [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID];
        $counts = ExamRegistration::query()
            ->where('exam_id', $exam->id)
            ->whereIn('payment_status', $paidStatuses)
            ->whereNotNull('exam_slot_id')
            ->selectRaw('exam_slot_id, COUNT(*) as c')
            ->groupBy('exam_slot_id')
            ->pluck('c', 'exam_slot_id');

        $available = $slots->filter(function (ExamSlot $slot) use ($counts, $capacity) {
            if ($capacity === null) {
                return true;
            }

            return (int) ($counts[$slot->id] ?? 0) < $capacity;
        })->values();

        if ($available->isEmpty()) {
            Log::info('Olympiad slot auto-assign skipped: all slots at capacity', [
                'exam_id' => $exam->id,
                'registration_id' => $registration->id,
            ]);

            return $registration;
        }

        if ($mode === 'random') {
            $chosen = $available->random();
        } else {
            // Sequential: fill earliest slot (by sort_order) that still has room.
            $chosen = $available->sortBy(function (ExamSlot $slot) use ($counts) {
                return [(int) ($counts[$slot->id] ?? 0), (int) $slot->sort_order, (int) $slot->id];
            })->first();
        }

        if (! $chosen) {
            return $registration;
        }

        return $this->assignSlot($registration, (int) $chosen->id, null);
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
            'school_name' => $data['school_name'] ?? null,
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
        $registration->update(['user_id' => $account['user_id']]);
        $fresh = $registration->fresh();
        $fresh = $this->autoAssignSlotIfConfigured($fresh);

        $this->notifications->emitRegistrationPaid([
            'registration_id' => (int) $fresh->id,
            'exam_id' => (int) $fresh->exam_id,
            'user_id' => $account['user_id'],
            'registration_no' => $fresh->registration_no,
            'name' => (string) $fresh->name,
            'email' => $fresh->email,
            'phone' => $fresh->phone,
            'is_new_account' => $account['is_new_account'],
            'login_email' => $account['login_email'],
            'temporary_password' => $account['temporary_password'],
        ]);

        return $fresh;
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
            'form_data' => ['registered_from_user_id' => $user->id],
        ], $adminId, $slotId);
    }

    public function findByRegistrationNumber(Exam $exam, string $registrationNo, string $phone): ?ExamRegistration
    {
        $phone = $this->normalizePhone($phone);
        $registrationNo = trim($registrationNo);
        if (! $phone || $registrationNo === '') {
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
        if (! $phone || $registrationNo === '') {
            return null;
        }

        return ExamRegistration::query()
            ->where('registration_no', $registrationNo)
            ->where('phone', $phone)
            ->first();
    }

    /**
     * @return array{user_id:int, is_new_account:bool, login_email:string, temporary_password:?string}
     */
    protected function ensureUserAccount(ExamRegistration $registration): array
    {
        $exam = $registration->exam;
        if (! $exam || ! $exam->school_id) {
            throw new \RuntimeException('Registration exam/school is missing.');
        }

        if ($registration->user_id) {
            return [
                'user_id' => (int) $registration->user_id,
                'is_new_account' => false,
                'login_email' => (string) ($registration->email ?: ''),
                'temporary_password' => null,
            ];
        }

        $email = $this->normalizeEmail($registration->email);
        if ($email === null) {
            throw new \RuntimeException('Student email address is required.');
        }

        $result = $this->identity->ensureStudent([
            'name' => (string) $registration->name,
            'email' => $email,
            'school_id' => (int) $exam->school_id,
            'phone_number' => $registration->phone,
            'grade' => $registration->grade ?: $exam->class,
            'must_change_password' => true,
        ]);

        if ($result['id'] <= 0) {
            throw new \RuntimeException('Identity-service did not return a student id.');
        }

        // Olympiad accounts often miss grade; live monitor filters by class/grade.
        if ($registration->grade) {
            User::query()
                ->where('id', $result['id'])
                ->where(function ($q) {
                    $q->whereNull('grade')->orWhere('grade', '');
                })
                ->update(['grade' => (string) $registration->grade]);
        }

        $this->mirrorStudentProfileFromUser((int) $result['id']);

        return [
            'user_id' => $result['id'],
            'is_new_account' => $result['is_new_account'],
            'login_email' => $result['login_email'],
            'temporary_password' => $result['temporary_password'],
        ];
    }

    /**
     * Keep shared-DB student_profiles.grade in sync when registration/identity touches users only.
     */
    protected function mirrorStudentProfileFromUser(int $userId): void
    {
        if ($userId <= 0 || ! Schema::hasTable('student_profiles')) {
            return;
        }

        $user = User::query()->find($userId);
        if (! $user) {
            return;
        }

        $now = now();
        $payload = [
            'school_id' => $user->school_id,
            'grade' => $user->grade,
            'phone_number' => $user->phone_number,
            'status' => $user->status ?: 'active',
            'updated_at' => $now,
        ];

        if (DB::table('student_profiles')->where('user_id', $userId)->exists()) {
            DB::table('student_profiles')->where('user_id', $userId)->update($payload);

            return;
        }

        DB::table('student_profiles')->insert(array_merge($payload, [
            'user_id' => $userId,
            'admission_number' => $user->admission_number,
            'created_at' => $now,
        ]));
    }

    protected function placeholderEmail(string $phone): string
    {
        return 'phone_'.preg_replace('/\D+/', '', $phone).'@olympiad.local';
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
}
