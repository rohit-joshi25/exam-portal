<?php

namespace App\Support;

/**
 * Array/API payload wrapper so olympiad Blades can call formValue / isPaid like Eloquent.
 */
class OlympiadRegistration
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private array $data) {}

    /**
     * @param  array<string, mixed>|null  $row
     */
    public static function from(?array $row): ?self
    {
        if ($row === null || $row === []) {
            return null;
        }

        return new self($row);
    }

    public function formValue(string $key, mixed $default = null): mixed
    {
        return data_get($this->data, 'form_data.'.$key, $default);
    }

    public function isPaid(): bool
    {
        return in_array((string) ($this->data['payment_status'] ?? ''), ['paid', 'admin_paid'], true);
    }

    public function canResumePayment(): bool
    {
        return ! $this->isPaid()
            && in_array((string) ($this->data['payment_status'] ?? ''), ['pending', 'failed'], true)
            && in_array((string) ($this->data['step'] ?? ''), ['preview', 'payment'], true);
    }

    public function registrationStatusLabel(): string
    {
        if ($this->isPaid() && ($this->data['exam_slot_id'] ?? null)) {
            return 'Slot assigned';
        }

        if ($this->isPaid()) {
            return 'Paid — awaiting slot';
        }

        if ($this->canResumePayment()) {
            return 'Payment pending';
        }

        return 'In progress';
    }

    public function __get(string $key): mixed
    {
        $value = $this->data[$key] ?? null;
        if (is_array($value) && in_array($key, ['exam', 'school', 'slot', 'user'], true)) {
            $obj = json_decode(json_encode($value));
            if ($key === 'slot' && $obj && isset($obj->start_at) && is_string($obj->start_at)) {
                try {
                    $obj->start_at = \Carbon\Carbon::parse($obj->start_at);
                } catch (\Throwable) {
                    // keep string
                }
            }

            return $obj;
        }

        return $value;
    }

    public function __isset(string $key): bool
    {
        return isset($this->data[$key]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }
}
