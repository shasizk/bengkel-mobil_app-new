@extends('be.master')

@section('Booking')
<div class="container-fluid" style="margin-top: 30px;">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h4 class="fw-bold mb-0">Buat Booking Offline</h4>
            <a href="{{ backend_route('admin.booking.index') }}" class="btn btn-light">Kembali</a>
        </div>
        <div class="card-body">
            <form action="{{ backend_route('admin.booking.store') }}" method="POST">
                @csrf
                <div class="row">
                    <div class="col-12 mb-3">
                        <h5 class="fw-bold text-primary">Data Kendaraan</h5>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="fw-bold">Pilih Kendaraan Tersimpan</label>
                        <select name="vehicle_id" class="form-select" required>
                            <option value="">-- Pilih Kendaraan --</option>
                            @foreach($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}" {{ old('vehicle_id') == $vehicle->id ? 'selected' : '' }}>
                                    {{ $vehicle->license_plate }} - {{ $vehicle->owner_name ?? $vehicle->user->name ?? 'Guest' }} - {{ $vehicle->brand }} {{ $vehicle->model }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Kalau kendaraan belum ada, tambahkan dulu dari menu Vehicle.</small>
                    </div>

                    <div class="col-12 mb-3">
                        <h5 class="fw-bold text-primary">Data Customer</h5>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="fw-bold">Nama</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="fw-bold">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="fw-bold">No. HP</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="fw-bold">Alamat</label>
                        <input type="text" name="address" class="form-control" value="{{ old('address') }}">
                    </div>

                    <div class="col-12 mb-3">
                        <h5 class="fw-bold text-primary">Jadwal & Pembayaran</h5>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="fw-bold">Tanggal Booking</label>
                        <input type="date" name="booking_date" class="form-control" value="{{ old('booking_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" data-booking-date-input required>
                        <small class="text-muted d-block mt-1">Pilih tanggal yang masih tersedia di panel atas.</small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="fw-bold">Jam Booking</label>
                        <input type="time" name="booking_time" class="form-control" value="{{ old('booking_time', '09:00') }}" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="fw-bold">Preferensi Pembayaran</label>
                        <select name="payment_preference" class="form-select">
                            <option value="cash" {{ old('payment_preference', 'cash') === 'cash' ? 'selected' : '' }}>Cash (bayar di kasir)</option>
                            <option value="transfer" {{ old('payment_preference') === 'transfer' ? 'selected' : '' }}>Transfer / Debit</option>
                            <option value="qris" {{ old('payment_preference') === 'qris' ? 'selected' : '' }}>QRIS</option>
                        </select>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="fw-bold">Keluhan</label>
                        <textarea name="complaint" class="form-control" rows="3">{{ old('complaint') }}</textarea>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="fw-bold">Pilih Layanan</label>
                        <div class="row">
                            @foreach($services as $service)
                                <div class="col-md-4 mb-2">
                                    <label class="d-block p-3 border rounded">
                                        <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" {{ in_array($service->id, old('service_ids', [])) ? 'checked' : '' }}> {{ $service->service_name }} — Rp {{ number_format($service->price,0,',','.') }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                </div>
                <button type="submit" class="btn btn-primary">Simpan Booking</button>
            </form>
        </div>
    </div>
</div>
@endsection
