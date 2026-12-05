<?php

namespace App\Http\Controllers;

use App\Mail\TransactionPaidInvoiceMail;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\Payment;
use App\Models\Sparepart;
use App\Models\Transaction;
use App\Models\Service;
use App\Models\Vehicle;
use App\Models\TransactionSparepart;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction as MidtransTransaction;

class TransactionController extends Controller
{
    public function __construct()
    {
        view()->share('title', 'Transaction');
    }

    public function index()
    {
        $transactions = Transaction::with(['booking.vehicle.user', 'booking.mechanic', 'mekanik', 'kasir', 'payment'])->latest()->get();

        return view('transactions.index', compact('transactions'));
    }

    public function create(Request $request)
    {
        $spareparts = Sparepart::where('stock', '>', 0)->get();
        $vehicles = Vehicle::with('user')->orderBy('license_plate')->get();
        $services = Service::orderBy('service_name')->get();

        return view('transactions.create', [
            'spareparts' => $spareparts,
            'vehicles' => $vehicles,
            'services' => $services,
        ]);
    }

    public function createForBooking(Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'completed') {
            return redirect()
                ->to(backend_route('admin.booking.index'))
                ->with('error', 'Tagihan hanya dapat dibuat setelah servis selesai.');
        }

        $transaction = DB::transaction(function () use ($booking) {
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($lockedBooking->status !== 'completed') {
                return null;
            }

            $transaction = Transaction::where('booking_id', $lockedBooking->id)
                ->lockForUpdate()
                ->first();

            if ($transaction) {
                return $transaction;
            }

            $totalService = (float) BookingService::where('booking_id', $lockedBooking->id)->sum('price');

            if ($totalService <= 0) {
                return null;
            }

            return Transaction::create([
                'booking_id' => $lockedBooking->id,
                'mekanik_id' => $lockedBooking->mekanik_id,
                'kasir_id' => backend_user()?->id,
                'total_service' => $totalService,
                'total_sparepart' => 0,
                'grand_total' => $totalService,
            ]);
        });

        if (! $transaction) {
            return redirect()
                ->to(backend_route('admin.booking.index'))
                ->with('error', 'Tagihan tidak dapat dibuat karena booking belum memiliki layanan dengan total valid.');
        }

