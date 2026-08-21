<?php

namespace App\Exports;

use App\Models\ExamRegistration;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OlympiadRegistrantsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected Collection $registrations) {}

    public function collection(): Collection
    {
        return $this->registrations;
    }

    public function headings(): array
    {
        return [
            'Olympiad',
            'Registration No',
            'Name',
            'Phone',
            'Email',
            'Grade',
            'School (as entered)',
            'City',
            'State',
            'Payment Status',
            'Amount',
            'Slot',
            'Source',
            'Registered At',
        ];
    }

    public function map($registration): array
    {
        /** @var ExamRegistration $registration */
        return [
            $registration->exam?->title,
            $registration->registration_no,
            $registration->name,
            $registration->phone,
            $registration->email,
            $registration->grade,
            $registration->school_name,
            $registration->city,
            $registration->state,
            $registration->payment_status,
            $registration->amount,
            $registration->slot?->name,
            $registration->source,
            $registration->created_at?->format('Y-m-d H:i'),
        ];
    }
}
