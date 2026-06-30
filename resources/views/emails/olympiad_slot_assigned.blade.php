<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Exam Slot Assigned</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;">
@php
    $exam = $registration->exam;
    $slot = $registration->slot;
    $school = $exam->school;
@endphp
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:30px 0;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 6px 18px rgba(0,0,0,0.08);">
                <tr>
                    <td style="background:#047857;padding:20px 24px;text-align:center;">
                        <h2 style="margin:0;color:#ffffff;font-size:20px;font-weight:600;">Exam Slot Assigned</h2>
                        <p style="margin:8px 0 0;color:#bbf7d0;font-size:14px;">{{ $exam->title }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;color:#333333;">
                        <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">Dear {{ $registration->name }},</p>
                        <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">
                            Your exam slot has been assigned for <strong>{{ $exam->title }}</strong>.
                            Please note the details below and be ready on time.
                        </p>

                        <table cellpadding="0" cellspacing="0" style="width:100%;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:6px;margin:20px 0;">
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;width:160px;">Registration No.</td>
                                <td style="padding:12px 16px;font-size:14px;font-family:monospace;">{{ $registration->registration_no }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #a7f3d0;">Slot</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #a7f3d0;">{{ $slot->name }}</td>
                            </tr>
                            @if($slot->start_at)
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #a7f3d0;">Start Time</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #a7f3d0;">{{ $slot->start_at->format('l, d M Y — h:i A') }}</td>
                            </tr>
                            @endif
                            @if($slot->end_at)
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #a7f3d0;">End Time</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #a7f3d0;">{{ $slot->end_at->format('l, d M Y — h:i A') }}</td>
                            </tr>
                            @endif
                            @if($slot->description)
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #a7f3d0;">Instructions</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #a7f3d0;">{{ $slot->description }}</td>
                            </tr>
                            @endif
                        </table>

                        <p style="margin:0;font-size:14px;line-height:1.6;color:#555;">
                            Login with your registered phone number to access the exam when it goes live.
                        </p>

                        <p style="margin:20px 0 0;font-size:14px;line-height:1.6;">
                            <a href="{{ route('student.login') }}" style="color:#047857;font-weight:bold;">Student Login</a>
                            &nbsp;|&nbsp;
                            <a href="{{ route('olympiad.status', $registration->resume_token) }}" style="color:#047857;">View status</a>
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
