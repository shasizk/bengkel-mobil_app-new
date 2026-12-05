@extends('fe.master')

@section('content')
  @php
    $workshopStatus = $workshopStatus ?? workshop_status();
    $isWorkshopOpen = $workshopStatus['is_open'] ?? true;
    $bookingDays = collect($bookingAvailability['days'] ?? []);
    $bookedDates = $bookingDays->where('is_full', true)->pluck('date')->values()->all();
  @endphp
  <div class="ftco-blocks-cover-1">
    <div class="ftco-cover-1 overlay" style="background-image: url('{{ asset('fe/assets/images/hero_2.jpg') }}')">
      <div class="container">
        <div class="row align-items-center">
          <div class="col-lg-8 text-white">
            <span class="d-inline-block px-3 py-2 mb-3" style="background: rgba(255,255,255,.12); border-radius: 999px;">Menu Booking</span>
            <h1 class="mb-3">Form Booking Servis Customer</h1>
            <p class="mb-0" style="font-size: 18px; max-width: 760px;">
              Isi data customer, kendaraan, jadwal, keluhan, dan layanan di halaman ini.
              Setelah submit, booking langsung masuk ke dashboard admin.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="site-section pt-0 pb-0 bg-light" id="booking-form">
    <div class="container">
      <div class="row">
        <div class="col-12">
          <form action="{{ route('client.booking.store') }}" method="POST" class="trip-form">
            @csrf

            <div class="row align-items-center mb-4">
              <div class="col-md-8">
                <h3 class="m-0">Form Booking Bengkel</h3>
                <p class="mb-0 text-muted">Silakan isi sesuai data customer dan kendaraan.</p>
              </div>
              <div class="col-md-4 text-md-right">
                <span class="text-primary">{{ $services->count() }}</span> <span>layanan tersedia</span>
              </div>
            </div>

            <div class="alert alert-{{ $isWorkshopOpen ? 'success' : 'danger' }} d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
              <div>
                <strong>Status Bengkel: {{ $workshopStatus['label'] ?? ($isWorkshopOpen ? 'Buka' : 'Tutup') }}</strong>
                <div class="small">{{ $workshopStatus['message'] ?? '' }}</div>
              </div>
              <span class="badge badge-{{ $workshopStatus['badge_class'] ?? ($isWorkshopOpen ? 'success' : 'danger') }} px-3 py-2" style="font-size: 12px;">{{ strtoupper($workshopStatus['label'] ?? ($isWorkshopOpen ? 'Buka' : 'Tutup')) }}</span>
            </div>

            @if(session('success'))
              <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if($errors->any())
              <div class="alert alert-danger">
                <strong>Data belum lengkap.</strong>
                <div class="mt-2">
                  @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                  @endforeach
                </div>
              </div>
            @endif

            <div class="alert alert-info mb-3">
              Jam operasional bengkel: <strong>{{ $workshopHours['open_time'] ?? '08:00' }}</strong> sampai <strong>{{ $workshopHours['close_time'] ?? '17:00' }}</strong>. Setiap booking butuh jeda pengerjaan minimal <strong>2 jam</strong>.
            </div>

            <div class="alert alert-secondary border mb-4" id="booking-availability-box">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                  <strong>Ketersediaan Jadwal</strong>
                  <div class="small text-muted">Pilih tanggal dan jam untuk melihat status tersedia atau tidak.</div>
                </div>
                <span class="badge badge-light border" id="booking-availability-badge">Belum dipilih</span>
              </div>
              <div class="mt-2 small" id="booking-availability-message">Isi tanggal dan jam booking terlebih dahulu.</div>
            </div>

        <div class="row">
          <div class="col-12 mb-3"><h4 class="text-primary">Data Customer</h4></div>

          <div class="form-group col-md-12">
            <label for="customer_id">Pilih Data Customer</label>
            <select id="customer_id" name="customer_id" class="form-control">
              <option value="account"
                data-name="{{ $clientUser->name }}" data-email="{{ $clientUser->email }}"
                data-phone="{{ $clientUser->phone }}" data-address="{{ $clientUser->address }}"
                {{ old('customer_id', 'account') === 'account' ? 'selected' : '' }}>
                ({{ $clientUser->name }})
              </option>
              @foreach($customerProfiles as $cp)
                <option value="{{ $cp->id }}"
                  data-name="{{ $cp->name }}" data-email="{{ $cp->email }}"
                  data-phone="{{ $cp->phone }}" data-address="{{ $cp->address }}"
                  {{ (string) old('customer_id') === (string) $cp->id ? 'selected' : '' }}>
                  {{ $cp->name }} — {{ $cp->phone }}
                </option>
              @endforeach
              <option value="new" {{ old('customer_id') === 'new' ? 'selected' : '' }}>+ Tambah customer baru</option>
            </select>
          </div>

          <div class="form-group col-md-4">
            <label for="name">Nama</label>
            <input type="text" id="name" name="name" value="{{ old('name', $clientUser->name ?? '') }}" class="form-control" required>
          </div>
          <div class="form-group col-md-4">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $clientUser->email ?? '') }}" class="form-control">
          </div>
          <div class="form-group col-md-4">
            <label for="phone">No. HP</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $clientUser->phone ?? '') }}" class="form-control" required>
          </div>
          <div class="form-group col-md-12">
            <label for="address">Alamat</label>
            <textarea id="address" name="address" class="form-control" rows="3">{{ old('address', $clientUser->address ?? '') }}</textarea>
          </div>
        </div>

        <div class="row mt-3">
          <div class="col-12 mb-3"><h4 class="text-primary">Data Kendaraan</h4></div>

          <div class="form-group col-md-12">
            <label for="vehicle_id">Kendaraan</label>
            <select id="vehicle_id" name="vehicle_id" class="form-control" required>
              <option value="">-- Pilih Kendaraan --</option>
              @foreach($vehicles as $v)
                <option value="{{ $v->id }}"
                  data-brand="{{ $v->brand }}" data-model="{{ $v->model }}" data-year="{{ $v->year }}"
                  data-plate="{{ $v->license_plate }}" data-color="{{ $v->color }}"
                  {{ (string) old('vehicle_id') === (string) $v->id ? 'selected' : '' }}>
                  {{ trim($v->brand . ' ' . $v->model) ?: 'Kendaraan' }} — {{ $v->license_plate }}
                </option>
              @endforeach
              <option value="new" {{ old('vehicle_id') === 'new' ? 'selected' : '' }}>+ Tambah kendaraan baru</option>
            </select>
          </div>

          <div class="form-group col-md-4">
            <label for="brand">Merek</label>
            <input type="text" id="brand" name="brand" value="{{ old('brand') }}" class="form-control" placeholder="Toyota">
          </div>
          <div class="form-group col-md-4">
            <label for="model">Model</label>
            <input type="text" id="model" name="model" value="{{ old('model') }}" class="form-control" placeholder="Avanza">
          </div>
          <div class="form-group col-md-4">
            <label for="year">Tahun</label>
            <input type="number" id="year" name="year" value="{{ old('year') }}" class="form-control" placeholder="2022">
          </div>
          <div class="form-group col-md-6">
            <label for="license_plate">Plat Nomor</label>
            <input type="text" id="license_plate" name="license_plate" value="{{ old('license_plate') }}" class="form-control text-uppercase" placeholder="B 1234 XYZ">
          </div>
          <div class="form-group col-md-6">
            <label for="color">Warna</label>
            <input type="text" id="color" name="color" value="{{ old('color') }}" class="form-control" placeholder="Hitam">
          </div>
        </div>
            <div class="row mt-3">
              <div class="col-12 mb-3">
                <h4 class="text-primary">Jadwal dan Keluhan</h4>
              </div>
              <div class="form-group col-md-4">
                <label for="booking_date">Tanggal Booking</label>
                <input type="date" id="booking_date" name="booking_date" value="{{ old('booking_date') }}" min="{{ now()->toDateString() }}" class="form-control" data-booking-date-input required>
                <small class="text-muted d-block mt-1">Status ketersediaan akan tampil otomatis setelah tanggal dipilih.</small>
              </div>
              <div class="form-group col-md-4">
                <label for="booking_time">Jam Booking</label>
               <input type="time"
                      id="booking_time"
                      name="booking_time"
                      value="{{ old('booking_time') }}"
                      min="{{ $workshopHours['open_time'] ?? '08:00' }}"
                      max="{{ $workshopHours['close_time'] ?? '17:00' }}"
                      class="form-control"
                      data-booking-time-input
                      required>
                <small class="text-muted d-block mt-1">Booking akan ditolak jika terlalu dekat dengan booking lain.</small>
              </div>
              <div class="form-group col-md-12">
                <label for="complaint">Keluhan</label>
                <textarea id="complaint" name="complaint" rows="4" class="form-control" placeholder="Contoh: mesin bergetar, rem kurang pakem, oli ingin diganti" required>{{ old('complaint') }}</textarea>
              </div>
            </div>

            <div class="row mt-3">
              <div class="col-12 mb-3">
                <h4 class="text-primary">Preferensi Pembayaran</h4>
              </div>
              <div class="form-group col-md-6">
                <label for="payment_preference">Metode yang Diinginkan</label>
                <select id="payment_preference" name="payment_preference" class="form-control" required>
                  <option value="cash" {{ old('payment_preference', 'cash') === 'cash' ? 'selected' : '' }}>Cash di Kasir</option>
                  <option value="transfer" {{ old('payment_preference') === 'transfer' ? 'selected' : '' }}>Debit / Transfer</option>
                  <option value="qris" {{ old('payment_preference') === 'qris' ? 'selected' : '' }}>QRIS</option>
                </select>
              </div>
              <div class="form-group col-md-6 d-flex align-items-end">
                <div class="alert alert-info w-100 mb-0">
                  Jika memilih debit atau QRIS, admin akan menyiapkan pembayaran digital sesuai total yang ditentukan saat transaksi dibuat.
                </div>
              </div>
            </div>

            <div class="row mt-3">
              <div class="col-12 mb-3">
                <h4 class="text-primary">Pilih Layanan</h4>
              </div>
              @forelse($services as $service)
                <div class="col-lg-4 col-md-6 mb-4">
                  <label class="d-block h-100 p-4 bg-white" style="border: 1px solid #e9ecef; border-radius: 14px; cursor: pointer;">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                      <strong>{{ $service->service_name }}</strong>
                      <input
                        type="checkbox"
                        name="service_ids[]"
                        value="{{ $service->id }}"
                        {{ in_array($service->id, old('service_ids', [])) ? 'checked' : '' }}
                      >
                    </div>
                    <div class="d-flex justify-content-between">
                      <span class="text-primary font-weight-bold">Rp {{ number_format($service->price, 0, ',', '.') }}</span>
                      <span>{{ $service->estimated_time }} menit</span>
                    </div>
                  </label>
                </div>
              @empty
                <div class="col-12">
                  <div class="alert alert-warning mb-0">Belum ada layanan aktif di database.</div>
                </div>
              @endforelse
            </div>

            <div class="row mt-2">
              <div class="col-lg-6">
                <input type="submit" value="{{ ($workshopStatus['is_open'] ?? true) ? 'Kirim Booking' : 'Booking Ditutup' }}" class="btn btn-primary px-4 py-3" {{ ($workshopStatus['is_open'] ?? true) ? '' : 'disabled' }}>
              </div>
              @if(! ($workshopStatus['is_open'] ?? true))
                <div class="col-lg-6 d-flex align-items-center">
                  <small class="text-danger">Customer tidak dapat mengirim booking saat bengkel tutup. Silakan tunggu status berubah menjadi buka.</small>
                </div>
              @endif
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
  (function () {
    const $ = (id) => document.getElementById(id);

    // Pilih opsi lama: isi otomatis + kunci. Pilih "new": kosongkan + bisa diketik.
    const bindChooser = (select, fields) => {
      const apply = (fromUser) => {
        const isNew = select.value === 'new';
        const opt = select.options[select.selectedIndex];
        Object.entries(fields).forEach(([key, input]) => {
          input.readOnly = !isNew;
          if (!isNew && select.value !== '') {
            input.value = opt.dataset[key] || '';
          } else if (fromUser) {
            input.value = '';
          }
        });
      };
      select.addEventListener('change', () => apply(true));
      apply(false);
    };

    bindChooser($('customer_id'), {
      name: $('name'), email: $('email'), phone: $('phone'), address: $('address'),
    });

    bindChooser($('vehicle_id'), {
      brand: $('brand'), model: $('model'), year: $('year'),
      plate: $('license_plate'), color: $('color'),
    });
  })();
