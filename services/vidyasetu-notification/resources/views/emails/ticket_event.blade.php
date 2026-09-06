<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $headline }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:30px 0;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:8px;overflow:hidden;">
                <tr>
                    <td style="background:#2563eb;padding:18px 24px;text-align:center;">
                        <h2 style="margin:0;color:#ffffff;font-size:18px;">{{ config('app.name', 'VidyaSetu') }} Support</h2>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;color:#333333;">
                        <p style="margin:0 0 12px 0;font-size:16px;">Hello{{ $recipientName !== '' ? ', '.$recipientName : '' }},</p>
                        <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">{{ $intro }}</p>
                        <table cellpadding="0" cellspacing="0" style="width:100%;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;margin:0 0 20px 0;">
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;">Ticket</td>
                                <td style="padding:10px 14px;font-size:14px;font-weight:bold;">{{ $publicId }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;">Subject</td>
                                <td style="padding:10px 14px;font-size:14px;">{{ $ticketSubject }}</td>
                            </tr>
                        </table>
                        <p style="margin:0;text-align:center;">
                            <a href="{{ $actionUrl }}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:bold;">Open ticket</a>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
