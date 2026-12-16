<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Konfirmasi Percobaan Login</title>
    </head>
    <body style="margin: 0; padding: 0; background-color: #f4f4f5; font-family: Arial, Helvetica, sans-serif; color: #18181b;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f4f5; padding: 24px 12px;">
            <tr>
                <td align="center">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; background-color: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #e4e4e7;">
                        <tr>
                            <td style="background-color: #18181b; padding: 20px 28px;">
                                <p style="margin: 0; color: #fbbf24; font-size: 13px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase;">
                                    {{ config('app.name') }}
                                </p>
                                <h1 style="margin: 8px 0 0; color: #ffffff; font-size: 20px; line-height: 1.4;">
                                    Konfirmasi percobaan login
                                </h1>
                            </td>
                        </tr>

                        <tr>
                            <td style="padding: 28px;">
                                <p style="margin: 0 0 16px; font-size: 15px; line-height: 1.6;">
                                    Halo <strong>{{ $userName }}</strong>,
                                </p>
                                <p style="margin: 0 0 20px; font-size: 15px; line-height: 1.6;">
                                    Kami mendeteksi percobaan login ke akun Anda. Jika ini memang Anda, tekan
                                    <strong>Ya, Itu Saya</strong> untuk melanjutkan. Kode OTP 6 digit akan dikirim ke email ini.
                                </p>

                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #fafafa; border: 1px solid #e4e4e7; border-radius: 8px; margin-bottom: 24px;">
                                    <tr>
                                        <td style="padding: 16px 18px;">
                                            <p style="margin: 0 0 10px; font-size: 12px; font-weight: bold; color: #71717a; text-transform: uppercase; letter-spacing: 0.6px;">
                                                Detail login
                                            </p>
                                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size: 14px; line-height: 1.6;">
                                                <tr>
                                                    <td style="padding: 3px 0; color: #71717a; width: 110px;">Email</td>
                                                    <td style="padding: 3px 0; color: #18181b; font-weight: bold;">{{ $email }}</td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 3px 0; color: #71717a;">Waktu</td>
                                                    <td style="padding: 3px 0; color: #18181b;">{{ $attemptedAt->format('d M Y, H:i') }}</td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 3px 0; color: #71717a;">Alamat IP</td>
                                                    <td style="padding: 3px 0; color: #18181b;">{{ $ipAddress ?: 'Tidak diketahui' }}</td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 3px 0; color: #71717a; vertical-align: top;">Perangkat</td>
                                                    <td style="padding: 3px 0; color: #18181b;">{{ $userAgent ?: 'Tidak diketahui' }}</td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>

                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td style="padding: 0 6px 12px 0;" width="50%">
                                            <a href="{{ $approveUrl }}" target="_self" style="display: block; background-color: #16a34a; color: #ffffff; text-decoration: none; text-align: center; font-size: 14px; font-weight: bold; padding: 13px 16px; border-radius: 8px;">
                                                Ya, Itu Saya
                                            </a>
                                        </td>
                                        <td style="padding: 0 0 12px 6px;" width="50%">
                                            <a href="{{ $rejectUrl }}" target="_self" style="display: block; background-color: #dc2626; color: #ffffff; text-decoration: none; text-align: center; font-size: 14px; font-weight: bold; padding: 13px 16px; border-radius: 8px;">
                                                Bukan, Itu Bukan Saya
                                            </a>
                                        </td>
                                    </tr>
                                </table>

                                <p style="margin: 12px 0 0; font-size: 13px; line-height: 1.6; color: #71717a;">
                                    Tautan ini hanya berlaku selama {{ $expiresInMinutes }} menit dan hanya dapat digunakan satu kali.
                                    Abaikan email ini jika Anda tidak merasa melakukan percobaan login.
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <td style="background-color: #fafafa; border-top: 1px solid #e4e4e7; padding: 16px 28px;">
                                <p style="margin: 0; font-size: 12px; line-height: 1.6; color: #a1a1aa;">
                                    Jika tombol tidak berfungsi, salin tautan berikut ke browser Anda:
                                </p>
                                <p style="margin: 8px 0 0; font-size: 12px; line-height: 1.6; word-break: break-all; color: #2563eb;">
                                    Setujui: {{ $approveUrl }}
                                </p>
                                <p style="margin: 4px 0 0; font-size: 12px; line-height: 1.6; word-break: break-all; color: #2563eb;">
                                    Tolak: {{ $rejectUrl }}
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
</html>
