@extends('be.master')

@section('Transaction')
<div class="container-fluid" style="margin-top: 30px;">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <div class="card shadow-sm border-0">
                <div class="card-header text-white d-flex justify-content-between align-items-center"
                     style="background: linear-gradient(135deg, #0f172a, #0f766e);">
                    <div>
                        <h4 class="fw-bold mb-1">Form Kasir - Transaksi Offline</h4>
                        <small style="color: rgba(255,255,255,.75);">
                            Transaksi akan otomatis masuk ke daftar booking sebagai booking offline.
                        </small>
                    </div>
                    <span>{{ date('d F Y') }}</span>
                </div>

                <form action="{{ backend_route('admin.transactions.store') }}" method="POST">
                    @csrf

                    <input type="hidden" name="booking_source" value="offline">

                    <div class="card-body">
                        @if($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row">
                            {{-- KENDARAAN --}}
                            <div class="col-md-6 mb-3">
                                <label class="fw-bold small text-muted">KENDARAAN</label>

                                <select name="vehicle_id"
                                        id="vehicle_id"
                                        class="form-select border-primary">
                                    <option value="">-- Kendaraan Baru --</option>

                                    @foreach($vehicles as $vehicle)
                                        <option value="{{ $vehicle->id }}"
                                            data-owner-name="{{ $vehicle->owner_name ?: ($vehicle->user->name ?? '') }}"
                                            {{ old('vehicle_id') == $vehicle->id ? 'selected' : '' }}>
                                            {{ $vehicle->license_plate }}
                                            - {{ $vehicle->brand }} {{ $vehicle->model }}
                                            @if($vehicle->owner_name)
                                                ({{ $vehicle->owner_name }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- CUSTOMER --}}
                            <div class="col-md-6 mb-3">
                                <label class="fw-bold small text-muted">NAMA CUSTOMER</label>
                                <input type="text"
                                       name="owner_name"
                                       id="owner_name"
                                       value="{{ old('owner_name') }}"
                                       class="form-control"
                                       placeholder="Nama pemilik kendaraan">
                            </div>

                            {{-- DATA KENDARAAN BARU --}}
                            <div class="col-12" id="new_vehicle_section">
                                <div class="card border-0 bg-light mb-4">
                                    <div class="card-body">
                                        <h6 class="fw-bold text-primary mb-3">
                                            Data Kendaraan Baru
                                        </h6>

                                        <div class="row">
                                            <div class="col-md-3 mb-3">
                                                <label class="small fw-bold">Nomor Plat</label>
                                                <input type="text"
                                                       name="license_plate"
                                                id="license_plate"
                                                       value="{{ old('license_plate') }}"
                                                       class="form-control"
                                                       placeholder="B 1234 XYZ">
                                            </div>

                                            <div class="col-md-3 mb-3">
                                                <label class="small fw-bold">Merk</label>
                                                <input type="text"
                                                       name="brand"
                                                id="brand"
                                                       value="{{ old('brand') }}"
                                                       class="form-control"
                                                       placeholder="Toyota">
                                            </div>

                                            <div class="col-md-3 mb-3">
                                                <label class="small fw-bold">Model</label>
                                                <input type="text"
                                                       name="model"
                                                id="model"
                                                       value="{{ old('model') }}"
                                                       class="form-control"
                                                       placeholder="Avanza">
                                            </div>

                                            <div class="col-md-3 mb-3">
                                                <label class="small fw-bold">Tahun</label>
                                                <input type="number"
                                                       name="year"
                                                id="year"
                                                       value="{{ old('year') }}"
                                                       class="form-control"
                                                       placeholder="2024">
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="small fw-bold">Warna</label>
                                                <input type="text"
                                                       name="color"
                                                id="color"
                                                       value="{{ old('color') }}"
                                                       class="form-control"
                                                       placeholder="Hitam">
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="small fw-bold">Keluhan</label>
                                                <input type="text"
                                                       name="complaint"
                                                       value="{{ old('complaint') }}"
                                                       class="form-control"
                                                       placeholder="Contoh: Mesin berisik">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- MEKANIK --}}
                            <div class="col-12 mb-3">
                                <div class="alert alert-light border">
                                    <strong>Mekanik:</strong>
                                    <span class="text-muted">Belum ditentukan</span>
                                    <div class="small text-muted mt-1">
                                        Mekanik dapat mengambil pesanan ini melalui daftar booking.
                                    </div>
                                </div>
                            </div>

                            {{-- LAYANAN --}}
                            <div class="col-12 mb-4">
                                <h5 class="fw-bold mb-3 text-primary">
                                    <i class="mdi mdi-wrench"></i> Layanan
                                </h5>

                                <div id="service_ids" class="border rounded p-3 bg-light">
                                    @foreach($services as $service)
                                        <label class="d-flex justify-content-between align-items-center border-bottom py-2">
                                            <span>
                                                <input type="checkbox"
                                                       name="service_ids[]"
                                                       class="service-checkbox me-2"
                                                       value="{{ $service->id }}"
                                                       data-price="{{ $service->price }}"
                                                       {{ collect(old('service_ids'))->contains($service->id) ? 'checked' : '' }}>
                                                {{ $service->service_name }}
                                            </span>
                                            <strong>
                                                Rp {{ number_format($service->price, 0, ',', '.') }}
                                            </strong>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            {{-- SPAREPART --}}
                            <div class="col-12">
                                <h5 class="fw-bold mb-3 text-primary">
                                    <i class="mdi mdi-nut"></i> Item Sparepart
                                </h5>

                                <div class="table-responsive">
                                    <table class="table table-bordered" id="sparepartTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="45%">Nama Barang</th>
                                                <th width="15%">Qty</th>
                                                <th width="20%">Harga Satuan</th>
                                                <th width="20%">Subtotal</th>
                                                <th width="5%"></th>
                                            </tr>
                                        </thead>

                                        <tbody id="sparepartRows"></tbody>

                                        <tfoot>
                                            <tr>
                                                <td colspan="5">
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-primary"
                                                            id="addSparepart">
                                                        + Tambah Item Sparepart
                                                    </button>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            <hr class="my-4">

                            {{-- PEMBAYARAN --}}
                            <div class="col-md-7">
                                <div class="card bg-light border-0">
                                    <div class="card-body">
                                        <h5 class="fw-bold text-dark mb-3">
                                            Metode Pembayaran
                                        </h5>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <label class="small fw-bold">Pilih Metode</label>
                                                <select name="payment_method"
                                                        id="payment_method"
                                                        class="form-select mb-3"
                                                        required>
                                                    <option value="cash"
                                                        {{ old('payment_method') === 'cash' ? 'selected' : '' }}>
                                                        Cash / Tunai
                                                    </option>
                                                    <option value="transfer"
                                                        {{ old('payment_method') === 'transfer' ? 'selected' : '' }}>
                                                        Midtrans Transfer / Debit
                                                    </option>
                                                    <option value="qris"
                                                        {{ old('payment_method') === 'qris' ? 'selected' : '' }}>
                                                        Midtrans QRIS
                                                    </option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="small fw-bold">Status Bayar</label>
                                                <select name="payment_status"
                                                        id="payment_status"
                                                        class="form-select"
                                                        required>
                                                    <option value="unpaid"
                                                        {{ old('payment_status', 'unpaid') === 'unpaid' ? 'selected' : '' }}>
                                                        Belum Bayar
                                                    </option>
                                                    <option value="paid"
                                                        {{ old('payment_status') === 'paid' ? 'selected' : '' }}>
                                                        Lunas / Paid
                                                    </option>
                                                    <option value="partial"
                                                        {{ old('payment_status') === 'partial' ? 'selected' : '' }}>
                                                        DP / Sebagian
                                                    </option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="alert alert-info mb-0 mt-3"
                                             id="qris_notice"
                                             style="display:none; border-radius:16px;">
                                            Untuk pembayaran QRIS atau transfer, status awal otomatis
                                            <strong>Belum Bayar</strong> sampai callback Midtrans berhasil.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- TOTAL --}}
                            <div class="col-md-5">
                                <div class="form-group mb-2">
                                    <label class="fw-bold">Biaya Jasa Service (Rp)</label>
                                    <input type="number"
                                           name="total_service"
                                           id="total_service"
                                           value="{{ old('total_service', 0) }}"
                                           class="form-control form-control-lg text-end fw-bold"
                                           min="0">
                                </div>

                                <div class="form-group mb-2">
                                    <label class="fw-bold">Total Sparepart (Rp)</label>
                                    <input type="number"
                                           name="total_sparepart"
                                           id="total_sparepart"
                                           value="0"
                                           class="form-control form-control-lg text-end fw-bold bg-light"
                                           readonly>
                                </div>

                                <div class="form-group mt-3 pt-3 border-top">
                                    <h3 class="fw-bold text-primary d-flex justify-content-between">
                                        <span>Grand Total:</span>
                                        <span id="grand_total_display">Rp 0</span>
                                    </h3>
                                    <input type="hidden"
                                           name="grand_total"
                                           id="grand_total_input">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-white d-flex justify-content-end py-3">
                        <a href="{{ backend_route('admin.transactions.index') }}"
                           class="btn btn-light px-4 me-2">
                            Batal
                        </a>

                        <button type="submit"
                                class="btn btn-primary px-5 fw-bold">
                            Simpan & Proses Transaksi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function addSparepartRow() {
    const template = `
        <tr>
            <td>
                <select name="sparepart_id[]"
                        class="form-select sparepart-select"
                        required>
                    <option value="" data-price="0">-- Pilih Sparepart --</option>
                    <option value="new" data-price="0">+ Sparepart Baru</option>

                    @foreach($spareparts as $sparepart)
                        <option value="{{ $sparepart->id }}"
                            data-price="{{ $sparepart->price }}"
                            data-stock="{{ $sparepart->stock }}"
                            data-brand="{{ $sparepart->brand }}">
                            {{ $sparepart->name }}
                            (Stok: {{ $sparepart->stock }})
                        </option>
                    @endforeach
                </select>
                <div class="existing-sparepart-info border rounded p-2 mt-2 bg-light"
                     style="display:none;">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <small class="text-muted d-block">Brand</small>
                            <input type="text"
                                   class="form-control form-control-sm existing-sparepart-brand"
                                   readonly>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">Stok Tersedia</small>
                            <input type="number"
                                   class="form-control form-control-sm existing-sparepart-stock"
                                   readonly>
                        </div>
                    </div>
                </div>
                <div class="new-sparepart-fields border rounded p-2 mt-2" style="display:none;">
                    <input type="text"
                       name="new_sparepart_name[]"
                       class="form-control form-control-sm mb-1"
                       placeholder="Nama sparepart baru">
                    <input type="text"
                       name="new_sparepart_brand[]"
                       class="form-control form-control-sm mb-1"
                       placeholder="Merk / brand">
                    <input type="number"
                       name="new_sparepart_stock[]"
                       class="form-control form-control-sm mb-1"
                       placeholder="Stok awal"
                       min="1">
                    <input type="number"
                       name="new_sparepart_price[]"
                       class="form-control form-control-sm new-sparepart-price"
                       placeholder="Harga satuan"
                       min="0">
                </div>
            </td>

            <td>
                <input type="number"
                       name="qty[]"
                       class="form-control qty-input"
                       value="1"
                       min="1">
            </td>

            <td>
                <input type="number"
                       name="price[]"
                       class="form-control price-input"
                       readonly>
            </td>

            <td>
                <input type="number"
                       name="subtotal[]"
                       class="form-control subtotal-input"
                       readonly
                       value="0">
            </td>

            <td>
                <button type="button"
                        class="btn btn-danger btn-sm remove-row">
                    X
                </button>
            </td>
        </tr>
    `;

    document.getElementById('sparepartRows').insertAdjacentHTML('beforeend', template);
}

