<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Exam published</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:30px 0;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:8px;overflow:hidden;">
                <tr>
                    <td style="background:#3386b7;padding:18px 24px;text-align:center;">
                        <h2 style="margin:0;color:#ffffff;font-size:20px;">
                            {{ $isMock ? 'New mock exam available' : 'New exam published' }}
                        </h2>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;color:#333;font-size:14px;line-height:1.6;">
                        <p style="margin:0 0 12px 0;">Hello, <strong>{{ $studentName }}</strong></p>
                        <p style="margin:0 0 12px 0;">
                            A new {{ $isMock ? 'mock exam' : 'exam' }}
                            <strong>{{ $examTitle }}</strong>
                            @if($subject !== '') for subject <strong>{{ $subject }}</strong>@endif
                            @if($className !== '') ({{ $className }})@endif
                            has been published by {{ $schoolName }}.
                        </p>
                        <p style="margin:16px 0 0 0;">
                            Log in to the student portal to view it:
                            <a href="{{ $loginUrl }}">{{ $loginUrl }}</a>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
