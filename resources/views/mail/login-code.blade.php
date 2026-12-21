<!doctype html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>{{ __('auth.mail.subject') }}</title>
</head>

<body style="margin:0; padding:24px; background:#f5f5f4; font-family:Tahoma, Arial, sans-serif; color:#1c1917;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
        style="max-width:520px; margin:0 auto; background:#ffffff; border:1px solid #e7e5e4; border-radius:10px;">
        <tr>
            <td style="padding:28px 26px;">
                <h1 style="margin:0 0 14px; font-size:20px; font-weight:700; color:#1c1917;">
                    {{ __('auth.mail.greeting') }}</h1>
                <p style="margin:0 0 20px; font-size:15px; line-height:1.9; color:#44403c;">
                    {{ __('auth.mail.intro') }}</p>

                <p style="margin:0 0 6px; font-size:13px; color:#78716c;">{{ __('auth.mail.code_label') }}</p>
                <p style="margin:0 0 20px;">
                    <span
                        style="display:inline-block; padding:10px 18px; font-size:26px; font-weight:700; letter-spacing:6px; direction:ltr; color:#1c1917; background:#fafaf9; border:1px solid #e7e5e4; border-radius:8px;">{{ $code }}</span>
                </p>

                @if ($link)
                    <p style="margin:0 0 8px; font-size:13px; color:#78716c;">{{ __('auth.mail.or') }}</p>
                    <p style="margin:0 0 20px;">
                        <a href="{{ $link }}"
                            style="display:inline-block; padding:11px 22px; font-size:15px; font-weight:700; color:#ffffff; background:#b8860b; border-radius:8px; text-decoration:none;">{{ __('auth.mail.link_label') }}</a>
                    </p>

                    <p style="margin:0 0 20px; font-size:13px; line-height:1.9; color:#78716c; word-break:break-all;">
                        {{ __('auth.mail.link_fallback') }}<br>
                        <a href="{{ $link }}" style="color:#78716c;">{{ $link }}</a>
                    </p>
                @endif

                <p style="margin:0; font-size:12px; line-height:1.9; color:#a8a29e;">
                    {{ __('auth.mail.ignore', ['minutes' => config('auth.login.code_ttl')]) }}</p>
            </td>
        </tr>
    </table>

    <p style="max-width:520px; margin:14px auto 0; font-size:11px; color:#a8a29e; text-align:center;">
        اکرز دیجی گلد</p>
</body>

</html>
