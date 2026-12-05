<?php

namespace App\Http\Controllers;

use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class BookingController extends Controller
{
    /**
     * Menampilkan daftar booking.
     */
    public function index()
    {
        $bookings = Booking::with(['user', 'vehicle', 'services.service', 'transaction.payment', 'mechanic'])->latest()->get();
        $mechanics = User::where('role', 'mekanik')->orderBy('name')->get();
        $title = 'Booking';

        return view('booking.index', compact('bookings', 'title', 'mechanics'));
    }

    public function store(Request $request)
    {
        $client = Auth::guard('client')->user();

        if (! $client || $client->role !== 'customer') {
            return $this->storeGuest($request);
        }

        $request->validate([
            'customer_id' => 'nullable|string',
            'vehicle_id' => 'required|string',
            'booking_date' => 'required|date|after_or_equal:today',
            'booking_time' => 'required|date_format:H:i',
            'payment_preference' => 'nullable|in:cash,transfer,qris',
            'complaint' => 'required|string',
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'exists:services,id',
        ]);

        $this->validateBookingSchedule(
            (string) $request->booking_date,
            (string) $request->booking_time
        );

        $customerChoice = $request->input('customer_id', 'account'); // account | id profil | new
        $vehicleChoice = $request->input('vehicle_id');              // id kendaraan | new
        $newCustomer = null;
        $newVehicle = null;

        if ($customerChoice === 'new') {
            $newCustomer = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'nullable|email|max:255',
                'phone' => 'required|string|max:255',
                'address' => 'nullable|string',
            ]);
        }

        if ($vehicleChoice === 'new') {
            $newVehicle = $request->validate([
                'brand' => 'required|string|max:255',
                'model' => 'required|string|max:255',
                'year' => 'required|digits:4|integer|min:1900|max:' . now()->year,
                'license_plate' => 'required|string|max:50',
                'color' => 'required|string|max:50',
            ]);
        }

        DB::transaction(function () use ($request, $client, $customerChoice, $vehicleChoice, $newCustomer, $newVehicle) {
            // 1. Data customer: akun sendiri, profil tersimpan, atau profil baru
            $profile = null;
            if ($customerChoice === 'new') {
                $profile = $client->customerProfiles()->create($newCustomer);
            } elseif ($customerChoice !== 'account') {
                $profile = $client->customerProfiles()->findOrFail($customerChoice);
            }

            // 2. Kendaraan: pilih yang lama atau simpan yang baru
            if ($vehicleChoice === 'new') {
                $plate = strtoupper(trim(preg_replace('/\s+/', ' ', $newVehicle['license_plate'])));
                $existing = Vehicle::where('license_plate', $plate)->first();

                if ($existing && (int) $existing->user_id !== (int) $client->id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'license_plate' => 'Plat nomor ini sudah terdaftar pada akun lain.',
                    ]);
                }

                $vehicle = $existing ?? new Vehicle();
                $vehicle->fill([
                    'user_id' => $client->id,
                    'owner_name' => $profile?->name,
                    'brand' => $newVehicle['brand'],
                    'model' => $newVehicle['model'],
                    'year' => $newVehicle['year'],
                    'license_plate' => $plate,
                    'color' => $newVehicle['color'],
                ])->save();
            } else {
                $vehicle = $client->vehicles()->findOrFail($vehicleChoice);
            }

            // 4. Simpan booking dan layanannya
            $booking = Booking::create([
                'user_id' => $client->id,
                'customer_profile_id' => $profile?->id,
                'vehicle_id' => $vehicle->id,
                'booking_date' => $request->booking_date,
                'booking_time' => $request->booking_time,
                'status' => 'pending',
                'complaint' => $request->complaint,
                'payment_preference' => $request->input('payment_preference', 'cash'),
            ]);

            foreach (Service::whereIn('id', $request->service_ids)->get() as $service) {
                BookingService::create([
                    'booking_id' => $booking->id,
                    'service_id' => $service->id,
                    'price' => $service->price,
                ]);
            }
        });

        return redirect()
            ->route('client.history')
            ->with('success', 'Booking berhasil dikirim. Riwayat booking Anda sudah diperbarui.')
            ->with('booking_submitted', true);
    }

    public function storeGuest(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:255',
            'address' => 'nullable|string',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'year' => 'nullable|digits:4|integer|min:1900|max:' . now()->year,
            'license_plate' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:50',
            'booking_date' => 'required|date|after_or_equal:today',
            'booking_time' => 'required|date_format:H:i',
            'payment_preference' => 'nullable|in:cash,transfer,qris',
            'complaint' => 'required|string',
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'exists:services,id',
        ]);

        $this->validateBookingSchedule(
            (string) $validated['booking_date'],
            (string) $validated['booking_time']
        );

        if (empty($validated['vehicle_id'])) {
            validator($request->all(), [
                'brand' => 'required|string|max:255',
                'model' => 'required|string|max:255',
                'year' => 'required|digits:4|integer|min:1900|max:' . now()->year,
                'license_plate' => 'required|string|max:50',
                'color' => 'required|string|max:50',
            ])->validate();
        }

        DB::transaction(function () use ($validated) {
            $user = Auth::guard('client')->check() && Auth::guard('client')->user()->role === 'customer'
                ? Auth::guard('client')->user()
                : User::firstOrNew(['email' => $validated['email']]);

            if ($user->exists && $user->role !== 'customer') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email' => 'Email ini sudah dipakai akun internal. Gunakan email customer yang berbeda.',
                ]);
            }

            if (! $user->exists) {
                $user->fill([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'address' => $validated['address'] ?? null,
                    'role' => 'customer',
                ]);
                $user->password = Str::random(16);
            } else {
                $user->fill([
                    'name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'address' => $validated['address'] ?? null,
                ]);
            }

            $user->save();

            if (! empty($validated['vehicle_id'])) {
                $vehicle = Vehicle::where('user_id', $user->id)->findOrFail($validated['vehicle_id']);
            } else {
                $vehicle = Vehicle::firstOrNew([
                    'license_plate' => strtoupper($validated['license_plate']),
                ]);
                $vehicle->fill([
                    'user_id' => $user->id,
                    'brand' => $validated['brand'],
                    'model' => $validated['model'],
                    'year' => $validated['year'],
                    'license_plate' => strtoupper($validated['license_plate']),
                    'color' => $validated['color'],
                ]);
                $vehicle->save();
            }

            $booking = Booking::create([
                'user_id' => $user->id,
                'vehicle_id' => $vehicle->id,
                'booking_date' => $validated['booking_date'],
                'booking_time' => $validated['booking_time'],
                'status' => 'pending',
                'complaint' => $validated['complaint'],
                'payment_preference' => $validated['payment_preference'] ?? 'cash',
            ]);

            $services = Service::whereIn('id', $validated['service_ids'])->get();

            foreach ($services as $service) {
                BookingService::create([
                    'booking_id' => $booking->id,
                    'service_id' => $service->id,
                    'price' => $service->price,
                ]);
            }
        });

        if (Auth::guard('client')->check()) {
            return redirect()
                ->route('client.history')
                ->with('success', 'Booking berhasil dikirim. Riwayat booking Anda sudah diperbarui.')
                ->with('booking_submitted', true);
        }

        return redirect()
            ->route('home')
            ->with('success', 'Booking berhasil dikirim dan sudah masuk ke daftar admin.');
    }

    protected function validateBookingSchedule(string $date, string $time): void
    {
        $selectedDateTime = Carbon::createFromFormat(
            'Y-m-d H:i',
            $date.' '.$time,
            config('app.timezone', 'Asia/Jakarta')
        );

        if (! $selectedDateTime) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'booking_time' => 'Tanggal atau jam booking tidak valid.',
            ]);
        }

        if ($selectedDateTime->lte(now())) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'booking_time' => 'Jam sudah terlewat. Pilih jam setelah waktu sekarang untuk hari ini.',
            ]);
        }

        $openTime = (string) config('workshop.open_time', '08:00');
        $closeTime = (string) config('workshop.close_time', '17:00');
        $selectedTime = $selectedDateTime->format('H:i');

        if ($selectedTime < $openTime || $selectedTime > $closeTime) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'booking_time' => 'Jam booking harus antara '.$openTime.' sampai '.$closeTime.'.',
            ]);
        }

        $availability = booking_date_status($date);

        if ($availability['is_full']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'booking_date' => 'Tanggal ini sudah penuh. Silakan pilih tanggal lain.',
            ]);
        }

        if (booking_time_conflict($date, $time)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'booking_time' => 'Sudah ada booking pada jam atau sekitar jam tersebut. Silakan pilih jam lain dengan jeda minimal 2 jam.',
            ]);
        }
    }

    /**
     * Update status booking (Pending, Confirmed, dll).
     */
    public function updateStatus($id, $status)
    {
        $authUser = backend_user();
        $role = $authUser?->role;

        if (! in_array($role, ['admin', 'mekanik'], true)) {
            return redirect()
                ->to(backend_route('admin.booking.index'))
                ->with('error', 'Anda tidak memiliki akses untuk mengubah status booking.');
        }

        $booking = Booking::with(['user', 'vehicle', 'services.service'])->findOrFail($id);

        if ($role === 'admin') {
            if (! in_array($status, ['confirmed', 'cancelled'], true)) {
                return redirect()
                    ->to(backend_route('admin.booking.index'))
                    ->with('error', 'Admin hanya bisa konfirmasi atau membatalkan booking.');
            }

            if ($booking->status !== 'pending') {
                return redirect()
                    ->to(backend_route('admin.booking.index'))
                    ->with('error', 'Hanya booking dengan status pending yang bisa dikonfirmasi atau dibatalkan.');
            }
        }

        if ($role === 'mekanik') {
            if (! in_array($status, ['in_progress', 'completed'], true)) {
                return redirect()
                    ->to(backend_route('admin.booking.index'))
                    ->with('error', 'Mekanik hanya bisa mulai kerja atau konfirmasi selesai.');
            }

            if ($status === 'in_progress') {
                $canStartOffline = $booking->booking_source === 'offline'
                    && $booking->status === 'pending';
                $canStartOnline = $booking->booking_source !== 'offline'
                    && $booking->status === 'confirmed';

                if (! $canStartOffline && ! $canStartOnline) {
                    return redirect()
                        ->to(backend_route('admin.booking.index'))
                        ->with('error', 'Booking belum bisa mulai dikerjakan.');
                }

                if ($booking->mekanik_id && (int) $booking->mekanik_id !== (int) $authUser->id) {
                    return redirect()
                        ->to(backend_route('admin.booking.index'))
                        ->with('error', 'Booking ini sudah ditangani mekanik lain.');
                }

                $booking->mekanik_id = $authUser->id;
            }

            if ($status === 'completed') {
                if ($booking->status !== 'in_progress') {
                    return redirect()
                        ->to(backend_route('admin.booking.index'))
                        ->with('error', 'Booking harus berstatus in progress sebelum diselesaikan.');
                }

                if ((int) $booking->mekanik_id !== (int) $authUser->id) {
                    return redirect()
                        ->to(backend_route('admin.booking.index'))
                        ->with('error', 'Hanya mekanik yang menangani yang bisa menyelesaikan booking ini.');
                }
            }
        }

        $booking->status = $status;
        $booking->save();

        $emailFailureMessage = null;

        if ($status === 'confirmed' && $booking->user?->email) {
            try {
                Mail::to($booking->user->email)->send(new BookingConfirmedMail($booking));
            } catch (\Throwable $exception) {
                Log::warning('Failed to send booking confirmation email.', [
                    'booking_id' => $booking->id,
                    'email' => $booking->user->email,
                    'message' => $exception->getMessage(),
                ]);

                $emailFailureMessage = 'Status booking berhasil diubah, tetapi email konfirmasi gagal dikirim ke '.$booking->user->email.'.';
            }
        } elseif ($status === 'confirmed') {
            $emailFailureMessage = 'Status booking berhasil diubah, tetapi email customer belum tersedia.';
        }

        if ($emailFailureMessage) {
            return redirect()->back()->with('error', $emailFailureMessage);
        }

        $successMessage = 'Status booking berhasil diperbarui ke '.$status;

        if ($status === 'confirmed' && $booking->user?->email) {
            $successMessage .= '. Email konfirmasi telah dikirim ke '.$booking->user->email.'.';
        }

        if ($status === 'completed') {
            $successMessage .= '. Booking siap diproses pembayaran oleh kasir/admin (cash, transfer, atau qris).';
        }

        return redirect()->back()->with('success', $successMessage);
    }

    /**
     * Menghapus data booking.
     */
    public function destroy(string $id)
    {
        try {
            $booking = Booking::findOrFail($id);
            $booking->delete();

            return redirect()->back()->with('success', 'Data booking berhasil dihapus!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }

    // Fungsi create, store, edit, update bisa kamu isi nanti 
    // jika ingin menambahkan fitur tambah/edit booking secara manual oleh admin.

    public function show ($id) {
        $title = 'Booking';
        $booking = Booking::with(['user', 'vehicle.user', 'services.service', 'mechanic'])->findOrFail($id);
        return view('booking.show', compact('booking', 'title'));
    }
}
