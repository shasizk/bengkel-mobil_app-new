@extends('be.master')

@section('Workshop')
<div class="container-fluid" style="margin-top: 30px;">
    <div class="row mb-4">
        <div class="col-lg-12">
            <div class="card border-0 shadow-sm text-white" style="border-radius: 24px; background: linear-gradient(135deg, #0f172a, #14532d);">
                <div class="card-body p-4 p-lg-5 d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div>
                        <p class="mb-2 text-uppercase" style="letter-spacing: .25em; color: rgba(255,255,255,.7); font-size: 12px;">Workshop Control</p>
                        <h2 class="fw-bold mb-2">Status Bengkel</h2>
                        <p class="mb-0" style="color: rgba(255,255,255,.78); max-width: 760px;">Owner bisa membuka atau menutup bengkel dari halaman ini. Status yang aktif akan langsung ditampilkan ke client dan menentukan apakah booking customer bisa dikirim.</p>
                    </div>
                    <div class="text-md-end">
                        <div class="badge bg-{{ $workshopStatus['badge_class'] ?? 'success' }} px-3 py-2 mb-2">{{ strtoupper($workshopStatus['label'] ?? 'Buka') }}</div>
                        <div class="small" style="color: rgba(255,255,255,.75);">{{ $workshopStatus['message'] ?? '' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 20px;">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h4 class="fw-bold mb-1">Atur Status Operasional</h4>
                    <p class="text-muted mb-0">Gunakan sakelar ini untuk mengaktifkan atau menonaktifkan booking customer.</p>
                </div>
                <div class="card-body px-4 pb-4">
                    <form method="POST" action="{{ backend_route('admin.workshop.update') }}" class="d-flex flex-column gap-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_open" value="0">
                        <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-light border flex-wrap gap-3">
                            <div>
                                <h5 class="mb-1">Bengkel {{ ($workshopStatus['is_open'] ?? true) ? 'sedang buka' : 'sedang tutup' }}</h5>
                                <p class="mb-0 text-muted">Status ini tampil di halaman client dan menentukan apakah booking bisa dikirim.</p>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <label class="mb-0 fw-semibold">Tutup</label>
                                <div class="form-check form-switch mb-0" style="font-size: 1.2rem;">
                                    <input class="form-check-input" type="checkbox" name="is_open" value="1" {{ ($workshopStatus['is_open'] ?? true) ? 'checked' : '' }}>
                                </div>
                                <label class="mb-0 fw-semibold">Buka</label>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="open_time" class="form-label fw-semibold">Jam Buka</label>
                                <input type="time" id="open_time" name="open_time" value="{{ $setting?->open_time ?? ($workshopStatus['open_time'] ?? '08:00') }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="close_time" class="form-label fw-semibold">Jam Tutup</label>
                                <input type="time" id="close_time" name="close_time" value="{{ $setting?->close_time ?? ($workshopStatus['close_time'] ?? '17:00') }}" class="form-control" required>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary px-4" style="border-radius: 999px;">Simpan Status</button>
                            <a href="{{ backend_route('admin.dashboard.index') }}" class="btn btn-light px-4" style="border-radius: 999px;">Kembali ke Dashboard</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-4 mb-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 20px;">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h4 class="fw-bold mb-1">Ringkasan</h4>
                    <p class="text-muted mb-0">Informasi yang akan terlihat oleh client.</p>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span>Status saat ini</span>
                        <strong class="text-{{ $workshopStatus['badge_class'] ?? 'success' }}">{{ strtoupper($workshopStatus['label'] ?? 'Buka') }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span>Customer booking</span>
                        <strong>{{ ($workshopStatus['is_open'] ?? true) ? 'Bisa' : 'Tidak bisa' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span>Update terakhir</span>
                        <strong>{{ $setting?->updated_at?->format('d M Y H:i') ?? '-' }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
