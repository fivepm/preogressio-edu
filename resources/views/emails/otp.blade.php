<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode OTP Progressio Edu</title>
</head>
<body style="margin:0;padding:0;background-color:#F3F6FA;color:#0F2438;font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F3F6FA;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:540px;background-color:#FFFFFF;border:1px solid #D4E0EE;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="height:4px;background-color:#F4A93C;font-size:0;line-height:0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="background-color:#003461;padding:24px 28px;">
                            <p style="margin:0;font-family:'Poppins',-apple-system,BlinkMacSystemFont,'Segoe UI',Arial,sans-serif;font-size:20px;font-weight:700;color:#FFFFFF;letter-spacing:-0.01em;">
                                Progressio Edu Solutions
                            </p>
                            <p style="margin:4px 0 0;font-size:13px;color:#EAF1F8;">
                                Progress Today, Success Tomorrow
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 12px;font-family:'Poppins',-apple-system,BlinkMacSystemFont,'Segoe UI',Arial,sans-serif;font-size:20px;font-weight:700;color:#003461;">
                                {{ $purpose === \App\Models\EmailOtp::PURPOSE_RESET ? 'Kode Reset Password' : 'Kode Verifikasi Email' }}
                            </h1>

                            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#334155;">
                                Halo {{ $user->name }},
                            </p>

                            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">
                                @if ($purpose === \App\Models\EmailOtp::PURPOSE_RESET)
                                    Gunakan kode OTP berikut untuk mengatur ulang password akun Progressio Edu milikmu:
                                @else
                                    Terima kasih telah mendaftar di Progressio Edu Solutions. Gunakan kode OTP berikut untuk memverifikasi alamat email akunmu:
                                @endif
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;">
                                <tr>
                                    <td align="center" style="background-color:#F3F6FA;border:1px solid #D4E0EE;border-radius:10px;padding:18px 16px;">
                                        <span style="font-family:'Poppins',ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:32px;font-weight:700;letter-spacing:8px;color:#003461;">
                                            {{ $code }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334155;">
                                Kode ini berlaku selama <strong>{{ $expiresMinutes }} menit</strong> dan hanya dapat dicoba maksimal 5 kali.
                            </p>

                            <p style="margin:0;font-size:13px;line-height:1.6;color:#52637A;">
                                Jangan bagikan kode ini kepada siapa pun. Jika kamu tidak merasa meminta kode ini, silakan abaikan email ini.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="border-top:1px solid #D4E0EE;background-color:#F3F6FA;padding:16px 28px;">
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#52637A;">
                                Email ini dikirim otomatis oleh sistem Progressio Edu Solutions. Mohon tidak membalas email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
