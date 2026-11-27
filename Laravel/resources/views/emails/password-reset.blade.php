<!DOCTYPE html>
<html lang="{{ current_locale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('mail.reset_title') }}</title>
</head>
<body style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f8fafc;color:#0f172a;padding:24px;">
    <div style="max-width:540px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;">
        <h2 style="margin:0 0 12px;font-size:18px;color:#0f172a;">{{ __('mail.reset_heading') }}</h2>
        <p style="margin:0 0 14px;font-size:14px;color:#475569;line-height:1.6;">
            {!! __('mail.reset_intro', ['name' => e($recipientName)]) !!}
        </p>
        <p style="margin:20px 0;">
            <a href="{{ $resetUrl }}" style="display:inline-block;background:#0f766e;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:10px 18px;border-radius:8px;">
                {{ __('mail.reset_cta') }}
            </a>
        </p>
        <p style="margin:0;font-size:12px;color:#64748b;line-height:1.6;">
            {{ __('mail.reset_expiry') }}
        </p>
    </div>
</body>
</html>
