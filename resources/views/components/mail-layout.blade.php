@props(['locale' => 'hi'])
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:0;background-color:#F7F5F0;font-family:Inter,'Noto Sans Devanagari',Arial,sans-serif;color:#1B2433;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F5F0;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background-color:#FFFFFF;border:1px solid #D9DEE7;border-radius:10px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#12305A;padding:18px 24px;color:#FFFFFF;">
                            <div style="font-size:17px;font-weight:700;">{{ __('booking.office_name_hi') }}</div>
                            <div style="font-size:13px;color:#DCE6F4;margin-top:2px;">{{ __('booking.office_name_en') }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;font-size:15px;line-height:1.6;color:#1B2433;">
                            {{ $slot }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 24px;background-color:#F7F5F0;border-top:1px solid #D9DEE7;font-size:12px;color:#36445C;">
                            {{ __('booking.mail.footer', [], $locale) }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
