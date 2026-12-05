<?php

use App\Models\Booking;
use App\Models\WorkshopSetting;
use App\Support\BackendAuth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

if (! function_exists('backend_guard')) {
    function backend_guard(): ?string
    {
        return app(BackendAuth::class)->resolveGuard(request());
    }
}

if (! function_exists('backend_user')) {
    function backend_user()
    {
        return app(BackendAuth::class)->user(request());
    }
}

if (! function_exists('backend_route')) {
    function backend_route(string $name, array $parameters = [], bool $absolute = true): string
    {
        if (! array_key_exists('ctx', $parameters) && str_starts_with($name, 'admin.')) {
            $guard = backend_guard();

            if ($guard) {
                $parameters['ctx'] = $guard;
            }
        }

        return route($name, $parameters, $absolute);
    }
}

if (! function_exists('booking_daily_limit')) {
    function booking_daily_limit(): int
    {
        $configuredLimit = (int) config('workshop.daily_booking_limit', 0);

        if ($configuredLimit > 0) {
            return $configuredLimit;
        }

        $openTime = Carbon::createFromFormat('H:i', (string) config('workshop.open_time', '08:00'));
        $closeTime = Carbon::createFromFormat('H:i', (string) config('workshop.close_time', '17:00'));

        return max(1, $openTime->diffInHours($closeTime));
    }
}

if (! function_exists('booking_duration_minutes')) {
    function booking_duration_minutes(): int
    {
        return max(30, (int) config('workshop.booking_duration_minutes', 120));
    }
}

if (! function_exists('booking_time_conflict')) {
    function booking_time_conflict(string|\DateTimeInterface $date, string $time, int $bufferMinutes = null): bool
    {
        $bufferMinutes = $bufferMinutes ?? booking_duration_minutes();
        $requestedDateTime = Carbon::parse($date.' '.$time);

        return Booking::whereDate('booking_date', Carbon::parse($date)->toDateString())
            ->whereNotIn('status', ['cancelled'])
            ->get()
            ->contains(function (Booking $booking) use ($requestedDateTime, $bufferMinutes) {
                $bookingDateTime = Carbon::parse($booking->booking_date.' '.$booking->booking_time);

                return abs($requestedDateTime->diffInMinutes($bookingDateTime, false)) < $bufferMinutes;
            });
    }
}

if (! function_exists('booking_date_status')) {
    function booking_date_status(string|\DateTimeInterface $date): array
    {
        $dateValue = Carbon::parse($date)->startOfDay();
        $bookedCount = Booking::whereDate('booking_date', $dateValue->toDateString())
            ->whereNotIn('status', ['cancelled'])
            ->count();
        $dailyLimit = booking_daily_limit();

        return [
            'date' => $dateValue->toDateString(),
            'is_past' => $dateValue->lt(Carbon::today()),
            'booked_count' => $bookedCount,
            'daily_limit' => $dailyLimit,
            'remaining_slots' => max(0, $dailyLimit - $bookedCount),
            'is_full' => $bookedCount >= $dailyLimit,
            'is_available' => $dateValue->gte(Carbon::today()) && $bookedCount < $dailyLimit,
        ];
    }
}

