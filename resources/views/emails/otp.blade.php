<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Akun Raxy Garage</title>
</head>
<body style="margin:0;padding:0;background:#eef2f7;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#eef2f7;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="padding:28px 32px;background:#0f172a;color:#ffffff;">
                            <div style="font-size:11px;font-weight:bold;letter-spacing:3px;text-transform:uppercase;color:#93c5fd;">Verifikasi Email</div>
                            <div style="margin-top:8px;font-size:26px;font-weight:bold;letter-spacing:1px;">RAXY GARAGE</div>
                            <div style="margin-top:5px;font-size:13px;color:#cbd5e1;">Aktivasi akun pelanggan</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 12px;font-size:16px;">Halo <strong>{{ $user->name }}</strong>,</p>
                            <p style="margin:0 0 22px;font-size:14px;line-height:1.7;color:#475569;">
                                Terima kasih telah mendaftar di Raxy Garage. Masukkan kode berikut pada halaman verifikasi untuk mengaktifkan akun Anda.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 22px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;">
                                <tr>
                                    <td align="center" style="padding:22px 12px;">
                                        <div style="font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;color:#64748b;">Kode OTP</div>
                                        <div style="margin-top:8px;font-family:'Courier New',monospace;font-size:36px;font-weight:bold;letter-spacing:8px;color:#0f172a;">{{ $otp }}</div>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:20px;background:#eff6ff;border-left:4px solid #0b7ec4;">
                                <tr>
                                    <td style="padding:13px 15px;font-size:13px;line-height:1.6;color:#334155;">
                                        Kode berlaku selama <strong>15 menit</strong>. Demi keamanan, jangan bagikan kode ini kepada siapa pun.
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
                                Jika Anda tidak merasa mendaftar, abaikan email ini. Akun tidak akan aktif tanpa verifikasi.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 32px;background:#f8fafc;border-top:1px solid #e2e8f0;text-align:center;font-size:12px;line-height:1.6;color:#64748b;">
                            <strong style="color:#0f172a;">RAXY GARAGE</strong><br>
                            Email otomatis untuk verifikasi pendaftaran akun.<br>
                            &copy; {{ now()->year }} Raxy Garage
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