function updatePrice(select) {
    const selectedOption = select.options[select.selectedIndex];
    const price = parseFloat(selectedOption?.dataset.price) || 0;
    const row = select.closest('tr');
    const newFields = row.querySelector('.new-sparepart-fields');
    const existingInfo = row.querySelector('.existing-sparepart-info');
    const isNew = select.value === 'new';
    const isExisting = select.value !== '' && !isNew;

    newFields.style.display = isNew ? 'block' : 'none';
    existingInfo.style.display = isExisting ? 'block' : 'none';

    newFields.querySelectorAll('input').forEach(function (input) {
        input.required = isNew;
    });

    if (isExisting) {
        row.querySelector('.existing-sparepart-brand').value =
            selectedOption.dataset.brand || '-';
        row.querySelector('.existing-sparepart-stock').value =
            parseInt(selectedOption.dataset.stock) || 0;
    }

    row.querySelector('.price-input').value = isNew
        ? ''
        : price;

    if (isNew) {
        row.querySelector('.qty-input').value = 1;
        row.querySelector('.subtotal-input').value = 0;
        calculateTotal();
        return;
    }

    calculateRow(row);
}

function calculateRow(row) {
    const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
    const price = parseFloat(row.querySelector('.price-input').value) || 0;

    row.querySelector('.subtotal-input').value = qty * price;
    calculateTotal();
}

