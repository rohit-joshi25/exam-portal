<?php

namespace App\Exports;

use App\Models\ExamRegistration;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ExamRegistrationsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected Collection $registrations) {}

    public function collection(): Collection
    {
        return $this->registrations;
    }

    public function headings(): array
    {
        return [
            'Registration No',
            'Name',
            'Phone',
            'Email',
            'Grade',
            'School',
            'City',
            'State',
            'Parent Name',
            'Parent Phone',
            'Payment Status',
            'Amount',
            'Gateway',
            'Transaction ID',
            'Paid At',
            'Slot',
            'Source',
            'Registered At',
        ];
    }

    public function map($registration): array
    {
        /** @var ExamRegistration $registration */
        return [
            $registration->registration_no,
            $registration->name,
            $registration->phone,
            $registration->email,
            $registration->grade,
            $registration->school_name,
            $registration->city,
            $registration->state,
            $registration->formValue('parent_name'),
            $registration->formValue('parent_phone'),
            $registration->payment_status,
            $registration->amount,
            $registration->payment_gateway,
            $registration->payment_transaction_id,
            $registration->paid_at?->format('Y-m-d H:i'),
            $registration->slot?->name,
            $registration->source,
            $registration->created_at?->format('Y-m-d H:i'),
        ];
    }
}
