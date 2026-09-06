<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Registration confirmed</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:30px 0;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:8px;overflow:hidden;">
                <tr>
                    <td style="background:#3386b7;padding:18px 24px;text-align:center;">
                        <h2 style="margin:0;color:#ffffff;font-size:20px;">Registration confirmed</h2>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;color:#333;font-size:14px;line-height:1.6;">
                        <p style="margin:0 0 12px 0;">Hello, <strong>{{ $name }}</strong></p>
                        <p style="margin:0 0 12px 0;">Your olympiad registration has been confirmed.</p>
                        @if($registrationNo !== '')
                            <p style="margin:0 0 12px 0;">Registration number: <strong>{{ $registrationNo }}</strong></p>
                        @endif
                        @if($isNewAccount && $loginEmail !== '')
                            <p style="margin:16px 0 8px 0;font-weight:bold;">Student portal login</p>
                            <p style="margin:0 0 6px 0;">URL: <a href="{{ $loginUrl }}">{{ $loginUrl }}</a></p>
                            <p style="margin:0 0 6px 0;">Email: {{ $loginEmail }}</p>
                            @if($temporaryPassword !== '')
                                <p style="margin:0 0 6px 0;">Temporary password: <code>{{ $temporaryPassword }}</code></p>
                                <p style="margin:8px 0 0 0;color:#555;font-size:13px;">Please change your password after first login.</p>
                            @endif
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
