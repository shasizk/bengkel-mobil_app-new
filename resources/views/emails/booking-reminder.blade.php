<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengingat Booking - RAXY GARAGE</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .header {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 16px;
            font-weight: 600;
        }
        .content {
            padding: 30px 20px;
        }
        .greeting {
            margin-bottom: 20px;
            font-size: 16px;
        }
        .greeting strong {
            color: #0f172a;
        }
        .alert-box {
            background-color: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .alert-box strong {
            color: #92400e;
            font-size: 15px;
        }
        .section {
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 12px;
            border-bottom: 2px solid #e5edf7;
            padding-bottom: 8px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .info-item {
            padding: 12px;
            background-color: #f9fafb;
            border-left: 4px solid #f59e0b;
            border-radius: 4px;
        }
        .info-label {
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 4px;
        }
        .info-value {
            font-size: 15px;
            font-weight: 600;
            color: #1f2937;
        }
        .countdown {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border: 2px solid #f59e0b;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin: 20px 0;
        }
        .countdown-number {
            font-size: 36px;
            font-weight: 700;
            color: #d97706;
        }
        .countdown-text {
            font-size: 14px;
            color: #92400e;
            margin-top: 5px;
        }
        .checklist {
            list-style: none;
            font-size: 14px;
            line-height: 1.8;
        }
        .checklist li {
            padding: 10px 0;
            border-bottom: 1px solid #e5edf7;
        }
        .checklist li:last-child {
            border-bottom: none;
        }
        .checklist li:before {
            content: "✓ ";
            color: #10b981;
            font-weight: 700;
            margin-right: 8px;
        }
        .action-section {
            background-color: #f0f9ff;
            padding: 20px;
            border-radius: 6px;
            text-align: center;
            margin: 25px 0;
        }
        .action-button {
            display: inline-block;
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            padding: 12px 30px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .action-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
        }
        .contact-info {
            background-color: #f3f4f6;
            padding: 15px;
            border-radius: 6px;
            font-size: 14px;
            text-align: center;
        }
        .footer {
            background-color: #f9fafb;
            border-top: 1px solid #e5edf7;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #6b7280;
        }
        .footer-logo {
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
        }
        @media (max-width: 600px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            .container {
                border-radius: 0;
            }
            .countdown-number {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>⏰ PENGINGAT BOOKING</h1>
            <p>Jangan Lupa Jadwal Anda!</p>
        </div>

        <!-- Content -->
        <div class="content">
            <!-- Greeting -->
            <div class="greeting">
                Halo <strong>{{ $booking->user->name ?? 'Pelanggan' }}</strong>,<br>
                Ini adalah pengingat untuk jadwal booking Anda di RAXY GARAGE.
            </div>

            <!-- Alert Box -->
            <div class="alert-box">
                <strong>⚠️ Jadwal Booking Anda segera tiba!</strong>
            </div>

            <!-- Countdown -->
            <div class="countdown">
                <div class="countdown-number">
                    @if($hoursUntilBooking >= 24)
                        {{ intdiv($hoursUntilBooking, 24) }} Hari
                    @else
                        {{ $hoursUntilBooking }} Jam
                    @endif
                </div>
                <div class="countdown-text">Waktu yang tersisa hingga jadwal booking Anda</div>
            </div>

            <!-- Booking Details -->
            <div class="section">
                <div class="section-title">📋 Detail Booking Anda</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Tanggal Booking</div>
                        <div class="info-value">{{ \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Jam Booking</div>
                        <div class="info-value">{{ $booking->booking_time }} WIB</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Plat Nomor</div>
                        <div class="info-value">{{ $booking->vehicle->license_plate ?? '-' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Merek / Model</div>
                        <div class="info-value">{{ $booking->vehicle->brand ?? '' }} {{ $booking->vehicle->model ?? '-' }}</div>
                    </div>
                </div>
            </div>

            <!-- Services -->
            <div class="section">
                <div class="section-title">🔧 Layanan yang Dipesan</div>
                <ul class="checklist">
                    @forelse($booking->services as $item)
                        <li>{{ $item->service->service_name ?? 'Layanan' }} - <strong>Rp {{ number_format($item->price ?? 0, 0, ',', '.') }}</strong></li>
                    @empty
                        <li style="border-bottom: none;">Tidak ada layanan yang terdaftar</li>
                    @endforelse
                </ul>
            </div>

            <!-- Preparation Checklist -->
            <div class="section">
                <div class="section-title">✅ Siapkan Sebelum Datang</div>
                <ul class="checklist">
                    <li>Pastikan kendaraan Anda dalam kondisi prima</li>
                    <li>Siapkan dokumen kendaraan (STNK, SIM)</li>
                    <li>Tiba 10-15 menit sebelum jadwal booking</li>
                    <li>Hubungi kami jika ada perubahan jadwal</li>
                </ul>
            </div>

            <!-- Contact Info -->
            <div class="contact-info">
                <strong>Hubungi kami jika ada pertanyaan:</strong><br>
                📞 Telepon: (Nomor yang tersedia)<br>
                📧 Email: info@raxygarage.com<br>
                📍 Lokasi: (Alamat workshop)
            </div>

            <!-- Action Section -->
            <div class="action-section">
                <p style="font-size: 14px; margin-bottom: 15px;">
                    Jika ada perubahan jadwal atau pertanyaan lain, silakan hubungi kami segera.
                </p>
                <p style="font-size: 12px; color: #6b7280;">
                    Terima kasih telah mempercayakan kendaraan Anda kepada kami!
                </p>
            </div>

            <!-- Important Notes -->
            <div class="section">
                <div class="section-title">📝 Catatan Penting</div>
                <ul class="checklist">
                    <li>Estimasi waktu pengerjaan adalah 2 jam dari jadwal booking</li>
                    <li>Kami akan menginformasikan progress pekerjaan secara berkala</li>
                    <li>Pembayaran dapat dilakukan setelah pekerjaan selesai</li>
                    <li>Jika ada masalah tambahan, kami akan berkomunikasi dengan Anda</li>
                </ul>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-logo">RAXY GARAGE</div>
            <p>Kami siap melayani kendaraan Anda dengan sebaik-baiknya 🚗</p>
            <p style="margin-top: 15px; border-top: 1px solid #d1d5db; padding-top: 15px;">
                Email otomatis - Jangan membalas email ini. Untuk bantuan, hubungi customer service kami.
            </p>
        </div>
    </div>
</body>
</html>
