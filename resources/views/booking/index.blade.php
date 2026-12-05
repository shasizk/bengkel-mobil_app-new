@extends('be.master')

@section('Booking')
<div class="page-wrapper" style="margin-top: 30px;">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center bg-white">
                        <h3 class="card-title text-primary fw-bold">Booking List</h3>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <select class="form-select form-select-sm" data-table-filter="status" style="min-width: 160px;">
                                <option value="">Semua Status</option>
                                <option value="pending">Menunggu</option>
                                <option value="confirmed">Diterima</option>
                                <option value="in_progress">Dikerjakan</option>
                                <option value="completed">Selesai</option>
                                <option value="cancelled">Batal</option>
                            </select>
                            <span class="badge bg-soft-primary text-primary">Manajemen Layanan</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th width="50">ID</th>
                                        <th>Customer Name</th>
                                        <th>Vehicle Detail</th>
                                        <th>Layanan</th>
                                        <th>Schedule</th>
                                        <th>Mekanik</th>
                                        <th>Payment</th>
                                        <th class="text-center">Status</th>
                                        <th>Complaint</th>
                                        <th class="text-center" width="200">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bookings as $booking)
                                        @php
                                            $paymentMethod = $booking->transaction?->payment?->payment_method ?? ($booking->payment_preference ?? 'cash');
                                            $paymentStatus = $booking->transaction?->payment?->payment_status ?? 'unpaid';
                                        @endphp
                                        <tr
                                            data-search-row="1"
                                            data-search-text="#{{ $booking->id }} {{ $booking->user->name ?? 'N/A' }} {{ $booking->vehicle->license_plate ?? 'N/A' }} {{ $booking->vehicle->brand ?? '' }} {{ $booking->vehicle->model ?? '' }} {{ $booking->complaint ?? '' }} {{ $booking->services->pluck('service.service_name')->filter()->implode(' ') }} {{ $booking->mechanic->name ?? '' }}"
                                            data-status="{{ $booking->status }}"
                                            data-payment-method="{{ $paymentMethod }}"
                                            data-payment-status="{{ $paymentStatus }}"
                                        >
                                        <td><strong>#{{ $booking->id }}</strong></td>
                                        <td>{{ $booking->user->name ?? 'N/A' }}</td>
                                        <td>
                                            <span class="fw-bold">{{ $booking->vehicle->license_plate ?? 'N/A' }}</span><br>
                                            <small class="text-muted text-uppercase">{{ $booking->vehicle->brand ?? '' }} {{ $booking->vehicle->model ?? '' }}</small>
                                            @if(($booking->booking_source ?? 'online') === 'offline')
                                                <span class="badge bg-info mt-1">OFFLINE</span>
                                            @else
                                                <span class="badge bg-primary mt-1">ONLINE</span>
                                            @endif
                                        </td>
                                        <td>
                                            @forelse($booking->services as $item)
                                                <span class="badge bg-light text-dark border mb-1">{{ $item->service->service_name ?? 'Layanan' }}</span>
                                            @empty
                                                <span class="text-muted small">Belum ada layanan</span>
                                            @endforelse
                                        </td>
                                        <td>
                                            <i class="mdi mdi-calendar"></i> {{ \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') }}<br>
                                            <i class="mdi mdi-clock-outline"></i> {{ $booking->booking_time }}
                                        </td>
                                        <td>
                                            @if($booking->mechanic)
                                                <span class="fw-semibold">{{ $booking->mechanic->name }}</span>
                                            @else
                                                <span class="text-muted small">Belum ditentukan</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark text-uppercase border">{{ str_replace('_', ' ', $paymentMethod) }}</span><br>
                                            <small class="text-muted">{{ strtoupper($paymentStatus) }}</small>
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $badgeClass = [
                                                    'pending'     => 'secondary',
                                                    'confirmed'   => 'primary',
                                                    'in_progress' => 'danger',
                                                    'completed'   => 'success',
                                                    'cancelled'   => 'danger'
                                                ][$booking->status] ?? 'secondary';

                                                $statusText = [
                                                    'pending'     => 'Menunggu',
                                                    'confirmed'   => 'Diterima',
                                                    'in_progress' => 'Dikerjakan',
                                                    'completed'   => 'Selesai',
                                                    'cancelled'   => 'Batal'
                                                ][$booking->status] ?? $booking->status;
                                            @endphp
                                            <span class="badge rounded-pill bg-{{ $badgeClass }} px-3">
                                                {{ strtoupper($statusText) }}
                                            </span>
                                        </td>
                                        <td>
                                            <p class="small mb-0 text-truncate" style="max-width: 150px;" title="{{ $booking->complaint }}">
                                                {{ $booking->complaint ?? '-' }}
                                            </p>
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ backend_route('admin.booking.show', [$booking->id]) }}" class="btn btn-sm btn-outline-secondary mb-2 w-100">Detail</a>

                                            @php
                                                $adminUser = $backendAuthUser;
                                                $adminRole = $adminUser?->role;
                                            @endphp

                                            @if($adminRole === 'admin' && $booking->status == 'pending')
                                                {{-- Tombol Terima atau Tolak --}}
                                                <form action="{{ backend_route('admin.booking.updateStatus', [$booking->id, 'confirmed']) }}" method="POST" class="d-inline">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-success shadow-sm">Confirm</button>
                                                </form>
                                                <form action="{{ backend_route('admin.booking.updateStatus', [$booking->id, 'cancelled']) }}" method="POST" class="d-inline">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger shadow-sm">Cancel</button>
                                                </form>

                                            @elseif(
                                                $adminRole === 'mekanik'
                                                && ($booking->booking_source ?? 'online') === 'offline'
                                                && $booking->status == 'pending'
                                            )
                                                <form action="{{ backend_route('admin.booking.updateStatus', [$booking->id, 'in_progress']) }}" method="POST">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-primary w-100 shadow-sm">
                                                        Ambil & Mulai Kerjakan
                                                    </button>
                                                </form>

                                            @elseif($adminRole === 'mekanik' && $booking->status == 'confirmed')
                                                {{-- Mekanik mulai kerjakan booking confirmed --}}
                                                <form action="{{ backend_route('admin.booking.updateStatus', [$booking->id, 'in_progress']) }}" method="POST">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-primary w-100 shadow-sm">Mulai Kerjakan</button>
                                                </form>

                                            @elseif($adminRole === 'mekanik' && $booking->status == 'in_progress' && (int) $booking->mekanik_id === (int) ($adminUser?->id ?? 0))
                                                {{-- Mekanik selesai kerja --}}
                                                <form action="{{ backend_route('admin.booking.updateStatus', [$booking->id, 'completed']) }}" method="POST">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-dark w-100 shadow-sm">Konfirmasi Selesai</button>
                                                </form>

                                            @elseif(in_array($adminRole, ['admin', 'kasir', 'owner'], true) && $booking->transaction)
                                                @if(($booking->transaction->payment->payment_status ?? 'unpaid') === 'paid')
                                                    <span class="badge bg-success w-100 py-2">Sudah Dibayar</span>
                                                @else
                                                    <a href="{{ backend_route('admin.payment.create', [$booking->transaction->id]) }}" class="btn btn-sm btn-success w-100">
                                                        <i class="mdi mdi-cash-multiple"></i> Lanjut ke Payment
                                                    </a>
                                                @endif

                                            @elseif(in_array($adminRole, ['admin', 'kasir', 'owner'], true) && $booking->status === 'completed')
                                                <form action="{{ backend_route('admin.booking.invoice', [$booking->id]) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success w-100">
                                                        <i class="mdi mdi-receipt-text-outline"></i> Buat Tagihan
                                                    </button>
                                                </form>

                                            @elseif($adminRole === 'admin' && $booking->status == 'confirmed')
                                                <span class="text-muted small">Menunggu mekanik mulai kerja</span>

                                            @elseif($adminRole === 'admin' && $booking->status == 'in_progress')
                                                <span class="text-muted small">Dikerjakan: {{ $booking->mechanic->name ?? 'Belum ada mekanik' }}</span>

                                            @elseif($adminRole === 'mekanik' && $booking->status == 'in_progress')
                                                <span class="text-muted small">Dikerjakan mekanik lain</span>

                                            @elseif($adminRole === 'mekanik' && $booking->status == 'completed')
                                                <span class="text-muted small">Menunggu pembayaran kasir/admin</span>

                                            @else
                                                <span class="text-muted small italic">No Action Needed</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $canSyncPayments = in_array($backendAuthUser?->role, ['admin', 'kasir', 'owner'], true);
    $pendingPaymentSyncUrls = $canSyncPayments
        ? $bookings
            ->map(fn ($booking) => $booking->transaction?->payment)
            ->filter(fn ($payment) => $payment
                && ($payment->payment_status ?? 'unpaid') !== 'paid'
                && in_array(strtolower((string) ($payment->payment_method ?? '')), ['qris', 'transfer', 'bank_transfer', 'credit_card', 'gopay', 'shopeepay'], true)
                && ($payment->gateway_status ?? null) === 'pending')
            ->map(fn ($payment) => backend_route('admin.payment.sync', [$payment->id]))
            ->values()
        : collect();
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