function calculateTotal() {
    let sparepartTotal = 0;

    document.querySelectorAll('.subtotal-input').forEach(function (input) {
        sparepartTotal += parseFloat(input.value) || 0;
    });

    let serviceTotal = 0;
    document.querySelectorAll('.service-checkbox:checked').forEach(function (checkbox) {
        serviceTotal += parseFloat(checkbox.dataset.price) || 0;
    });

    const grandTotal = sparepartTotal + serviceTotal;

    document.getElementById('total_service').value = serviceTotal;
    document.getElementById('total_sparepart').value = sparepartTotal;
    document.getElementById('grand_total_input').value = grandTotal;
    document.getElementById('grand_total_display').innerText =
        'Rp ' + grandTotal.toLocaleString('id-ID');
}

function syncVehicleForm() {
    const vehicleSelect = document.getElementById('vehicle_id');
    const vehicleId = vehicleSelect.value;
    const selectedOption = vehicleSelect.options[vehicleSelect.selectedIndex];
    const ownerNameInput = document.getElementById('owner_name');

    document.getElementById('new_vehicle_section').style.display =
        vehicleId === '' ? 'block' : 'none';

    if (vehicleId !== '') {
        ownerNameInput.value =
            selectedOption?.dataset.ownerName || '';
        ownerNameInput.readOnly = true;
    } else {
        ownerNameInput.readOnly = false;
    }

    ['license_plate', 'brand', 'model', 'year', 'color'].forEach(function (id) {
        const input = document.getElementById(id);
        if (input) {
            input.required = vehicleId === '';
        }
    });
}

