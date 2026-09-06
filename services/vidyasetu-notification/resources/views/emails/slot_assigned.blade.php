<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Slot assigned</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:30px 0;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:8px;overflow:hidden;">
                <tr>
                    <td style="background:#3386b7;padding:18px 24px;text-align:center;">
                        <h2 style="margin:0;color:#ffffff;font-size:20px;">Exam slot assigned</h2>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;color:#333;font-size:14px;line-height:1.6;">
                        <p style="margin:0 0 12px 0;">Hello, <strong>{{ $name }}</strong></p>
                        <p style="margin:0 0 12px 0;">
                            Your slot for <strong>{{ $examTitle }}</strong> has been assigned.
                        </p>
                        <table cellpadding="0" cellspacing="0" style="width:100%;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;margin:16px 0;">
                            @if($registrationNo !== '')
                            <tr>
                                <td style="padding:8px 12px;font-weight:bold;width:140px;">Reg No</td>
                                <td style="padding:8px 12px;">{{ $registrationNo }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td style="padding:8px 12px;font-weight:bold;">Slot</td>
                                <td style="padding:8px 12px;">{{ $slotName !== '' ? $slotName : 'Assigned' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:8px 12px;font-weight:bold;">When</td>
                                <td style="padding:8px 12px;">{{ $slotTime }}</td>
                            </tr>
                            <tr>
                                <td style="padding:8px 12px;font-weight:bold;">School</td>
                                <td style="padding:8px 12px;">{{ $schoolName }}</td>
                            </tr>
                        </table>
                        <p style="margin:0;">
                            Portal: <a href="{{ $loginUrl }}">{{ $loginUrl }}</a>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
