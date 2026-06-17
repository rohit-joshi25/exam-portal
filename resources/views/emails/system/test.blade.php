@component('mail::message')
# Email Configuration Test

This is a test email to verify your SMTP settings.

If you have received this email, it means your configuration is working correctly.

Thanks,<br>
{{ config('app.name', 'VidyaSetu') }}
@endcomponent