function syncPaymentForm() {
    const paymentMethod = document.getElementById('payment_method').value;
    const paymentStatus = document.getElementById('payment_status');
    const isGateway = ['qris', 'transfer'].includes(paymentMethod);

    if (isGateway) {
        paymentStatus.value = 'unpaid';
        document.getElementById('qris_notice').style.display = 'block';
    } else {
        document.getElementById('qris_notice').style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('vehicle_id').addEventListener('change', syncVehicleForm);
    document.getElementById('payment_method').addEventListener('change', syncPaymentForm);
    document.getElementById('payment_status').addEventListener('change', function () {
        if (['qris', 'transfer'].includes(document.getElementById('payment_method').value)) {
            this.value = 'unpaid';
        }
    });
    document.getElementById('addSparepart').addEventListener('click', addSparepartRow);

    document.querySelectorAll('.service-checkbox').forEach(function (checkbox) {
        checkbox.addEventListener('change', calculateTotal);
    });

    document.getElementById('sparepartRows').addEventListener('change', function (event) {
        if (event.target.classList.contains('sparepart-select')) {
            updatePrice(event.target);
        }
    });

    document.getElementById('sparepartRows').addEventListener('input', function (event) {
        if (event.target.classList.contains('new-sparepart-price')) {
            const row = event.target.closest('tr');
            row.querySelector('.price-input').value =
                parseFloat(event.target.value) || 0;
            calculateRow(row);
        }
    });

    document.getElementById('sparepartRows').addEventListener('input', function (event) {
        if (event.target.classList.contains('qty-input')) {
            calculateRow(event.target.closest('tr'));
        }
    });

    document.getElementById('sparepartRows').addEventListener('click', function (event) {
        if (event.target.classList.contains('remove-row')) {
            event.target.closest('tr').remove();
            calculateTotal();
        }
    });

    syncVehicleForm();
    syncPaymentForm();
    calculateTotal();
});
</script>
@endsection