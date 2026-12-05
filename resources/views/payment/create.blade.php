@extends('be.master')

@section('Payment')
@php($payment = $transaction->payment)
@php($selectedPaymentMethod = old('payment_method', $payment->payment_method ?? $transaction->booking?->payment_preference ?? 'cash'))
@php($isGatewayPayment = in_array($payment->payment_method ?? null, ['qris', 'transfer', 'bank_transfer', 'credit_card', 'gopay', 'shopeepay'], true))
@php($gatewayReady = $isGatewayPayment
    && ($payment->payment_status ?? 'unpaid') !== 'paid'
    && (($payment->payment_method ?? null) === 'qris'
        ? !empty($payment->qr_string)
        : (!empty($payment->snap_token) || !empty($payment->payment_url))))
<div class="page-wrapper" style="margin-top: 30px;">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white border-bottom">
                        <h4 class="fw-bold mb-0">Form Pembayaran</h4>
                        <p class="text-muted mb-0 small mt-1">Input detail sparepart dan metode pembayaran</p>
                    </div>
                    <div class="card-body p-4">
                        @if($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show">
                                <strong>Error:</strong>
                                <ul class="mb-0 mt-2">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        @if($gatewayReady)
                            <div class="alert alert-info border-0 shadow-sm mb-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                                    <div class="flex-grow-1">
                                        <h6 class="fw-bold mb-1">QR {{ strtoupper($payment->payment_method) }} siap ditampilkan</h6>
                                        <div class="small">
                                            Kode bayar: <strong>{{ $payment->payment_code }}</strong> |
                                            Total: <strong>Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</strong> |
                                            Status: <strong id="gateway-status-label">{{ strtoupper($payment->payment_status ?? 'unpaid') }}</strong>
                                        </div>
                                        @if(!empty($payment->qr_string))
                                            <div class="mt-3 d-inline-block bg-white p-3 rounded-3 border">
                                                <img src="{{ $payment->qr_string }}" alt="QRIS {{ $payment->payment_code }}" style="width: 260px; max-width: 100%; height: auto;">
                                            </div>
                                        @endif
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @if(empty($payment->qr_string) && !empty($payment->snap_token) && !empty($midtransClientKey) && !str_contains($midtransClientKey, 'xxxxxxxx'))
                                            <button type="button" class="btn btn-primary btn-sm" id="show-qris-button">
                                                Tampilkan QRIS
                                            </button>
                                        @endif
                                        @if(!empty($payment->payment_url))
                                            <a href="{{ $payment->payment_url }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                                Buka Link Payment
                                            </a>
                                        @endif
                                        <form action="{{ backend_route('admin.payment.mark-paid', [$payment->id]) }}" method="POST">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-success btn-sm"
                                                    onclick="return confirm('Konfirmasi pembayaran sudah diterima dan lunas?')">
                                                Tandai Lunas
                                            </button>
                                        </form>
                                        <a href="{{ backend_route('admin.transactions.show', [$transaction->id]) }}" class="btn btn-outline-secondary btn-sm">
                                            Invoice / Struk
                                        </a>
                                    </div>
                                </div>
                                <div class="small mt-3 text-muted" id="gateway-sync-message">
                                    Status akan dicek otomatis. Setelah simulator Midtrans sukses, status berubah menjadi PAID.
                                </div>
                            </div>
                        @elseif($isGatewayPayment && ($payment->payment_method ?? null) === 'qris' && ($payment->payment_status ?? 'unpaid') !== 'paid' && empty($payment->qr_string))
                            <div class="alert alert-warning border-0 shadow-sm mb-4">
                                <h6 class="fw-bold mb-1">QRIS belum tersedia</h6>
                                <div class="small">
                                    Klik <strong>Simpan Payment</strong> lagi untuk membuat QRIS baru sesuai total terbaru.
                                </div>
                            </div>
                        @endif

                        <form action="{{ backend_route('admin.payment.store') }}" method="POST">
                            @csrf

                            <input type="hidden" name="transaction_id" value="{{ $transaction->id }}">

                            <!-- Detail Booking & Service -->
                            <div class="mb-4 p-3 bg-light rounded-3 border">
                                <h6 class="fw-bold mb-3">Detail Booking</h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Customer</small>
                                        <strong>{{ $transaction->booking->user->name ?? '-' }}</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Kendaraan</small>
                                        <strong>{{ $transaction->booking->vehicle->license_plate ?? '-' }} ({{ $transaction->booking->vehicle->brand ?? '' }} {{ $transaction->booking->vehicle->model ?? '' }})</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Layanan</small>
                                        <strong>
                                            @foreach($transaction->booking->services as $item)
                                                <span class="badge bg-primary">{{ $item->service->service_name }}</span>
                                            @endforeach
                                        </strong>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Total Layanan</small>
                                        <strong>Rp {{ number_format($transaction->total_service, 0, ',', '.') }}</strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Sparepart Input -->
                            <div class="mb-4">
                                <h6 class="fw-bold mb-3">Sparepart yang Digunakan</h6>
                                <div id="spareparts-container">
                                    @php($sparepartRows = old('spareparts') ?: $transaction->details->map(fn($detail) => [
                                        'sparepart_id' => $detail->sparepart_id,
                                        'quantity' => $detail->qty,
                                        'price' => $detail->price,
                                        'subtotal' => $detail->subtotal,
                                    ])->all())
                                    @if(!empty($sparepartRows))
                                        @foreach($sparepartRows as $index => $sparepart)
                                            @if(!empty($sparepart['sparepart_id']))
                                                <div class="row mb-3 sparepart-row">
                                                    <div class="col-md-4">
                                                        <select name="spareparts[{{ $index }}][sparepart_id]" class="form-select" required>
                                                            <option value="">-- Pilih Sparepart --</option>
                                                            @foreach($spareparts as $sp)
                                                                <option value="{{ $sp->id }}" data-price="{{ $sp->price }}" {{ $sparepart['sparepart_id'] == $sp->id ? 'selected' : '' }}>
                                                                    {{ $sp->name }} (Stok: {{ $sp->stock }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <input type="number" name="spareparts[{{ $index }}][quantity]" class="form-control qty-input" placeholder="Qty" value="{{ $sparepart['quantity'] ?? 1 }}" min="1" required>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <input type="number" name="spareparts[{{ $index }}][price]" class="form-control price-input" placeholder="Harga" value="{{ $sparepart['price'] ?? '' }}" min="0" required>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <input type="number" name="spareparts[{{ $index }}][subtotal]" class="form-control subtotal-input" placeholder="Subtotal" value="{{ $sparepart['subtotal'] ?? 0 }}" readonly disabled>
                                                    </div>
                                                    <div class="col-md-1">
                                                        <button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="mdi mdi-delete"></i></button>
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach
                                    @else
                                        <div class="row mb-3 sparepart-row">
                                            <div class="col-md-4">
                                                <select name="spareparts[0][sparepart_id]" class="form-select">
                                                    <option value="">-- Pilih Sparepart --</option>
                                                    @foreach($spareparts as $sp)
                                                        <option value="{{ $sp->id }}" data-price="{{ $sp->price }}">{{ $sp->name }} (Stok: {{ $sp->stock }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <input type="number" name="spareparts[0][quantity]" class="form-control qty-input" placeholder="Qty" value="1" min="1">
                                            </div>
                                            <div class="col-md-3">
                                                <input type="number" name="spareparts[0][price]" class="form-control price-input" placeholder="Harga" value="0" min="0">
                                            </div>
                                            <div class="col-md-2">
                                                <input type="number" name="spareparts[0][subtotal]" class="form-control subtotal-input" placeholder="Subtotal" value="0" readonly disabled>
                                            </div>
                                            <div class="col-md-1">
                                                <button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="mdi mdi-delete"></i></button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="add-sparepart">
                                    <i class="mdi mdi-plus"></i> Tambah Sparepart
                                </button>
                            </div>

                            <!-- Total Summary -->
                            <div class="mb-4 p-3 bg-light rounded-3 border">
                                <div class="row text-end">
                                    <div class="col-md-8">
                                        <strong>Total Layanan:</strong>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Rp <span id="service-total">{{ number_format($transaction->total_service, 0, ',', '.') }}</span></strong>
                                    </div>
                                </div>
                                <div class="row text-end mt-2">
                                    <div class="col-md-8">
                                        <strong>Total Sparepart:</strong>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Rp <span id="sparepart-total">0</span></strong>
                                        <input type="hidden" id="sparepart-total-input" name="total_sparepart" value="0">
                                    </div>
                                </div>
                                <hr>
                                <div class="row text-end mt-2">
                                    <div class="col-md-8">
                                        <h6 class="fw-bold">Grand Total:</h6>
                                    </div>
                                    <div class="col-md-4">
                                        <h6 class="fw-bold">Rp <span id="grand-total">{{ number_format($transaction->total_service, 0, ',', '.') }}</span></h6>
                                        <input type="hidden" id="grand-total-input" name="grand_total" value="{{ $transaction->total_service }}">
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Method -->
                            <div class="mb-4">
                                <label class="form-label fw-bold mb-3">Metode Pembayaran</label>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-check p-3 border rounded-3" style="cursor: pointer;">
                                            <input class="form-check-input" type="radio" name="payment_method" value="cash" id="method-cash" {{ $selectedPaymentMethod == 'cash' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="method-cash">
                                                <strong>Tunai (Cash)</strong>
                                                <small class="d-block text-muted">Pembayaran tunai di lokasi</small>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check p-3 border rounded-3" style="cursor: pointer;">
                                            <input class="form-check-input" type="radio" name="payment_method" value="transfer" id="method-transfer" {{ $selectedPaymentMethod == 'transfer' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="method-transfer">
                                                <strong>Transfer Bank</strong>
                                                <small class="d-block text-muted">Pembayaran via transfer rekening</small>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check p-3 border rounded-3" style="cursor: pointer;">
                                            <input class="form-check-input" type="radio" name="payment_method" value="qris" id="method-qris" {{ $selectedPaymentMethod == 'qris' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="method-qris">
                                                <strong>QRIS</strong>
                                                <small class="d-block text-muted">Pembayaran via QRIS/E-wallet</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                @error('payment_method')
                                    <small class="text-danger d-block mt-2">{{ $message }}</small>
                                @enderror
                            </div>

                            <!-- Amount Paid (untuk cash) -->
                            <div class="mb-4" id="amount-paid-section" style="display: none;">
                                <label for="amount_paid" class="form-label fw-bold">Jumlah Uang Diterima</label>
                                <input type="number" name="amount_paid" id="amount_paid" class="form-control" placeholder="Rp 0" value="{{ old('amount_paid', 0) }}" min="0">
                                <small class="text-muted d-block mt-2">Kembalian: <strong>Rp <span id="change">0</span></strong></small>
                                @error('amount_paid')
                                    <small class="text-danger d-block mt-2">{{ $message }}</small>
                                @enderror
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex gap-2 justify-content-end">
                                <a href="{{ backend_route('admin.booking.show', [$transaction->booking->id]) }}" class="btn btn-outline-secondary px-4">
                                    Batal
                                </a>
                                <button type="submit" class="btn btn-success px-4">
                                    <i class="mdi mdi-check"></i> Simpan Payment
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const serviceTotal = parseFloat('{{ $transaction->total_service }}');
    const sparepartsContainer = document.getElementById('spareparts-container');
    const addBtn = document.getElementById('add-sparepart');
    const paymentMethods = document.querySelectorAll('input[name="payment_method"]');
    const amountPaidSection = document.getElementById('amount-paid-section');
    const amountPaidInput = document.getElementById('amount_paid');
    const changeSpan = document.getElementById('change');

    function updateCalculations() {
        let sparepartTotal = 0;
        const rows = document.querySelectorAll('.sparepart-row');

        rows.forEach((row, index) => {
            const qtyInput = row.querySelector('.qty-input');
            const priceInput = row.querySelector('.price-input');
            const subtotalInput = row.querySelector('.subtotal-input');

            const qty = parseInt(qtyInput.value) || 0;
            const price = parseFloat(priceInput.value) || 0;
            const subtotal = qty * price;

            subtotalInput.value = subtotal;
            sparepartTotal += subtotal;
        });

        const grandTotal = serviceTotal + sparepartTotal;

        document.getElementById('sparepart-total').textContent = sparepartTotal.toLocaleString('id-ID');
        document.getElementById('sparepart-total-input').value = sparepartTotal;
        document.getElementById('grand-total').textContent = grandTotal.toLocaleString('id-ID');
        document.getElementById('grand-total-input').value = grandTotal;

        updateChange();
    }

    function updateChange() {
        const method = document.querySelector('input[name="payment_method"]:checked').value;
        if (method === 'cash') {
            const grandTotal = parseFloat(document.getElementById('grand-total-input').value) || 0;
            const amountPaid = parseFloat(amountPaidInput.value) || 0;
            const change = amountPaid - grandTotal;
            changeSpan.textContent = Math.max(0, change).toLocaleString('id-ID');
        }
    }

    // Toggle amount paid section for cash
    paymentMethods.forEach(method => {
        method.addEventListener('change', function () {
            amountPaidSection.style.display = this.value === 'cash' ? 'block' : 'none';
            if (this.value === 'cash') {
                amountPaidInput.focus();
            }
            updateChange();
        });
    });

    // Add sparepart row
    addBtn.addEventListener('click', function () {
        const rows = sparepartsContainer.querySelectorAll('.sparepart-row');
        const newIndex = rows.length;
        const newRow = document.createElement('div');
        newRow.className = 'row mb-3 sparepart-row';
        newRow.innerHTML = `
            <div class="col-md-4">
                <select name="spareparts[${newIndex}][sparepart_id]" class="form-select">
                    <option value="">-- Pilih Sparepart --</option>
                                    @foreach($spareparts as $sp)
                        <option value="{{ $sp->id }}" data-price="{{ $sp->price }}">{{ $sp->name }} (Stok: {{ $sp->stock }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" name="spareparts[${newIndex}][quantity]" class="form-control qty-input" placeholder="Qty" value="1" min="1">
            </div>
            <div class="col-md-3">
                <input type="number" name="spareparts[${newIndex}][price]" class="form-control price-input" placeholder="Harga" value="0" min="0">
            </div>
            <div class="col-md-2">
                <input type="number" name="spareparts[${newIndex}][subtotal]" class="form-control subtotal-input" placeholder="Subtotal" value="0" readonly disabled>
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="mdi mdi-delete"></i></button>
            </div>
        `;
        sparepartsContainer.appendChild(newRow);
        attachRowListeners();
    });

    function attachRowListeners() {
        const rows = sparepartsContainer.querySelectorAll('.sparepart-row');
        rows.forEach(row => {
            const inputs = row.querySelectorAll('.qty-input, .price-input');
            const select = row.querySelector('select');
            const removeBtn = row.querySelector('.remove-row');

            inputs.forEach(input => {
                input.addEventListener('input', updateCalculations);
            });

            select?.addEventListener('change', function () {
                const selected = this.options[this.selectedIndex];
                const priceInput = row.querySelector('.price-input');
                if (selected?.dataset.price && (!priceInput.value || parseFloat(priceInput.value) === 0)) {
                    priceInput.value = selected.dataset.price;
                }
                updateCalculations();
            });

            removeBtn.addEventListener('click', function () {
                row.remove();
                updateCalculations();
            });
        });
    }

    amountPaidInput.addEventListener('input', updateChange);

    // Initial setup
    const initialMethod = document.querySelector('input[name="payment_method"]:checked').value;
    amountPaidSection.style.display = initialMethod === 'cash' ? 'block' : 'none';
    attachRowListeners();
    updateCalculations();
});
</script>
@if($gatewayReady)
    <script>
        (() => {
            const label = document.getElementById('gateway-status-label');
            const message = document.getElementById('gateway-sync-message');
            let csrfToken = @json(csrf_token());

            async function syncGatewayStatus() {
                try {
                    const response = await fetch(@json(backend_route('admin.payment.sync', [$payment->id])), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        }
                    });
                    const data = await response.json();

                    if (data.csrf_token) {
                        csrfToken = data.csrf_token;
                    }

                    if (label && data.payment_status) {
                        label.textContent = String(data.payment_status).toUpperCase();
                    }

                    if (message && data.message) {
                        message.textContent = data.payment_status === 'paid'
                            ? 'Pembayaran berhasil. Halaman invoice/struk bisa dicetak.'
                            : 'Status terakhir: ' + data.message;
                    }

                    if (data.payment_status === 'paid') {
                        window.location.href = @json(backend_route('admin.transactions.show', [$transaction->id]));
                    }
                } catch (error) {
                    if (message) {
                        message.textContent = 'Belum bisa sinkron status. Sistem akan mencoba lagi.';
                    }
                }
            }

            setInterval(syncGatewayStatus, 5000);
            setTimeout(syncGatewayStatus, 1200);
        })();
    </script>
@endif

@if($gatewayReady && empty($payment->qr_string) && !empty($payment->snap_token) && !empty($midtransClientKey) && !str_contains($midtransClientKey, 'xxxxxxxx'))
    <script src="https://app{{ config('services.midtrans.isProduction') ? '' : '.sandbox' }}.midtrans.com/snap/snap.js" data-client-key="{{ $midtransClientKey }}"></script>
    <script>
        async function syncPaymentGatewayResult(result) {
            await fetch(@json(route('midtrans.client-update')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                    'Accept': 'application/json'
                },
                body: JSON.stringify(result)
            });
        }

        document.getElementById('show-qris-button')?.addEventListener('click', function () {
            window.snap.pay(@json($payment->snap_token), {
                onSuccess: async function (result) {
                    await syncPaymentGatewayResult(result);
                    window.location.href = @json(backend_route('admin.transactions.show', [$transaction->id]));
                },
                onPending: async function (result) {
                    await syncPaymentGatewayResult(result);
                    window.location.reload();
                },
                onError: async function (result) {
                    await syncPaymentGatewayResult(result);
                    window.location.reload();
                },
                onClose: function () {
                    console.log('Snap popup ditutup sebelum pembayaran selesai.');
                }
            });
        });

        @if(session('open_gateway'))
            window.addEventListener('load', function () {
                document.getElementById('show-qris-button')?.click();
            });
        @endif
    </script>
@endif
@endsection
