<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Asetra — Reset kata sandi</title>
    <style>
        @media only screen and (max-width: 480px) {
            .outer-pad { padding: 12px 8px !important; }
            .content-pad { padding: 24px 20px !important; }
            .header-pad { padding: 22px 20px !important; }
            .email-title { font-size: 26px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#edf0f5;color:#27344b;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">
    <div style="display:none;max-height:0;max-width:0;overflow:hidden;opacity:0;mso-hide:all;">Atur kata sandi Asetra Anda. Link berlaku {{ $minutes }} menit dan hanya dapat digunakan satu kali.</div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#edf0f5" style="width:100%;background-color:#edf0f5;">
        <tr><td align="center" class="outer-pad" style="padding:32px 16px;">
            <!--[if mso]><table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0"><tr><td><![endif]-->
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;table-layout:fixed;border-collapse:separate;">
                <tr><td bgcolor="#182138" class="header-pad" style="background-color:#182138;padding:28px 32px;border-radius:12px 12px 0 0;">
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                        <tr>
                            @if (is_readable(public_path('images/subang.png')))
                                <td width="60" valign="middle" style="width:60px;padding-right:14px;">
                                    <img src="{{ $message->embed(public_path('images/subang.png')) }}" width="48" height="54" alt="Lambang Kabupaten Subang" style="display:block;width:48px;height:54px;border:0;">
                                </td>
                            @endif
                            <td valign="middle" style="font-family:Arial,Helvetica,sans-serif;">
                                <div style="font-size:11px;line-height:16px;letter-spacing:1px;font-weight:bold;color:#c4cde1;">PEMERINTAH DAERAH</div>
                                <div style="font-size:19px;line-height:25px;font-weight:bold;color:#ffffff;">KABUPATEN SUBANG</div>
                            </td>
                        </tr>
                    </table>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:22px;border-top:1px solid #39465f;">
                        <tr><td style="padding-top:19px;">
                            <div style="font-size:31px;line-height:34px;font-weight:bold;letter-spacing:-1px;color:#ffffff;">asetra.</div>
                            <div style="margin-top:5px;font-size:10px;line-height:15px;font-weight:bold;letter-spacing:1.2px;color:#b9c5df;">MANAJEMEN ASET UNIT KERJA</div>
                        </td></tr>
                    </table>
                </td></tr>
                <tr><td bgcolor="#ffffff" class="content-pad" style="background-color:#ffffff;padding:32px;border-left:1px solid #dce2eb;border-right:1px solid #dce2eb;">
                    <p style="margin:0 0 10px;text-align:center;font-size:11px;line-height:16px;letter-spacing:1.5px;font-weight:bold;color:#555cc0;">PEMULIHAN AKUN</p>
                    <h1 class="email-title" style="margin:0 0 7px;text-align:center;font-size:30px;line-height:1.25;color:#182138;letter-spacing:-0.6px;">Reset kata sandi</h1>
                    <p style="margin:0 0 28px;text-align:center;font-size:14px;line-height:21px;color:#64748b;">Permintaan pemulihan akses akun Asetra</p>
                    <p style="margin:0 0 12px;font-size:15px;line-height:23px;font-weight:bold;color:#182138;">Yth. Pengguna Asetra,</p>
                    <p style="margin:0 0 24px;font-size:15px;line-height:24px;color:#334155;">Anda atau administrator mengajukan reset kata sandi untuk akun Asetra Anda. Gunakan tombol berikut untuk membuat kata sandi baru.</p>
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
                        <tr><td align="center" bgcolor="#555cc0" style="background-color:#555cc0;border-radius:8px;mso-padding-alt:15px 24px;">
                            <a href="{{ $resetUrl }}" style="display:inline-block;padding:15px 24px;border:1px solid #555cc0;border-radius:8px;font-size:15px;line-height:20px;font-weight:bold;color:#ffffff;text-decoration:none;mso-padding-alt:0;">Atur kata sandi baru</a>
                        </td></tr>
                    </table>
                    <p style="margin:16px 0 26px;text-align:center;font-size:13px;line-height:20px;color:#526174;">Berlaku <strong>{{ $minutes }} menit</strong> &middot; Satu kali penggunaan</p>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-top:1px solid #e2e8f0;">
                        <tr><td style="padding-top:22px;">
                            <h2 style="margin:0 0 10px;font-size:16px;line-height:23px;color:#182138;">Ketentuan kata sandi baru</h2>
                            <ul style="margin:0 0 23px;padding-left:20px;font-size:14px;line-height:24px;color:#334155;">
                                <li>Minimal 12 karakter</li>
                                <li>Minimal satu huruf kapital dan satu huruf kecil</li>
                                <li>Minimal satu angka</li>
                                <li>Minimal satu simbol</li>
                                <li>Maksimal 72 byte</li>
                            </ul>
                        </td></tr>
                    </table>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#f3f5f9" style="background-color:#f3f5f9;border:1px solid #e0e5ee;border-radius:8px;">
                        <tr><td style="padding:16px;">
                            <h2 style="margin:0 0 8px;font-size:14px;line-height:20px;color:#182138;">Informasi keamanan</h2>
                            <p style="margin:0;font-size:13px;line-height:21px;color:#475569;">Jika Anda tidak meminta reset, abaikan email ini. Jangan membagikan link reset kepada siapa pun. Kata sandi lama tetap berlaku sampai reset berhasil.</p>
                        </td></tr>
                    </table>
                    <p style="margin:24px 0 20px;font-size:14px;line-height:22px;color:#334155;">Salam,<br><strong>Tim Pengelola Asetra</strong></p>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-top:1px solid #e2e8f0;table-layout:fixed;">
                        <tr><td style="padding-top:18px;">
                            <p style="margin:0 0 8px;font-size:12px;line-height:18px;color:#64748b;">Jika tombol tidak berfungsi, salin alamat berikut ke browser Anda:</p>
                            <p style="margin:0;font-size:12px;line-height:19px;word-break:break-all;overflow-wrap:anywhere;"><a href="{{ $resetUrl }}" style="color:#454db2;word-break:break-all;overflow-wrap:anywhere;text-decoration:underline;">{{ $resetUrl }}</a></p>
                        </td></tr>
                    </table>
                </td></tr>
                <tr><td align="center" bgcolor="#182138" class="header-pad" style="background-color:#182138;padding:24px 32px;border-radius:0 0 12px 12px;">
                    <p style="margin:0;font-size:13px;line-height:20px;font-weight:bold;color:#ffffff;">Dinas Komunikasi dan Informatika</p>
                    <p style="margin:2px 0 16px;font-size:12px;line-height:19px;color:#b9c5df;">Pemerintah Kabupaten Subang</p>
                    <p style="margin:0;border-top:1px solid #39465f;padding-top:15px;font-size:11px;line-height:18px;color:#b9c5df;">Email ini dikirim secara otomatis. Mohon tidak membalas pesan ini.<br>&copy; {{ date('Y') }} Asetra</p>
                </td></tr>
            </table>
            <!--[if mso]></td></tr></table><![endif]-->
        </td></tr>
    </table>
</body>
</html>
