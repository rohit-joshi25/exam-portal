<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Welcome to {{ config('app.name', 'VidyaSetu') }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:30px 0;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:8px;overflow:hidden;">
                <tr>
                    <td style="background:#4f46e5;padding:18px 24px;text-align:center;">
                        <h2 style="margin:0;color:#ffffff;font-size:20px;">Welcome to {{ config('app.name', 'VidyaSetu') }}</h2>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;color:#333;font-size:14px;line-height:1.6;">
                        <p style="margin:0 0 12px 0;font-size:16px;font-weight:bold;">Hello, {{ $adminName }}</p>
                        <p style="margin:0 0 18px 0;">
                            An administrator account has been created for you
                            @if($schoolName !== '') for <strong>{{ $schoolName }}</strong>@endif.
                            Please find your login credentials below.
                        </p>
                        <table cellpadding="0" cellspacing="0" style="width:100%;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;margin:0 0 18px 0;">
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;width:140px;">Login URL</td>
                                <td style="padding:10px 14px;font-size:14px;"><a href="{{ $loginUrl }}">{{ $loginUrl }}</a></td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Email</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $email }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Password</td>
                                <td style="padding:10px 14px;font-size:14px;font-family:monospace;border-top:1px solid #e5e7eb;">{{ $temporaryPassword }}</td>
                            </tr>
                            @if($schoolCode !== '')
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">School code</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $schoolCode }}</td>
                            </tr>
                            @endif
                        </table>
                        <p style="margin:0;font-size:13px;color:#555;">Please log in and change your password immediately.</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
