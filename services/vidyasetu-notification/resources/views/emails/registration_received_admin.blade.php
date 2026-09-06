<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>New Olympiad Registration</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:30px 0;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:8px;overflow:hidden;">
                <tr>
                    <td style="background:#0f766e;padding:20px 24px;text-align:center;">
                        <h2 style="margin:0;color:#ffffff;font-size:20px;">New Student Registration</h2>
                        <p style="margin:8px 0 0;color:#ccfbf1;font-size:14px;">{{ $examTitle }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;color:#333;font-size:14px;line-height:1.6;">
                        <p style="margin:0 0 12px 0;font-size:16px;font-weight:bold;">Hello{{ $adminName !== '' ? ', '.$adminName : ' Admin' }},</p>
                        <p style="margin:0 0 18px 0;">
                            A new student has completed registration for <strong>{{ $examTitle }}</strong>
                            @if($schoolName !== '') at <strong>{{ $schoolName }}</strong>@endif.
                        </p>
                        <table cellpadding="0" cellspacing="0" style="width:100%;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;margin:0 0 20px 0;">
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;width:150px;">Registration No.</td>
                                <td style="padding:10px 14px;font-size:14px;font-family:monospace;color:#0f766e;">{{ $registrationNo !== '' ? $registrationNo : '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Student</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $studentName !== '' ? $studentName : '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Phone</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $phone !== '' ? $phone : '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Email</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $email !== '' ? $email : '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Class</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $grade !== '' ? $grade : '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Fee</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $feeLabel }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Payment</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $paymentLabel }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Source</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $sourceLabel }}</td>
                            </tr>
                            @if($slotName !== '')
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Slot</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $slotName }}</td>
                            </tr>
                            @endif
                        </table>
                        <p style="margin:0;text-align:center;">
                            <a href="{{ $actionUrl }}" style="display:inline-block;background:#0f766e;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:6px;font-size:14px;font-weight:bold;">View registrations</a>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
