<?php

namespace App\Console\Commands;

use App\Mail\BookingReminderMail;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendBookingReminders extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'app:send-booking-reminders {--hours=24 : Send reminders this many hours before booking}';

    /**
     * The console command description.
     */
    protected $description = 'Send booking reminder emails to customers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $hours = (int) $this->option('hours');
        $this->info("Sending booking reminders for bookings in the next {$hours} hour(s)...");

        $upcomingBookings = Booking::with(['user', 'vehicle', 'services.service'])
            ->where('status', 'confirmed')
            ->whereBetween('booking_date', [
                Carbon::now()->toDateString(),
                Carbon::now()->addHours($hours)->toDateString(),
            ])
            ->get()
            ->filter(function ($booking) use ($hours) {
                $bookingDateTime = Carbon::parse($booking->booking_date . ' ' . $booking->booking_time);
                $now = Carbon::now();
                $diff = $now->diffInHours($bookingDateTime, false);
                
                // Send reminders for bookings between now and +$hours
                return $diff > 0 && $diff <= $hours;
            });

        if ($upcomingBookings->isEmpty()) {
            $this->info('No upcoming bookings found.');
            return Command::SUCCESS;
        }

        $sent = 0;
        $failed = 0;

        foreach ($upcomingBookings as $booking) {
            try {
                $email = $booking->user?->email;
                if (!$email) {
                    $this->warn("Skipped booking #{$booking->id} - no customer email");
                    $failed++;
                    continue;
                }

                $bookingDateTime = Carbon::parse($booking->booking_date . ' ' . $booking->booking_time);
                $hoursUntil = Carbon::now()->diffInHours($bookingDateTime, false);

                Mail::to($email)->send(new BookingReminderMail($booking, (int) $hoursUntil));
                
                $this->info("✓ Reminder sent to {$email} for booking #{$booking->id}");
                $sent++;
            } catch (\Throwable $exception) {
                $this->error("✗ Failed to send reminder for booking #{$booking->id}: " . $exception->getMessage());
                Log::error('Failed to send booking reminder', [
                    'booking_id' => $booking->id,
                    'email' => $booking->user?->email,
                    'message' => $exception->getMessage(),
                ]);
                $failed++;
            }
        }

        $this->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
        $this->info("Sent: {$sent} | Failed: {$failed}");
        
        return Command::SUCCESS;
    }
}
