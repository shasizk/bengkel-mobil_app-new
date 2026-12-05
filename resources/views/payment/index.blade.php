@extends('be.master')

@section('Payment')
<div class="page-wrapper" style="margin-top: 30px;">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                            <div>
                                <h3 class="card-title text-primary fw-bold mb-1">Data Pembayaran</h3>
                                <div class="d-inline-flex align-items-center px-3 py-1 rounded-pill bg-light border text-primary fw-semibold" style="font-size: 12px; letter-spacing: .02em;">
                                    Manajemen Pembayaran
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2 justify-content-end">
                                <a href="{{ backend_route('admin.transactions.create') }}" class="btn btn-primary btn-sm">
                                    + Transaksi Offline
                                </a>
                                <select class="form-select form-select-sm" data-table-filter="payment-status" style="min-width: 180px;">
                                    <option value="">Semua Status</option>
                                    <option value="unpaid">Belum Bayar</option>
                                    <option value="paid">Sudah Bayar</option>
                                </select>
                                <select class="form-select form-select-sm" data-table-filter="payment-method" style="min-width: 180px;">
                                    <option value="">Semua Metode</option>
                                    <option value="cash">Cash</option>
                                    <option value="transfer">Transfer</option>
                                    <option value="qris">QRIS</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th width="80">ID TRANSAKSI</th>
                                        <th>KODE BAYAR</th>
                                        <th>PELANGGAN / KENDARAAN</th>
                                        <th>MEKANIK</th>
                                        <th class="text-end">GRAND TOTAL</th>
                                        <th>STATUS BAYAR</th>
                                        <th>METODE</th>
                                        <th class="text-center" width="200">AKSI</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($payments as $payment)
                                        @php
                                            $transaction = $payment->transaction;
                                            $booking = $transaction?->booking;
                                            $paymentStatus = $payment->payment_status ?? 'unpaid';
                                            $paymentMethod = $payment->payment_method ?? 'cash';
                                        @endphp
                                        @if(! $transaction)
                                            @continue
                                        @endif
                                        <tr
                                            data-search-row="1"
                                            data-search-text="#{{ $transaction->id }} {{ $payment->payment_code ?? '' }} {{ $booking->user->name ?? '' }} {{ $booking->vehicle->license_plate ?? '' }} {{ strtoupper($paymentStatus) }} {{ $paymentMethod }}"
                                            data-payment-status="{{ $paymentStatus }}"
                                            data-payment-method="{{ $paymentMethod }}"
                                        >
                                            <td><strong>#TRX-{{ $transaction->id }}</strong></td>
                                            <td><span class="badge bg-info">{{ $payment->payment_code ?? '-' }}</span></td>
                                            <td>
                                                <strong>{{ $booking->user->name ?? 'N/A' }}</strong><br>
                                                <small class="text-muted">{{ $booking->vehicle->license_plate ?? 'N/A' }} ({{ $booking->vehicle->brand ?? '' }} {{ $booking->vehicle->model ?? '' }})</small>
                                            </td>
                                            <td>
                                                @if($transaction->mekanik)
                                                    <span class="fw-semibold">{{ $transaction->mekanik->name }}</span>
                                                @else
                                                    <span class="text-muted small">-</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <strong>Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</strong>
                                            </td>
                                            <td>
                                                @php
                                                    $statusBadge = [
                                                        'paid' => 'success',
                                                        'unpaid' => 'warning'
                                                    ][$paymentStatus] ?? 'secondary';
                                                    $statusText = [
                                                        'paid' => 'Sudah Bayar',
                                                        'unpaid' => 'Belum Bayar'
                                                    ][$paymentStatus] ?? $paymentStatus;
                                                @endphp
                                                <span class="badge bg-{{ $statusBadge }} text-uppercase">{{ $statusText }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark text-uppercase border">
                                                    {{ $paymentMethod === 'transfer' ? 'Transfer' : ($paymentMethod === 'qris' ? 'QRIS' : 'Cash') }}
                                                </span>
                                                @if($paymentMethod === 'qris' && !empty($payment->qr_string) && $paymentStatus !== 'paid')
                                                    <details class="mt-2 text-start">
                                                        <summary class="small text-primary" style="cursor: pointer;">Lihat QRIS</summary>
                                                        <img src="{{ $payment->qr_string }}" alt="QRIS {{ $payment->payment_code }}" class="mt-2 border rounded bg-white p-2" style="width: 170px; max-width: 100%; height: auto;">
                                                    </details>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ backend_route('admin.transactions.show', [$transaction->id]) }}" class="btn btn-sm btn-outline-secondary mb-2 w-100">Detail</a>
                                                @if($paymentStatus === 'unpaid')
                                                    <a href="{{ backend_route('admin.payment.create', [$transaction->id]) }}" class="btn btn-sm btn-success w-100">
                                                        <i class="fa fa-credit-card"></i> Bayar
                                                    </a>
                                                    <form action="{{ backend_route('admin.payment.mark-paid', [$payment->id]) }}" method="POST" class="mt-1">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-success w-100"
                                                                onclick="return confirm('Konfirmasi pembayaran ini sudah lunas?')">
                                                            Tandai Lunas
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-muted small">Lunas</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">
                                                Tidak ada data pembayaran
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const filters = document.querySelectorAll('[data-table-filter]');
    const rows = document.querySelectorAll('tbody tr[data-search-row]');

    filters.forEach(filter => {
        filter.addEventListener('change', function () {
            applyFilters();
        });
    });

    function applyFilters() {
        const statusFilter = document.querySelector('[data-table-filter="payment-status"]')?.value || '';
        const methodFilter = document.querySelector('[data-table-filter="payment-method"]')?.value || '';

        rows.forEach(row => {
            const status = row.getAttribute('data-payment-status') || '';
            const method = row.getAttribute('data-payment-method') || '';

            const statusMatch = !statusFilter || status === statusFilter;
            const methodMatch = !methodFilter || method === methodFilter;

            row.style.display = (statusMatch && methodMatch) ? '' : 'none';
        });
    }
});
</script>

@php
    $pendingPaymentSyncUrls = $payments
        ->filter(fn ($payment) => ($payment->payment_status ?? 'unpaid') !== 'paid'
            && in_array(strtolower((string) ($payment->payment_method ?? '')), ['qris', 'transfer', 'bank_transfer', 'credit_card', 'gopay', 'shopeepay'], true)
            && ($payment->gateway_status ?? null) === 'pending')
        ->map(fn ($payment) => backend_route('admin.payment.sync', [$payment->id]))
        ->values();
@endphp

@if($pendingPaymentSyncUrls->isNotEmpty())
    <script>
        (function () {
            const paymentSyncUrls = @json($pendingPaymentSyncUrls);
            let syncing = false;

            async function syncPendingPayments() {
                if (syncing || document.hidden) {
                    return;
                }

                syncing = true;

                try {
                    const results = await Promise.all(paymentSyncUrls.map(async function (url) {
                        const response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': @json(csrf_token()),
                                'Accept': 'application/json'
                            }
                        });

                        return response.ok ? response.json() : null;
                    }));

                    if (results.some(function (result) {
                        return result && result.payment_status === 'paid';
                    })) {
                        window.location.reload();
                    }
                } catch (error) {
                    console.error('Gagal menyinkronkan status pembayaran.', error);
                } finally {
                    syncing = false;
                }
            }

            syncPendingPayments();
            window.setInterval(syncPendingPayments, 20000);
        })();
    </script>
@endif
@endsection