if (! function_exists('booking_availability_calendar')) {
    function booking_availability_calendar(int $days = 30): array
    {
        $days = max(1, $days);
        $startDate = Carbon::today();
        $endDate = Carbon::today()->copy()->addDays($days - 1);
        $dailyLimit = booking_daily_limit();

        $counts = Booking::selectRaw('DATE(booking_date) as booking_day, COUNT(*) as total')
            ->whereDate('booking_date', '>=', $startDate->toDateString())
            ->whereDate('booking_date', '<=', $endDate->toDateString())
            ->whereNotIn('status', ['cancelled'])
            ->groupBy(DB::raw('DATE(booking_date)'))
            ->pluck('total', 'booking_day');

        $calendar = [];

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dateKey = $date->toDateString();
            $dayBookings = Booking::select(['booking_time'])
                ->whereDate('booking_date', $dateKey)
                ->whereNotIn('status', ['cancelled'])
                ->orderBy('booking_time')
                ->get();
            $bookedCount = (int) ($counts[$dateKey] ?? 0);

            $calendar[] = [
                'date' => $dateKey,
                'label' => $date->translatedFormat('D, d M Y'),
                'weekday' => $date->translatedFormat('D'),
                'booked_count' => $bookedCount,
                'booked_times' => $dayBookings->pluck('booking_time')->values()->all(),
                'daily_limit' => $dailyLimit,
                'remaining_slots' => max(0, $dailyLimit - $bookedCount),
                'is_past' => false,
                'is_full' => $bookedCount >= $dailyLimit,
                'is_available' => $bookedCount < $dailyLimit,
            ];
        }

        return [
            'days' => $calendar,
            'daily_limit' => $dailyLimit,
            'open_time' => (string) config('workshop.open_time', '08:00'),
            'close_time' => (string) config('workshop.close_time', '17:00'),
        ];
    }
}

if (! function_exists('workshop_status')) {
    function workshop_status(): array
    {
        if (! Schema::hasTable('workshop_settings')) {
            $openTime = (string) config('workshop.open_time', '08:00');
            $closeTime = (string) config('workshop.close_time', '17:00');
            $currentTime = now()->format('H:i');

            $openTimeObj = Carbon::createFromFormat('H:i', $openTime);
            $closeTimeObj = Carbon::createFromFormat('H:i', $closeTime);
            $currentTimeObj = Carbon::createFromFormat('H:i', $currentTime);

            $isWithinOperatingHours = $currentTimeObj->gte($openTimeObj) && $currentTimeObj->lt($closeTimeObj);
            $automaticStatus = $isWithinOperatingHours;

            return [
                'is_open' => $automaticStatus,
                'label' => $automaticStatus ? 'Buka' : 'Tutup',
                'badge_class' => $automaticStatus ? 'success' : 'danger',
                'message' => $automaticStatus
                    ? 'Bengkel sedang buka untuk booking customer.'
                    : 'Bengkel sedang tutup (di luar jam operasional ' . $openTime . ' - ' . $closeTime . '). Customer tidak dapat membuat booking sementara waktu.',
                'open_time' => $openTime,
                'close_time' => $closeTime,
            ];
        }

        $setting = WorkshopSetting::query()->firstOrCreate(
            ['id' => 1],
            ['is_open' => true, 'open_time' => '08:00', 'close_time' => '17:00']
        );

        $openTime = $setting->open_time ?? '08:00';
        $closeTime = $setting->close_time ?? '17:00';
        $currentTime = now()->format('H:i');

        $openTimeObj = Carbon::createFromFormat('H:i', $openTime);
        $closeTimeObj = Carbon::createFromFormat('H:i', $closeTime);
        $currentTimeObj = Carbon::createFromFormat('H:i', $currentTime);

        $isWithinOperatingHours = $currentTimeObj->gte($openTimeObj) && $currentTimeObj->lt($closeTimeObj);
        $effectiveStatus = $isWithinOperatingHours && (bool) $setting->is_open;

        return [
            'is_open' => $effectiveStatus,
            'label' => $effectiveStatus ? 'Buka' : 'Tutup',
            'badge_class' => $effectiveStatus ? 'success' : 'danger',
            'message' => $effectiveStatus
                ? 'Bengkel sedang buka untuk booking customer.'
                : ($isWithinOperatingHours
                    ? 'Bengkel sedang tutup (ditutup manual oleh owner). Customer tidak dapat membuat booking sementara waktu.'
                    : 'Bengkel sedang tutup (di luar jam operasional ' . $openTime . ' - ' . $closeTime . '). Customer tidak dapat membuat booking sementara waktu.'),
            'open_time' => $openTime,
            'close_time' => $closeTime,
            'updated_at' => $setting->updated_at,
        ];
    }
}

if (! function_exists('workshop_is_open')) {
    function workshop_is_open(): bool
    {
        return (bool) workshop_status()['is_open'];
    }
}
