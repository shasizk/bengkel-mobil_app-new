<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - RAXY GARAGE</title>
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
            background: linear-gradient(135deg, #0f172a, #14532d);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 14px;
            opacity: 0.9;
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
            border-left: 4px solid #0b7ec4;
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
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        .invoice-table th {
            background-color: #f3f4f6;
            padding: 12px 10px;
            text-align: left;
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            border-bottom: 2px solid #e5edf7;
        }
        .invoice-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #e5edf7;
            font-size: 14px;
        }
        .invoice-table tr:last-child td {
            border-bottom: none;
        }
        .text-right {
            text-align: right;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-primary {
            background-color: #dbeafe;
            color: #0369a1;
        }
        .total-row {
            background-color: #f0f9ff;
            font-weight: 700;
        }
        .summary {
            background-color: #f0f9ff;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 15px;
        }
        .summary-row:last-child {
            margin-bottom: 0;
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
            border-top: 2px solid #bfdbfe;
            padding-top: 12px;
        }
        .action-section {
            background-color: #f3f4f6;
            padding: 20px;
            border-radius: 6px;
            text-align: center;
            margin: 25px 0;
        }
        .action-text {
            font-size: 14px;
            margin-bottom: 15px;
            color: #1f2937;
        }
        .action-button {
            display: inline-block;
            background: linear-gradient(135deg, #0b7ec4, #0d6a99);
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
            box-shadow: 0 4px 12px rgba(11, 126, 196, 0.3);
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
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>🚗 RAXY GARAGE</h1>
            <p>Invoice Booking Service</p>
        </div>

        <!-- Content -->
        <div class="content">
            <!-- Greeting -->
            <div class="greeting">
                Halo <strong>{{ $transaction->booking->user->name ?? 'Pelanggan' }}</strong>,<br>
                Terima kasih telah mempercayakan kendaraan Anda kepada kami. Berikut adalah detail invoice booking Anda:
            </div>

            <!-- Booking Info -->
            <div class="section">
                <div class="section-title">📋 Informasi Booking</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">No. Invoice</div>
                        <div class="info-value">#TRX-{{ $transaction->id }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Kode Bayar</div>
                        <div class="info-value">{{ $transaction->payment->payment_code ?? '-' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tanggal Booking</div>
                        <div class="info-value">{{ \Carbon\Carbon::parse($transaction->booking->booking_date)->format('d M Y') }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Jam Booking</div>
                        <div class="info-value">{{ $transaction->booking->booking_time }}</div>
                    </div>
                </div>
            </div>

            <!-- Vehicle Info -->
            <div class="section">
                <div class="section-title">🚙 Detail Kendaraan</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Plat Nomor</div>
                        <div class="info-value">{{ $transaction->booking->vehicle->license_plate ?? '-' }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Merek / Model</div>
                        <div class="info-value">{{ $transaction->booking->vehicle->brand ?? '' }} {{ $transaction->booking->vehicle->model ?? '-' }}</div>
                    </div>
                </div>
            </div>

            <!-- Services -->
            <div class="section">
                <div class="section-title">🔧 Layanan</div>
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th class="text-right">Harga</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaction->booking->services as $item)
                            <tr>
                                <td>{{ $item->service->service_name ?? 'Layanan' }}</td>
                                <td class="text-right">Rp {{ number_format($item->price ?? 0, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" style="text-align: center; color: #9ca3af;">Tidak ada layanan</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Payment Summary -->
            <div class="summary">
                <div class="summary-row">
                    <span>Total Layanan:</span>
                    <span>Rp {{ number_format($transaction->total_service ?? 0, 0, ',', '.') }}</span>
                </div>
                @if(($transaction->total_sparepart ?? 0) > 0)
                    <div class="summary-row">
                        <span>Total Sparepart:</span>
                        <span>Rp {{ number_format($transaction->total_sparepart, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="summary-row">
                    <span>GRAND TOTAL:</span>
                    <span>Rp {{ number_format($transaction->grand_total ?? $transaction->total_service, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="action-section">
                <div class="action-text">
                    <strong>Invoice resmi tersedia sebagai lampiran PDF</strong>
                </div>
                <p style="font-size: 14px; margin: 10px 0; color: #1f2937;">
                    Unduh lampiran <strong>invoice-{{ $transaction->id }}.pdf</strong> untuk menyimpan atau mencetak invoice dengan rincian jasa, sparepart, dan total tagihan.
                </p>
            </div>

            <!-- Payment Status -->
            <div class="section">
                <div class="section-title">💳 Status Pembayaran</div>
                <div class="info-item">
                    <div class="info-label">Metode Pembayaran</div>
                    <div class="info-value">
                        @php
                            $method = $transaction->payment->payment_method ?? 'cash';
                            $methodText = [
                                'cash' => 'Tunai (Cash)',
                                'transfer' => 'Transfer Bank',
                                'qris' => 'QRIS'
                            ][$method] ?? $method;
                        @endphp
                        <span class="badge badge-primary">{{ $methodText }}</span>
                    </div>
                </div>
            </div>

            <!-- Call to Action -->
            <div class="action-section">
                <div class="action-text">
                    Untuk pertanyaan atau informasi lebih lanjut, silakan hubungi kami:
                </div>
                <p style="font-size: 14px; margin: 10px 0;">
                    <strong>📞 Telepon:</strong> (Nomor yang tersedia)<br>
                    <strong>📧 Email:</strong> info@raxygarage.com<br>
                    <strong>📍 Lokasi:</strong> (Alamat workshop)
                </p>
            </div>

            <!-- Important Notes -->
            <div class="section">
                <div class="section-title">⚠️ Informasi Penting</div>
                <ul style="font-size: 14px; color: #1f2937; line-height: 1.8;">
                    <li>Pastikan untuk datang tepat waktu sesuai dengan jadwal booking Anda.</li>
                    <li>Invoice ini berfungsi sebagai tanda bukti booking. Simpan untuk referensi Anda.</li>
                    <li>Jika ada perubahan jadwal, silakan hubungi kami sesegera mungkin.</li>
                    <li>Estimasi waktu pengerjaan adalah 2 jam dari waktu yang telah dijadwalkan.</li>
                </ul>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-logo">RAXY GARAGE</div>
            <p>Terima kasih telah mempercayakan kendaraan Anda kepada kami 🙏</p>
            <p style="margin-top: 15px; border-top: 1px solid #d1d5db; padding-top: 15px;">
                Email otomatis - Jangan membalas email ini. Untuk bantuan, kunjungi website kami atau hubungi customer service.
            </p>
        </div>
    </div>
</body>
</html>
