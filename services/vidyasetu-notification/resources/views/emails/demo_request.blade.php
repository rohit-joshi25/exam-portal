<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>New Demo Request</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:30px 0;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:8px;overflow:hidden;">
                <tr>
                    <td style="background:#0f766e;padding:18px 24px;text-align:center;">
                        <h2 style="margin:0;color:#ffffff;font-size:20px;">New Demo Request</h2>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;color:#333;font-size:14px;line-height:1.6;">
                        <p style="margin:0 0 16px 0;">A new request for a demo was submitted through the website.</p>
                        <table cellpadding="0" cellspacing="0" style="width:100%;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;margin:0 0 16px 0;">
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;width:130px;">Name</td>
                                <td style="padding:10px 14px;font-size:14px;">{{ $name }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Email</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;"><a href="mailto:{{ $email }}">{{ $email }}</a></td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Institution</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $institution }}</td>
                            </tr>
                            @if($phone !== '')
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Phone</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $phone }}</td>
                            </tr>
                            @endif
                            @if($role !== '')
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;">Role</td>
                                <td style="padding:10px 14px;font-size:14px;border-top:1px solid #e5e7eb;">{{ $role }}</td>
                            </tr>
                            @endif
                        </table>
                        @if($messageText !== '')
                        <p style="margin:0 0 8px 0;font-weight:bold;">Message</p>
                        <p style="margin:0;padding:12px 14px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;white-space:pre-wrap;">{{ $messageText }}</p>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