        return redirect()
            ->to(backend_route('admin.payment.create', [$transaction->id]))
            ->with('success', 'Tagihan booking berhasil dibuat. Periksa total dan metode pembayaran sebelum menyimpan.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'owner_name' => 'nullable|string|max:255',
            'license_plate' => 'nullable|string|max:50',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'year' => 'nullable|digits:4|integer|min:1900|max:' . now()->year,
            'color' => 'nullable|string|max:50',
            'complaint' => 'nullable|string',
            'service_ids' => 'nullable|array',
            'service_ids.*' => 'exists:services,id',
            'sparepart_id' => 'nullable|array',
            'sparepart_id.*' => 'nullable',
            'qty' => 'nullable|array',
            'price' => 'nullable|array',
            'new_sparepart_name' => 'nullable|array',
            'new_sparepart_brand' => 'nullable|array',
            'new_sparepart_stock' => 'nullable|array',
            'new_sparepart_price' => 'nullable|array',
            'total_service' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,transfer,qris',
            'payment_status' => 'required|in:unpaid,partial,paid',
        ]);

        if (! $request->filled('vehicle_id')) {
            $request->validate([
                'license_plate' => 'required|string|max:50|unique:vehicles,license_plate',
                'brand' => 'required|string|max:255',
                'model' => 'required|string|max:255',
            ]);
        }

        DB::beginTransaction();

        try {
            if ($request->filled('vehicle_id')) {
                $vehicle = Vehicle::findOrFail($request->vehicle_id);

                if ($request->filled('owner_name')) {
                    $vehicle->update(['owner_name' => $request->owner_name]);
                }
            } else {
                $vehicle = Vehicle::create([
                    'user_id' => null,
                    'owner_name' => $request->owner_name,
                    'brand' => $request->brand,
                    'model' => $request->model,
                    'year' => $request->year,
                    'license_plate' => strtoupper($request->license_plate),
                    'color' => $request->color,
                ]);
            }

            $booking = Booking::create([
                'user_id' => null,
                'vehicle_id' => $vehicle->id,
                'mekanik_id' => null,
                'booking_date' => today()->toDateString(),
                'booking_time' => now()->format('H:i'),
                'status' => 'pending',
                'complaint' => $request->complaint ?: 'Transaksi langsung / walk-in',
                'payment_preference' => $request->payment_method,
                'booking_source' => 'offline',
            ]);

            $selectedServices = collect();

            foreach ($request->input('service_ids', []) as $serviceId) {
                $service = Service::findOrFail($serviceId);
                $selectedServices->push($service);

                BookingService::create([
                    'booking_id' => $booking->id,
                    'service_id' => $service->id,
                    'price' => $service->price,
                ]);
            }

            $defaultService = (float) $selectedServices->sum('price');
            $totalService = $request->filled('total_service')
                ? (float) $request->total_service
                : $defaultService;
            $totalSparepart = 0;

            $transaction = Transaction::create([
                'booking_id' => $booking->id,
                'mekanik_id' => null,
                'kasir_id' => backend_user()?->id,
                'total_service' => $totalService,
                'total_sparepart' => 0,
                'grand_total' => 0,
            ]);

            if ($request->has('sparepart_id')) {
                foreach ($request->sparepart_id as $key => $sparepartId) {
                    $qty = (int) ($request->qty[$key] ?? 0);
                    $price = (float) ($request->price[$key] ?? 0);

                    if ($qty <= 0) {
                        continue;
                    }

                    $sparepart = null;

                    if ($sparepartId === 'new') {
                        $newName = trim((string) ($request->new_sparepart_name[$key] ?? ''));
                        $newBrand = trim((string) ($request->new_sparepart_brand[$key] ?? ''));
                        $newStock = (int) ($request->new_sparepart_stock[$key] ?? 0);
                        $newPrice = (float) ($request->new_sparepart_price[$key] ?? 0);

                        if ($newName === '' || $newBrand === '' || $newStock < 1 || $newPrice <= 0) {
                            throw new \RuntimeException('Data sparepart baru harus lengkap.');
                        }

                        $sparepart = Sparepart::firstOrCreate(
                            [
                                'name' => $newName,
                                'brand' => $newBrand,
                            ],
                            [
                                'stock' => $newStock,
                                'price' => $newPrice,
                            ]
                        );

                        if (! $sparepart->wasRecentlyCreated) {
                            $sparepart->stock = (int) $sparepart->stock + $newStock;
                            $sparepart->price = $newPrice;
                            $sparepart->save();
                        }

                        $price = $newPrice;
                        $sparepartId = $sparepart->id;
                    } elseif ($sparepartId) {
                        $sparepart = Sparepart::findOrFail($sparepartId);
                    } else {
                        continue;
                    }

                    if ($sparepart->stock < $qty) {
                        throw new \RuntimeException("Stok {$sparepart->name} tidak cukup.");
                    }

                    TransactionSparepart::create([
                        'transaction_id' => $transaction->id,
                        'sparepart_id' => $sparepartId,
                        'qty' => $qty,
                        'price' => $price,
                        'subtotal' => $qty * $price,
                    ]);

                    $sparepart->decrement('stock', $qty);
                    $totalSparepart += $qty * $price;
                }
            }

            $grandTotal = $totalService + $totalSparepart;

            $transaction->update([
                'total_sparepart' => $totalSparepart,
                'grand_total' => $grandTotal,
            ]);

            $isGatewayPayment = $request->payment_method !== 'cash';
            $paymentCode = 'PAY-' . strtoupper(bin2hex(random_bytes(4)));
            $paymentStatus = $isGatewayPayment ? 'unpaid' : $request->payment_status;

            $payment = Payment::create([
                'transaction_id' => $transaction->id,
                'payment_code' => $paymentCode,
                'amount_paid' => $paymentStatus === 'paid' ? $grandTotal : 0,
                'payment_method' => $request->payment_method,
                'payment_status' => $paymentStatus,
                'gateway_status' => $isGatewayPayment ? 'pending' : null,
                'paid_at' => $paymentStatus === 'paid' ? now() : null,
            ]);

            if ($paymentStatus === 'paid') {
                $booking->update(['status' => 'completed']);
            }

            DB::commit();

            if ($isGatewayPayment) {
                try {
                    $freshTransaction = $transaction->fresh(['booking.user', 'details.sparepart', 'payment']);
                    $gatewayPayload = $this->createMidtransPayload($freshTransaction);

                    $this->updatePaymentGatewayData($payment->fresh(), [
                        'snap_token' => $gatewayPayload['token'] ?? null,
                        'payment_url' => $gatewayPayload['redirect_url'] ?? null,
                        'gateway_status' => 'pending',
                        'gateway_response' => json_encode($gatewayPayload['raw'] ?? [], JSON_UNESCAPED_SLASHES),
                    ]);

                    return redirect()
                        ->to(backend_route('admin.transactions.show', [$transaction->id]))
                        ->with('success', 'Transaksi gateway berhasil dibuat. Silakan lanjutkan pembayaran dari invoice.');
                } catch (\Throwable $gatewayException) {
                    $this->updatePaymentGatewayData($payment->fresh(), [
                        'gateway_status' => 'failed',
                        'gateway_response' => $gatewayException->getMessage(),
                    ]);

                    return redirect()
                        ->to(backend_route('admin.transactions.show', [$transaction->id]))
                        ->with('error', 'Transaksi tersimpan, tetapi koneksi Midtrans gagal: ' . $gatewayException->getMessage());
                }
            }

            return redirect()
                ->to(backend_route('admin.transactions.show', [$transaction->id]))
                ->with('success', 'Transaksi berhasil disimpan.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $transaction = Transaction::with(['booking.vehicle.user', 'booking.services.service', 'mekanik', 'kasir', 'details.sparepart', 'payment'])->findOrFail($id);
        $midtransClientKey = config('services.midtrans.clientKey');

        return view('transactions.show', compact('transaction', 'midtransClientKey'));
    }

    public function pdf($id)
    {
        $transaction = Transaction::with(['booking.vehicle.user', 'booking.services.service', 'mekanik', 'kasir', 'details.sparepart', 'payment'])->findOrFail($id);

        $pdf = Pdf::loadView('transactions.pdf', compact('transaction'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('invoice-'.$transaction->id.'.pdf');
    }

    public function callback(Request $request): JsonResponse
    {
        $payload = $request->all();
        $orderId = $payload['order_id'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $fraudStatus = $payload['fraud_status'] ?? null;

        if (! $orderId) {
            return response()->json(['message' => 'order_id tidak ditemukan.'], 422);
        }

        $payment = Payment::where('payment_code', $orderId)->first();

        if (! $payment) {
            return response()->json(['message' => 'Payment tidak ditemukan.'], 404);
        }

        $signatureKey = $payload['signature_key'] ?? null;
        $serverKey = (string) config('services.midtrans.serverKey');
        $expectedSignature = hash('sha512', $orderId . ($payload['status_code'] ?? '') . ($payload['gross_amount'] ?? '') . $serverKey);

        if (! $serverKey) {
            return response()->json(['message' => 'Server Key Midtrans belum dikonfigurasi.'], 503);
        }

        if (! $signatureKey || ! hash_equals($expectedSignature, $signatureKey)) {
            return response()->json(['message' => 'Signature callback Midtrans tidak valid.'], 403);
        }

        [$paymentStatus, $gatewayStatus] = $this->resolveGatewayStatus($transactionStatus, $fraudStatus);

        $this->applyGatewayStatus($payment, $payload, $paymentStatus, $gatewayStatus);

        return response()->json([
            'message' => 'Callback berhasil diproses.',
            'payment_status' => $paymentStatus,
            'gateway_status' => $gatewayStatus,
        ]);
    }

    public function clientUpdateStatus(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'order_id' => 'required|string',
        ]);

        $payment = Payment::with('transaction.booking')
            ->where('payment_code', $payload['order_id'])
            ->first();

        if (! $payment) {
            return response()->json(['message' => 'Payment tidak ditemukan.'], 404);
        }

        $client = auth('client')->user();
        $staff = backend_user();
        $clientOwnsPayment = $client
            && (int) ($payment->transaction?->booking?->user_id ?? 0) === (int) $client->id;
        $staffCanSyncPayment = $staff && in_array($staff->role, ['admin', 'kasir', 'owner'], true);

        if (! $clientOwnsPayment && ! $staffCanSyncPayment) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke pembayaran ini.'], 403);
        }

        $statusPayload = $this->fetchMidtransStatusPayload($payment->payment_code, []);

        if (empty($statusPayload['transaction_status'])) {
            return response()->json(['message' => 'Status Midtrans belum dapat diverifikasi.'], 422);
        }

        [$paymentStatus, $gatewayStatus] = $this->resolveGatewayStatus(
            $statusPayload['transaction_status'],
            $statusPayload['fraud_status'] ?? null
        );
        $statusPayload['order_id'] = $payment->payment_code;
        $this->applyGatewayStatus($payment, $statusPayload, $paymentStatus, $gatewayStatus);

        return response()->json([
            'message' => 'Status pembayaran berhasil disinkronkan.',
            'payment_status' => $paymentStatus,
        ]);
    }

    public function syncClientPaymentStatus(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'order_id' => 'required|string',
        ]);

        $client = auth('client')->user();

        if (! $client) {
            return response()->json(['message' => 'Silakan login sebagai customer.'], 401);
        }

        $payment = Payment::with('transaction.booking.vehicle')
            ->where('payment_code', $payload['order_id'])
            ->first();

        if (! $payment || (int) ($payment->transaction?->booking?->user_id ?? 0) !== (int) $client->id) {
            return response()->json(['message' => 'Pembayaran tidak valid untuk akun ini.'], 404);
        }

        $statusPayload = $this->fetchMidtransStatusPayload($payment->payment_code, []);

        if (empty($statusPayload['transaction_status'])) {
            return response()->json(['message' => 'Status Midtrans belum dapat diverifikasi.'], 422);
        }

        [$paymentStatus, $gatewayStatus] = $this->resolveGatewayStatus(
            $statusPayload['transaction_status'],
            $statusPayload['fraud_status'] ?? null
        );

        $statusPayload['order_id'] = $payment->payment_code;
        $this->applyGatewayStatus($payment, $statusPayload, $paymentStatus, $gatewayStatus);

        return response()->json([
            'payment_status' => $paymentStatus,
            'gateway_status' => $gatewayStatus,
        ]);
    }

    public function paymentFinish(Request $request): RedirectResponse
    {
        $client = auth('client')->user();
        $orderId = (string) $request->query('order_id', '');

        if (! $client || $orderId === '') {
            return redirect()
                ->route('client.history')
                ->with('error', 'Data pembayaran tidak ditemukan saat kembali dari Midtrans.');
        }

        $payment = Payment::with('transaction.booking')
            ->where('payment_code', $orderId)
            ->first();

        if (! $payment || (int) ($payment->transaction?->booking?->user_id ?? 0) !== (int) $client->id) {
            return redirect()
                ->route('client.history')
                ->with('error', 'Pembayaran tidak valid untuk akun ini.');
        }

        $payload = $this->fetchMidtransStatusPayload($orderId, []);

        if (empty($payload['transaction_status'])) {
            return redirect()
                ->route('client.history')
                ->with('warning', 'Status pembayaran belum dapat diverifikasi. Silakan cek kembali riwayat booking Anda.');
        }

        [$paymentStatus, $gatewayStatus] = $this->resolveGatewayStatus($payload['transaction_status'], $payload['fraud_status'] ?? null);
        $payload['order_id'] = $orderId;
        $this->applyGatewayStatus($payment, $payload, $paymentStatus, $gatewayStatus);

        $flashType = $paymentStatus === 'paid' ? 'success' : 'warning';
        $flashMessage = $paymentStatus === 'paid'
            ? 'Pembayaran berhasil. Status invoice sudah diperbarui menjadi lunas.'
            : 'Pembayaran Anda masih diproses. Silakan cek status di riwayat booking.';

        return redirect()->route('client.history')->with($flashType, $flashMessage);
    }

    protected function createMidtransPayload(Transaction $transaction): array
    {
        Config::$serverKey = config('services.midtrans.serverKey');
        Config::$isProduction = config('services.midtrans.isProduction');
        Config::$isSanitized = true;
        Config::$is3ds = true;

        if (! Config::$serverKey) {
            throw new \RuntimeException('Server Key Midtrans belum dikonfigurasi.');
        }

        $itemDetails = [[
            'id' => 'SERVICE-' . $transaction->booking_id,
            'price' => (int) $transaction->total_service,
            'quantity' => 1,
            'name' => 'Jasa Servis #' . $transaction->booking_id,
        ]];

        foreach ($transaction->details as $detail) {
            $itemDetails[] = [
                'id' => 'SP-' . $detail->sparepart_id,
                'price' => (int) $detail->price,
                'quantity' => (int) $detail->qty,
                'name' => substr($detail->sparepart->name ?? 'Sparepart', 0, 50),
            ];
        }

        $response = Snap::createTransaction([
            'transaction_details' => [
                'order_id' => $transaction->payment->payment_code,
                'gross_amount' => (int) $transaction->grand_total,
            ],
            'customer_details' => [
                'first_name' => $transaction->booking->user->name ?? 'Customer',
                'email' => $transaction->booking->user->email ?? 'customer@mail.com',
                'phone' => $transaction->booking->user->phone ?? '',
            ],
            'item_details' => $itemDetails,
            'callbacks' => [
                'finish' => route('client.payment.finish'),
                'unfinish' => route('client.payment.finish'),
                'error' => route('client.payment.finish'),
            ],
        ]);

        return [
            'token' => $response->token ?? null,
            'redirect_url' => $response->redirect_url ?? null,
            'raw' => (array) $response,
        ];
    }

    protected function resolveGatewayStatus(?string $transactionStatus, ?string $fraudStatus): array
    {
        return match ($transactionStatus) {
            'capture' => [$fraudStatus === 'challenge' ? 'unpaid' : 'paid', $fraudStatus === 'challenge' ? 'challenge' : 'capture'],
            'settlement' => ['paid', 'settlement'],
            'pending' => ['unpaid', 'pending'],
            'deny' => ['unpaid', 'deny'],
            'cancel' => ['unpaid', 'cancel'],
            'expire' => ['unpaid', 'expire'],
            'failure' => ['unpaid', 'failure'],
            default => ['unpaid', (string) ($transactionStatus ?? 'unknown')],
        };
    }

    protected function normalizeGatewayMethod(?string $paymentType): string
    {
        return match ($paymentType) {
            'bank_transfer' => 'transfer',
            'credit_card', 'debit_card' => 'transfer',
            'qris', 'gopay', 'shopeepay', 'echannel', 'cstore', 'akulaku' => $paymentType,
            default => $paymentType ?: 'qris',
        };
    }

    protected function updatePaymentGatewayData(Payment $payment, array $data): void
    {
        $allowedColumns = collect(array_keys($data))
            ->filter(fn (string $column) => Schema::hasColumn('payments', $column))
            ->values()
            ->all();

        if ($allowedColumns !== []) {
            $payment->forceFill(collect($data)->only($allowedColumns)->all())->save();
        }
    }

    protected function applyGatewayStatus(Payment $payment, array $payload, string $paymentStatus, string $gatewayStatus): void
    {
        $previousStatus = $payment->payment_status;

        $data = [
            'payment_method' => $this->normalizeGatewayMethod($payload['payment_type'] ?? $payment->payment_method),
            'payment_status' => $paymentStatus,
            'gateway_status' => $gatewayStatus,
            'gateway_response' => json_encode($payload, JSON_UNESCAPED_SLASHES),
            'amount_paid' => $paymentStatus === 'paid'
                ? (float) ($payload['gross_amount'] ?? $payment->transaction?->grand_total ?? $payment->amount_paid)
                : ($paymentStatus === 'partial' ? $payment->amount_paid : 0),
            'paid_at' => $paymentStatus === 'paid' ? ($payment->paid_at ?? Carbon::now()) : null,
        ];

        $this->updatePaymentGatewayData($payment, $data);

        if ($paymentStatus === 'paid') {
            $payment->loadMissing('transaction.booking');
            $payment->transaction?->booking?->update(['status' => 'completed']);
        }

        if ($previousStatus !== 'paid' && $paymentStatus === 'paid') {
            $this->sendPaidInvoiceEmail($payment->fresh('transaction.booking.user', 'transaction.booking.vehicle', 'transaction.booking.services.service', 'transaction.mekanik', 'transaction.kasir', 'transaction.details.sparepart', 'transaction.payment'));
        }
    }

    protected function fetchMidtransStatusPayload(string $orderId, array $fallbackPayload): array
    {
        try {
            Config::$serverKey = config('services.midtrans.serverKey');
            Config::$isProduction = config('services.midtrans.isProduction');
            Config::$isSanitized = true;
            Config::$is3ds = true;

            if (! Config::$serverKey) {
                return $fallbackPayload;
            }

            $status = MidtransTransaction::status($orderId);

            return [
                'order_id' => $orderId,
                'transaction_status' => (string) ($status->transaction_status ?? ''),
                'fraud_status' => (string) ($status->fraud_status ?? ''),
                'payment_type' => (string) ($status->payment_type ?? ''),
                'gross_amount' => (string) ($status->gross_amount ?? ''),
                'raw' => (array) $status,
            ];
        } catch (\Throwable $e) {
            Log::warning('Gagal mengambil status Midtrans saat return client.', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return $fallbackPayload;
        }
    }

    protected function sendPaidInvoiceEmail(?Payment $payment): void
    {
        $transaction = $payment?->transaction;
        $email = $transaction?->booking?->user?->email;

        if (! $transaction || ! $email) {
            return;
        }

        try {
            Mail::to($email)->send(new TransactionPaidInvoiceMail($transaction));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email invoice pembayaran.', [
                'transaction_id' => $transaction->id,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
