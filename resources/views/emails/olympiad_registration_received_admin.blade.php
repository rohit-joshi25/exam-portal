<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>New Olympiad Registration</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;">
@php
    $exam = $registration->exam;
    $school = $exam->school;
    $isFree = (float) $registration->amount <= 0;
    $sourceLabel = $registration->source === \App\Models\ExamRegistration::SOURCE_ADMIN ? 'Admin manual' : 'Online self-registration';
    $paymentLabel = match ($registration->payment_status) {
        \App\Models\ExamRegistration::PAYMENT_ADMIN_PAID => 'Marked paid by admin',
        \App\Models\ExamRegistration::PAYMENT_PAID => 'Paid online',
        default => ucfirst(str_replace('_', ' ', $registration->payment_status)),
    };
@endphp
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:30px 0;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 6px 18px rgba(0,0,0,0.08);">
                <tr>
                    <td style="background:#0f766e;padding:20px 24px;text-align:center;">
                        <h2 style="margin:0;color:#ffffff;font-size:20px;font-weight:600;">New Student Registration</h2>
                        <p style="margin:8px 0 0;color:#ccfbf1;font-size:14px;">{{ $exam->title }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;color:#333333;">
                        <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">Hello Admin,</p>
                        <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">
                            A new student has completed registration for <strong>{{ $exam->title }}</strong>
                            @if($school) at <strong>{{ $school->name }}</strong>@endif.
                        </p>

                        <table cellpadding="0" cellspacing="0" style="width:100%;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;margin:20px 0;">
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;width:160px;">Registration No.</td>
                                <td style="padding:12px 16px;font-size:14px;font-family:monospace;color:#0f766e;">{{ $registration->registration_no }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Student</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $registration->name }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Phone</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $registration->phone ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Email</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $registration->email ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Class</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $registration->grade ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Fee</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $isFree ? 'Free' : '₹' . number_format($registration->amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Payment</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $paymentLabel }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Source</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $sourceLabel }}</td>
                            </tr>
                            @if($registration->slot)
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Slot</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $registration->slot->name }}</td>
                            </tr>
                            @endif
                        </table>

                        <p style="margin:0 0 18px;text-align:center;">
                            <a href="{{ route('admin.exams.registrations.index', $exam->id) }}"
                               style="display:inline-block;background:#0f766e;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:6px;font-size:14px;font-weight:bold;">
                                View all registrations
                            </a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="background:#f9fafb;padding:14px 24px;text-align:center;border-top:1px solid #e5e7eb;">
                        <p style="margin:0;font-size:12px;color:#888;">© {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
