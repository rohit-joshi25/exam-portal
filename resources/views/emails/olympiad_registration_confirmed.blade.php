<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Registration Confirmed</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;">
@php
    $exam = $registration->exam;
    $school = $exam->school;
@endphp
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:30px 0;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 6px 18px rgba(0,0,0,0.08);">
                <tr>
                    <td style="background:#1e3a8a;padding:20px 24px;text-align:center;">
                        <h2 style="margin:0;color:#ffffff;font-size:20px;font-weight:600;">Registration Confirmed</h2>
                        <p style="margin:8px 0 0;color:#bfdbfe;font-size:14px;">{{ $exam->title }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;color:#333333;">
                        <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">Dear {{ $registration->name }},</p>
                        <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">
                            Thank you for registering for <strong>{{ $exam->title }}</strong>
                            @if($school) organized by <strong>{{ $school->name }}</strong>@endif.
                            Your payment has been received successfully.
                        </p>

                        <table cellpadding="0" cellspacing="0" style="width:100%;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;margin:20px 0;">
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;width:160px;">Registration No.</td>
                                <td style="padding:12px 16px;font-size:14px;font-family:monospace;color:#1d4ed8;">{{ $registration->registration_no }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Student</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $registration->name }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Class</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $registration->grade ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #e5e7eb;">Amount Paid</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #e5e7eb;">₹{{ number_format($registration->amount, 2) }}</td>
                            </tr>
                        </table>

                        @if($loginCredentials)
                        <table cellpadding="0" cellspacing="0" style="width:100%;background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;margin:20px 0;">
                            <tr>
                                <td colspan="2" style="padding:12px 16px;font-size:14px;font-weight:bold;color:#1e3a8a;">Your Student Login (new account)</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;width:160px;border-top:1px solid #bfdbfe;">Login URL</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #bfdbfe;"><a href="{{ $loginCredentials['login_url'] }}" style="color:#1d4ed8;">{{ $loginCredentials['login_url'] }}</a></td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #bfdbfe;">Email / Username</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #bfdbfe;font-family:monospace;">{{ $loginCredentials['email'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px;font-size:14px;font-weight:bold;border-top:1px solid #bfdbfe;">Temporary Password</td>
                                <td style="padding:12px 16px;font-size:14px;border-top:1px solid #bfdbfe;font-family:monospace;color:#c026d3;">{{ $loginCredentials['password'] }}</td>
                            </tr>
                        </table>
                        <p style="margin:0 0 18px;font-size:13px;color:#555;font-weight:bold;">
                            Please change your password immediately after your first login.
                        </p>
                        @endif

                        <p style="margin:0;font-size:14px;line-height:1.6;color:#555;">
                            Your exam slot will be assigned by the organizer. You will receive another email and SMS with slot date &amp; time once it is confirmed.
                        </p>

                        <p style="margin:20px 0 0;font-size:14px;line-height:1.6;">
                            Check status with your registration number:
                            <a href="{{ route('olympiad.register', $exam->registration_token) }}" style="color:#1d4ed8;">Open registration page</a>
                            or
                            <a href="{{ route('olympiad.status', $registration->resume_token) }}" style="color:#1d4ed8;">view status now</a>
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
