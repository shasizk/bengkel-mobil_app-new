@extends('fe.master')

@section('content')
  @php($profilePhoto = $user->profile_photo_url)
  @php($initials = $user->initials())
  @php($heroBackground = $profilePhoto ?: asset('fe/assets/images/hero_1.jpg'))
  
<style>
    .client-profile-shell {
      background: 
        radial-gradient(circle at top left, rgba(13, 148, 136, 0.08), transparent 25%),
        radial-gradient(circle at bottom right, rgba(14, 116, 144, 0.06), transparent 25%),
        linear-gradient(180deg, #f4f8fb 0%, #f9fbff 100%);
      /* Menambahkan padding-top lebih besar agar konten tidak tertutup navbar yang melayang */
      padding: 120px 0 60px !important; 
    }
    .client-profile-banner {
      position: relative;
      overflow: hidden;
      border-radius: 24px;
      background: linear-gradient(135deg, rgba(15, 23, 42, 0.98), rgba(8, 145, 178, 0.88));
      box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
      margin-top: 0; /* Dihapus karena jarak sudah diatasi oleh padding shell */
    }
    .client-profile-banner::before {
      content: "";
      position: absolute;
      inset: 0;
      background-image: 
        linear-gradient(90deg, rgba(15, 23, 42, 0.95) 0%, rgba(15, 23, 42, 0.8) 50%, rgba(15, 23, 42, 0.4) 100%),
        url('{{ $heroBackground }}');
      background-position: center;
      background-size: cover;
      background-repeat: no-repeat;
      opacity: 0.35;
    }
    .client-profile-banner-content {
      position: relative;
      z-index: 1;
      padding: 36px 40px;
    }
    .client-profile-card {
      border: 1px solid rgba(15, 23, 42, 0.06);
      background: #ffffff !important;
      box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04);
      transition: all 0.3s ease;
    }
    .client-profile-card--dark {
      background: linear-gradient(145deg, #0f172a 0%, #164e63 100%) !important;
      border: 0;
      box-shadow: 0 14px 35px rgba(15, 23, 42, 0.15);
    }
    .form-control:focus {
      border-color: #0ea5e9;
      box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.15);
    }
    @media (max-width: 991.98px) {
      .client-profile-shell {
        padding: 100px 0 40px !important;
      }
      .client-profile-banner-content {
        padding: 28px 20px;
      }
    }
  </style>

  <div class="client-profile-shell">
    <div class="container">
      <!-- Banner Section -->
      <div class="client-profile-banner mb-4">
        <div class="client-profile-banner-content">
          <div class="row align-items-center">
            <div class="col-lg-8">
              <span class="d-inline-block mb-2 text-uppercase font-weight-bold" style="letter-spacing: .2em; color: #38bdf8; font-size: 11px;">Account Center</span>
              <h1 class="text-white font-weight-bold mb-2" style="font-size: 28px;">My Profile</h1>
              <p class="mb-0 text-white-50" style="max-width: 600px; font-size: 14px;">Kelola foto profil, data akun, dan keamanan akun Anda dengan mudah dari satu tempat.</p>
            </div>
            <div class="col-lg-4 text-lg-right mt-3 mt-lg-0">
              <a href="{{ route('home') }}" class="btn btn-light px-4 py-2 font-weight-medium shadow-sm" style="border-radius: 50px; font-size: 14px;">
                <i class="icon-arrow-left mr-2"></i>Kembali ke Home
              </a>
            </div>
          </div>
        </div>
      </div>

      @if (session('status') === 'profile-updated')
        <div class="alert alert-success shadow-sm mb-4 border-0" style="border-radius: 14px; background-color: #d1fae5; color: #065f46;">
          <i class="icon-check-circle mr-2"></i> Profil berhasil diperbarui.
        </div>
      @endif

      <!-- Main Content Grid -->
      <div class="row">
        <!-- Kolom Kiri: Informasi Singkat & Avatar -->
        <div class="col-lg-4 mb-4">
          <div class="client-profile-card client-profile-card--dark p-4 p-xl-4 text-white h-100" style="border-radius: 24px;">
            <div class="text-center">
              @if ($profilePhoto)
                <img src="{{ $profilePhoto }}" alt="{{ $user->name }}" id="clientProfilePreview" class="mb-3 shadow" style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 3px solid rgba(255,255,255,0.2);">
              @else
                <div id="clientProfileFallback" class="d-inline-flex align-items-center justify-content-center mb-3 shadow" style="width: 100px; height: 100px; border-radius: 50%; font-size: 30px; font-weight: 700; color: #0f172a; background: linear-gradient(135deg, #bae6fd, #a7f3d0);">
                  {{ $initials }}
                </div>
                <img src="" alt="{{ $user->name }}" id="clientProfilePreview" class="mb-3 shadow d-none" style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 3px solid rgba(255,255,255,0.2);">
              @endif

              <div>
                <span class="badge px-3 py-1 mb-2" style="background: rgba(255,255,255,0.1); color: #bae6fd; border-radius: 50px; font-size: 11px; font-weight: 500;">Customer Account</span>
                <h4 class="text-white font-weight-bold mb-1" style="font-size: 18px;">{{ $user->name }}</h4>
                <p class="text-white-50 mb-3" style="font-size: 13px; word-break: break-all;">{{ $user->email }}</p>
              </div>
            </div>

            <hr style="border-color: rgba(255,255,255,0.1); margin: 20px 0;">

            <div class="row text-center">
              <div class="col-6 pr-1">
                <div class="p-2.5 h-100" style="border-radius: 14px; background: rgba(255,255,255,0.05);">
                  <span class="d-block text-uppercase text-white-50 mb-1" style="font-size: 10px; letter-spacing: .1em;">No. HP</span>
                  <strong style="font-size: 13px;">{{ $user->phone ?: '-' }}</strong>
                </div>
              </div>
              <div class="col-6 pl-1">
                <div class="p-2.5 h-100" style="border-radius: 14px; background: rgba(255,255,255,0.05);">
                  <span class="d-block text-uppercase text-white-50 mb-1" style="font-size: 10px; letter-spacing: .1em;">Kendaraan</span>
                  <strong style="font-size: 13px;">{{ $stats['total_vehicles'] }} Unit</strong>
                </div>
              </div>
            </div>

            <div class="mt-3 p-3" style="border-radius: 14px; background: rgba(255,255,255,0.05);">
              <span class="d-block text-uppercase text-white-50 mb-1" style="font-size: 10px; letter-spacing: .1em;">Alamat Utama</span>
              <p class="mb-0 text-white-50" style="font-size: 13px; line-height: 1.4;">{{ $user->address ?: 'Alamat belum diisi.' }}</p>
            </div>
          </div>
        </div>

        <!-- Kolom Kanan: Statistik, Update Profil & Ganti Password -->
        <div class="col-lg-8">
          <!-- Kartu Statistik Atas -->
          <div class="row mb-4">
            <div class="col-md-6 mb-3 mb-md-0">
              <div class="client-profile-card p-3 px-4 d-flex align-items-center justify-content-between" style="border-radius: 18px;">
                <div>
                  <span class="text-muted d-block mb-1" style="font-size: 12px; font-weight: 500;">Total Booking</span>
                  <h3 class="mb-0 font-weight-bold text-dark">{{ $stats['total_bookings'] }}</h3>
                </div>
                <div class="icon-wrap bg-light text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                  <i class="icon-calendar" style="font-size: 18px;"></i>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="client-profile-card p-3 px-4 d-flex align-items-center justify-content-between" style="border-radius: 18px;">
                <div>
                  <span class="text-muted d-block mb-1" style="font-size: 12px; font-weight: 500;">Booking Selesai</span>
                  <h3 class="mb-0 font-weight-bold text-success">{{ $stats['completed_bookings'] }}</h3>
                </div>
                <div class="icon-wrap bg-light text-success rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                  <i class="icon-check" style="font-size: 18px;"></i>
                </div>
              </div>
            </div>
          </div>

          <!-- Form Update Profil -->
          <div class="client-profile-card p-4 p-lg-4 mb-4" style="border-radius: 20px;">
            <div class="mb-4">
              <h4 class="text-dark font-weight-bold mb-1" style="font-size: 18px;">Informasi Profil</h4>
              <p class="text-muted mb-0" style="font-size: 13px;">Perbarui informasi profil dan alamat email akun Anda.</p>
            </div>

            <form method="POST" action="{{ route('client.profile.update') }}" enctype="multipart/form-data">
              @csrf
              @method('PATCH')

              <div class="form-row">
                <div class="form-group col-md-6">
                  <label class="font-weight-medium text-dark" style="font-size: 13px;">Nama Lengkap</label>
                  <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" style="border-radius: 10px; height: 44px; font-size: 14px;" required>
                  @error('name') <small class="text-danger d-block mt-1">{{ $message }}</small> @enderror
                </div>
                <div class="form-group col-md-6">
                  <label class="font-weight-medium text-dark" style="font-size: 13px;">Email Notifikasi</label>
                  <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" style="border-radius: 10px; height: 44px; font-size: 14px;" required>
                  @error('email') <small class="text-danger d-block mt-1">{{ $message }}</small> @enderror
                </div>
              </div>

              <div class="form-row">
                <div class="form-group col-md-6">
                  <label class="font-weight-medium text-dark" style="font-size: 13px;">No. HP / WhatsApp</label>
                  <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control" style="border-radius: 10px; height: 44px; font-size: 14px;">
                  @error('phone') <small class="text-danger d-block mt-1">{{ $message }}</small> @enderror
                </div>
                <div class="form-group col-md-6">
                  <label class="font-weight-medium text-dark" style="font-size: 13px;">Ganti Foto Profil</label>
                  <input type="file" name="profile_photo" id="client_profile_photo" accept=".jpg,.jpeg,.png,.webp" class="form-control-file pt-1" style="font-size: 13px;">
                  @error('profile_photo') <small class="text-danger d-block mt-1">{{ $message }}</small> @enderror
                </div>
              </div>

              <div class="form-group mb-4">
                <label class="font-weight-medium text-dark" style="font-size: 13px;">Alamat Lengkap</label>
                <textarea name="address" rows="3" class="form-control" style="border-radius: 10px; font-size: 14px;">{{ old('address', $user->address) }}</textarea>
                @error('address') <small class="text-danger d-block mt-1">{{ $message }}</small> @enderror
              </div>

              <button type="submit" class="btn btn-primary px-4 py-2 font-weight-medium shadow-sm" style="border-radius: 50px; font-size: 14px;">Simpan Perubahan</button>
            </form>
          </div>

          <!-- Form Keamanan Akun (Ganti Password) -->
          <div class="client-profile-card p-4 p-lg-4" style="border-radius: 20px;">
            <div class="mb-4">
              <h4 class="text-dark font-weight-bold mb-1" style="font-size: 18px;">Keamanan Akun</h4>
              <p class="text-muted mb-0" style="font-size: 13px;">Pastikan akun Anda menggunakan password yang aman dan diperbarui secara berkala.</p>
            </div>

            <form method="POST" action="{{ route('client.password.update') }}">
              @csrf
              @method('PUT')

              <div class="form-group">
                <label class="font-weight-medium text-dark" style="font-size: 13px;">Password Saat Ini</label>
                <input type="password" name="current_password" class="form-control" style="border-radius: 10px; height: 44px; font-size: 14px;">
                @if ($errors->updatePassword->has('current_password'))
                  <small class="text-danger d-block mt-1">{{ $errors->updatePassword->first('current_password') }}</small>
                @endif
              </div>

              <div class="form-row">
                <div class="form-group col-md-6">
                  <label class="font-weight-medium text-dark" style="font-size: 13px;">Password Baru</label>
                  <input type="password" name="password" class="form-control" style="border-radius: 10px; height: 44px; font-size: 14px;">
                  @if ($errors->updatePassword->has('password'))
                    <small class="text-danger d-block mt-1">{{ $errors->updatePassword->first('password') }}</small>
                  @endif
                </div>
                <div class="form-group col-md-6">
                  <label class="font-weight-medium text-dark" style="font-size: 13px;">Konfirmasi Password Baru</label>
                  <input type="password" name="password_confirmation" class="form-control" style="border-radius: 10px; height: 44px; font-size: 14px;">
                  @if ($errors->updatePassword->has('password_confirmation'))
                    <small class="text-danger d-block mt-1">{{ $errors->updatePassword->first('password_confirmation') }}</small>
                  @endif
                </div>
              </div>

              <button type="submit" class="btn btn-dark px-4 py-2 font-weight-medium shadow-sm" style="border-radius: 50px; font-size: 14px;">Perbarui Password</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const input = document.getElementById('client_profile_photo');
      const preview = document.getElementById('clientProfilePreview');
      const fallback = document.getElementById('clientProfileFallback');

      if (!input || !preview) return;

      input.addEventListener('change', function (event) {
        const file = event.target.files && event.target.files[0];
        if (!file) return;

        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');

        if (fallback) {
          fallback.classList.add('d-none');
        }
      });
    });
  </script>
@endsection