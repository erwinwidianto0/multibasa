<!DOCTYPE html>
<html lang="{{ current_locale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('mail.contact_reply_subject', ['subject' => $contactMessage->subject]) }}</title>
</head>
<body style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f8fafc;color:#0f172a;padding:24px;margin:0;">
    <div style="max-width:580px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:30px;">
        <h1 style="margin:0 0 8px;font-size:20px;font-weight:600;color:#0f172a;">
            {{ __('mail.contact_reply_greeting', ['name' => $contactMessage->name]) }}
        </h1>
        <p style="margin:0 0 18px;font-size:13px;color:#64748b;line-height:1.5;">
            {{ __('mail.contact_reply_intro', ['subject' => $contactMessage->subject]) }}
        </p>

        <div style="background:#f0fdfa;border:1px solid #99f6e4;border-radius:12px;padding:18px;margin-bottom:22px;font-size:14px;color:#0f172a;line-height:1.65;">
            {!! nl2br(e($replyBody)) !!}
        </div>

        <div style="border-left:3px solid #cbd5e1;padding-left:14px;margin-bottom:20px;color:#64748b;font-size:12px;line-height:1.6;">
            <strong style="color:#475569;">{{ __('mail.contact_reply_original') }}</strong><br>
            {!! nl2br(e($contactMessage->message)) !!}
        </div>

        <div style="border-top:1px solid #f1f5f9;padding-top:14px;font-size:11px;color:#94a3b8;line-height:1.5;">
            {{ __('mail.contact_reply_footer', ['sender' => $senderName]) }}
        </div>
    </div>
</body>
</html>
