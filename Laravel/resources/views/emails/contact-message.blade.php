<!DOCTYPE html>
<html lang="{{ current_locale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('mail.contact_admin_heading') }}</title>
</head>
<body style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f8fafc;color:#0f172a;padding:24px;margin:0;">
    <div style="max-width:580px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:30px;">
        <div style="margin-bottom:20px;">
            <span style="display:inline-block;padding:4px 10px;border-radius:9999px;background:#f0fdfa;border:1px solid #99f6e4;color:#0f766e;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;">
                {{ $contactMessage->localizedCategoryLabel() }}
            </span>
        </div>

        <h1 style="margin:0 0 6px;font-size:20px;font-weight:600;color:#0f172a;">
            {{ __('mail.contact_admin_heading') }}
        </h1>
        <p style="margin:0 0 20px;font-size:13px;color:#64748b;line-height:1.5;">
            {{ __('mail.contact_admin_intro', ['inbox' => $recipientEmail]) }}
        </p>

        <table style="width:100%;font-size:13px;border-collapse:collapse;margin-bottom:20px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
            <tr>
                <td style="padding:10px 14px;color:#64748b;width:130px;border-bottom:1px solid #e2e8f0;">{{ __('mail.contact_field_name') }}</td>
                <td style="padding:10px 14px;color:#0f172a;font-weight:600;border-bottom:1px solid #e2e8f0;">{{ $contactMessage->name }}</td>
            </tr>
            <tr>
                <td style="padding:10px 14px;color:#64748b;border-bottom:1px solid #e2e8f0;">{{ __('mail.contact_field_email') }}</td>
                <td style="padding:10px 14px;color:#0f172a;font-family:monospace;border-bottom:1px solid #e2e8f0;">{{ $contactMessage->email }}</td>
            </tr>
            @if($contactMessage->whatsapp)
            <tr>
                <td style="padding:10px 14px;color:#64748b;border-bottom:1px solid #e2e8f0;">WhatsApp</td>
                <td style="padding:10px 14px;color:#0f172a;font-family:monospace;border-bottom:1px solid #e2e8f0;">{{ $contactMessage->whatsapp }}</td>
            </tr>
            @endif
            <tr>
                <td style="padding:10px 14px;color:#64748b;">{{ __('mail.contact_field_subject') }}</td>
                <td style="padding:10px 14px;color:#0f172a;font-weight:600;">{{ $contactMessage->subject }}</td>
            </tr>
        </table>

        <div style="background:#ffffff;border:1px solid #cbd5e1;border-radius:12px;padding:18px;margin-bottom:22px;font-size:14px;color:#1e293b;line-height:1.65;">
            {!! nl2br(e($contactMessage->message)) !!}
        </div>

        <p style="margin:0 0 18px;">
            <a href="{{ lroute('admin.messages.show', ['contactMessage' => $contactMessage->id]) }}"
               style="display:inline-block;background:#0f766e;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:600;font-size:13px;">
                {{ __('mail.contact_admin_cta') }}
            </a>
        </p>

        <div style="border-top:1px solid #f1f5f9;padding-top:14px;font-size:11px;color:#94a3b8;line-height:1.5;">
            {{ __('mail.contact_admin_footer', ['locale' => strtoupper($contactMessage->locale), 'ip' => $contactMessage->ip_address ?: '-']) }}
        </div>
    </div>
</body>
</html>