</script>

  <script>
    (function () {
      const bookedDates = @json($bookedDates);
      const bookingDays = @json($bookingDays->values());
      const input = document.querySelector('[data-booking-date-input]');
      const timeInput = document.querySelector('#booking_time');
      const statusBadge = document.querySelector('#booking-availability-badge');
      const statusMessage = document.querySelector('#booking-availability-message');

      if (!input) {
        return;
      }

      const durationMinutes = {{ booking_duration_minutes() }};

      const parseMinutes = (value) => {
        if (!value) {
          return null;
        }

        const [hours, minutes] = value.split(':').map(Number);
        return (hours * 60) + minutes;
      };

     const isPastDate = (dateValue) => {
  return dateValue < input.min;
};

const isPastDateTime = (dateValue, timeValue) => {
  if (!dateValue || !timeValue) {
    return false;
  }

  const today = '{{ now()->toDateString() }}';
  if (dateValue !== today) {
    return false;
  }

  const selectedMinutes = parseMinutes(timeValue);
  const nowMinutes = (Number('{{ now()->format('H') }}') * 60)
    + Number('{{ now()->format('i') }}');

  return selectedMinutes <= nowMinutes;
  };

  const findAvailableTime = (day) => {
    if (!day) return null;

    const open = parseMinutes(day.open_time || '{{ $bookingAvailability['open_time'] ?? '08:00' }}');
    const close = parseMinutes(day.close_time || '{{ $bookingAvailability['close_time'] ?? '17:00' }}');

    for (let minutes = open; minutes + durationMinutes <= close; minutes += 30) {
      if (isPastDateTime(input.value, `${String(Math.floor(minutes / 60)).padStart(2, '0')}:${String(minutes % 60).padStart(2, '0')}`)) {
        continue;
      }

      const isUsed = (day.booked_times || []).some((time) => {
        const bookedMinutes = parseMinutes(time);
        return bookedMinutes !== null &&
          Math.abs(minutes - bookedMinutes) < durationMinutes;
      });

      if (!isUsed) {
        const hours = String(Math.floor(minutes / 60)).padStart(2, '0');
        const mins = String(minutes % 60).padStart(2, '0');
        return `${hours}:${mins}`;
      }
    }

    return null;
  };

const isBlocked = (dateValue, timeValue) => {
  if (!dateValue || isPastDate(dateValue)) {
    return true;
  }

  if (isPastDateTime(dateValue, timeValue)) {
    return true;
  }

  const day = bookingDays.find((item) => item.date === dateValue);
  if (!day || !day.is_available) {
    return true;
  }

  const selectedMinutes = parseMinutes(timeValue);
  if (selectedMinutes === null) {
    return false;
  }

  return (day.booked_times || []).some((time) => {
    const bookedMinutes = parseMinutes(time);
    return bookedMinutes !== null &&
      Math.abs(selectedMinutes - bookedMinutes) < durationMinutes;
  });
};

const renderAvailability = () => {
  const selectedDate = input.value;
  const selectedTime = timeInput ? timeInput.value : '';

  if (!selectedDate) {
    statusBadge.textContent = 'Belum dipilih';
    statusBadge.className = 'badge badge-light border';
    statusMessage.textContent = 'Pilih tanggal booking terlebih dahulu.';
    return;
  }

  if (isPastDate(selectedDate)) {
    statusBadge.textContent = 'Tidak tersedia';
    statusBadge.className = 'badge badge-danger';
    statusMessage.textContent = 'Tanggal sudah lewat.';
    return;
  }

  if (!selectedTime) {
    statusBadge.textContent = 'Belum dipilih';
    statusBadge.className = 'badge badge-light border';
    statusMessage.textContent = 'Pilih jam booking terlebih dahulu.';
    return;
  }

  if (isPastDateTime(selectedDate, selectedTime)) {
    statusBadge.textContent = 'Jam terlewat';
    statusBadge.className = 'badge badge-danger';
    statusMessage.textContent = 'Jam tersebut sudah terlewat untuk hari ini.';
    return;
  }

  if (isBlocked(selectedDate, selectedTime)) {
    statusBadge.textContent = 'Tidak tersedia';
    statusBadge.className = 'badge badge-warning';
    statusMessage.textContent = 'Jam bentrok atau terlalu dekat dengan booking lain.';
    return;
  }

  statusBadge.textContent = 'Tersedia';
  statusBadge.className = 'badge badge-success';
  statusMessage.textContent = 'Tanggal dan jam tersedia untuk booking.';
};

input.addEventListener('change', function () {
  if (this.value && isPastDate(this.value)) {
    this.value = '';
    alert('Tanggal sudah lewat. Pilih tanggal hari ini atau tanggal berikutnya.');
  }

  renderAvailability();
});

if (timeInput) {
  timeInput.addEventListener('change', function () {
    const selectedDate = input.value;
    const selectedTime = this.value;

    if (!selectedDate || !selectedTime) {
      renderAvailability();
      return;
    }

    if (isPastDateTime(selectedDate, selectedTime)) {
      alert('Jam sudah terlewat. Pilih jam setelah waktu sekarang.');
      this.value = '';
      renderAvailability();
      return;
    }

    const day = bookingDays.find((item) => item.date === selectedDate);

    if (day) {
      const selectedMinutes = parseMinutes(selectedTime);
      const bookedTime = (day.booked_times || []).find((time) => {
        const bookedMinutes = parseMinutes(time);
        return bookedMinutes !== null &&
          Math.abs(selectedMinutes - bookedMinutes) < durationMinutes;
      });

      if (bookedTime) {
        const availableTime = findAvailableTime(day);

        if (availableTime) {
          alert(`Sudah ada booking pada jam ${bookedTime}. Silakan pilih jam ${availableTime} yang masih kosong.`);
        } else {
          alert(`Sudah ada booking pada jam ${bookedTime}. Tidak ada jam kosong pada tanggal tersebut.`);
        }
      }
    }

    renderAvailability();
  });

  timeInput.addEventListener('input', renderAvailability);
}

document.querySelector('form.trip-form')?.addEventListener('submit', function (event) {
  if (isPastDateTime(input.value, timeInput?.value)) {
    event.preventDefault();
    alert('Jam sudah terlewat. Pilih jam setelah waktu sekarang.');
  }
});

renderAvailability();
    })();
  </script>
@endsection

