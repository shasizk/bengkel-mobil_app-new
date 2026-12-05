<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceMail;
use App\Models\Payment;
use App\Models\Sparepart;
use App\Models\Transaction;
use App\Models\TransactionSparepart;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\CoreApi;
use Midtrans\Snap;
use Midtrans\Transaction as MidtransTransaction;

class PaymentController extends Controller
{
    public function __construct()
    {
        view()->share('title', 'Payment');
    }

    /**
     * Show payment list for kasir
     */
    public function index()
    {
        $payments = Payment::with(['transaction.booking.user', 'transaction.booking.vehicle', 'transaction.mekanik'])
            ->orderBy('id', 'desc')
            ->get();

        return view('payment.index', compact('payments'));
    }

    /**
     * Show payment form for transaction
     */
    public function create($id)
    {
        $transaction = Transaction::with(['booking.user', 'booking.vehicle', 'booking.services.service', 'payment', 'details.sparepart'])
            ->findOrFail($id);

        $spareparts = Sparepart::orderBy('name')->get();
        $midtransClientKey = config('services.midtrans.clientKey');

        return view('payment.create', compact('transaction', 'spareparts', 'midtransClientKey'));
    }

    /**
     * Store payment and sparepart details
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'transaction_id' => 'required|exists:transactions,id',
            'payment_method' => 'required|in:cash,transfer,qris',
            'amount_paid' => 'nullable|numeric|min:0',
            'spareparts' => 'nullable|array',
            'spareparts.*.sparepart_id' => 'nullable|exists:spareparts,id',
            'spareparts.*.quantity' => 'nullable|numeric|min:1',
            'spareparts.*.price' => 'nullable|numeric|min:0',
        ]);

        try {
            [$transaction, $payment, $grandTotal] = DB::transaction(function () use ($validated) {
                $transaction = Transaction::with(['details.sparepart'])->findOrFail($validated['transaction_id']);

                foreach ($transaction->details as $detail) {
                    if ($detail->sparepart) {
                        $detail->sparepart->increment('stock', (int) $detail->qty);
                    }
                }

                TransactionSparepart::where('transaction_id', $transaction->id)->delete();

                $sparepartTotal = 0;
                foreach ($validated['spareparts'] ?? [] as $sparepartInput) {
                    if (empty($sparepartInput['sparepart_id'])) {
                        continue;
                    }

                    $qty = (int) ($sparepartInput['quantity'] ?? 0);
                    $price = (float) ($sparepartInput['price'] ?? 0);

                    if ($qty <= 0) {
                        continue;
                    }

                    $sparepart = Sparepart::findOrFail($sparepartInput['sparepart_id']);

                    if ($sparepart->stock < $qty) {
                        throw ValidationException::withMessages([
                            'spareparts' => "Stok {$sparepart->name} tidak cukup.",
                        ]);
                    }

                    $subtotal = $qty * $price;

                    TransactionSparepart::create([
                        'transaction_id' => $transaction->id,
                        'sparepart_id' => $sparepart->id,
                        'qty' => $qty,
                        'price' => $price,
                        'subtotal' => $subtotal,
                    ]);

                    $sparepart->decrement('stock', $qty);
                    $sparepartTotal += $subtotal;
                }

                $grandTotal = (float) $transaction->total_service + $sparepartTotal;

                if ($validated['payment_method'] === 'cash' && (float) ($validated['amount_paid'] ?? 0) < $grandTotal) {
                    throw ValidationException::withMessages([
                        'amount_paid' => 'Jumlah uang diterima harus minimal sama dengan grand total.',
                    ]);
                }

                $transaction->update([
                    'total_sparepart' => $sparepartTotal,
                    'grand_total' => $grandTotal,
                    'kasir_id' => backend_user()?->id ?? $transaction->kasir_id,
                ]);

                $payment = Payment::firstOrNew(['transaction_id' => $transaction->id]);
                $payment->payment_code = $validated['payment_method'] === 'cash' && $payment->payment_code
                    ? $payment->payment_code
                    : 'PAY-' . strtoupper(bin2hex(random_bytes(4)));
                $payment->payment_method = $validated['payment_method'];
                $payment->amount_paid = $validated['payment_method'] === 'cash'
                    ? (float) ($validated['amount_paid'] ?? 0)
                    : 0;
                $payment->payment_status = $validated['payment_method'] === 'cash' ? 'paid' : 'unpaid';
                $payment->paid_at = $validated['payment_method'] === 'cash' ? now() : null;
                $payment->save();

                if ($payment->payment_status === 'paid') {
                    $transaction->booking?->update(['status' => 'completed']);
                }

                $resetGatewayData = collect([
                    'snap_token' => null,
                    'payment_url' => null,
                    'qr_string' => null,
                    'gateway_status' => $validated['payment_method'] === 'cash' ? null : 'pending',
                    'gateway_response' => null,
                ])->filter(fn ($value, string $column) => Schema::hasColumn('payments', $column))->all();

                if ($resetGatewayData !== []) {
                    $payment->forceFill($resetGatewayData)->save();
                }

                return [$transaction->fresh(['booking.user', 'booking.vehicle', 'booking.services.service', 'details.sparepart', 'payment']), $payment, $grandTotal];
            });

            $this->sendInvoiceEmail($transaction);

            if ($validated['payment_method'] !== 'cash') {
                try {
                    if ($grandTotal <= 0) {
                        throw new \RuntimeException('Grand total harus lebih dari Rp 0 untuk membuat QRIS/transfer.');
                    }

                    $gatewayPayload = $validated['payment_method'] === 'qris'
                        ? $this->createQrisPayload($transaction)
                        : $this->createMidtransPayload($transaction);
                    $this->updatePaymentGatewayData($payment->fresh(), [
                        'snap_token' => $gatewayPayload['token'] ?? null,
                        'payment_url' => $gatewayPayload['redirect_url'] ?? null,
                        'qr_string' => $gatewayPayload['qr_url'] ?? null,
                        'gateway_status' => 'pending',
                        'gateway_response' => json_encode($gatewayPayload['raw'] ?? [], JSON_UNESCAPED_SLASHES),
                    ]);

                    return redirect()
                        ->to(backend_route('admin.payment.create', [$transaction->id]))
                        ->with('success', 'Payment ' . strtoupper($validated['payment_method']) . ' berhasil disimpan. QR pembayaran sudah siap ditampilkan.')
                        ->with('open_gateway', true);
                } catch (\Throwable $gatewayException) {
                    $this->updatePaymentGatewayData($payment->fresh(), [
                        'gateway_status' => 'failed',
                        'gateway_response' => $gatewayException->getMessage(),
                    ]);

                    return redirect()
                        ->to(backend_route('admin.payment.create', [$transaction->id]))
                        ->with('error', 'Payment tersimpan, tetapi QRIS/transfer gagal dibuat: ' . $gatewayException->getMessage());
                }
            }

            $successMessage = 'Pembayaran tunai berhasil disimpan. Kembalian: Rp ' . number_format(((float) $payment->amount_paid) - $grandTotal, 0, ',', '.');

            return redirect()
                ->to(backend_route('admin.transactions.show', [$transaction->id]))
                ->with('success', $successMessage);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat memproses pembayaran: ' . $exception->getMessage());
        }
    }

    public function sync(Payment $payment): JsonResponse
    {
        $payment->loadMissing('transaction');

        if (! $payment->transaction) {
            return response()->json(['message' => 'Payment tidak memiliki transaksi.'], 404);
        }

        try {
            Config::$serverKey = config('services.midtrans.serverKey');
            Config::$isProduction = (bool) config('services.midtrans.isProduction');
            Config::$isSanitized = true;
            Config::$is3ds = true;

            if (! Config::$serverKey) {
                throw new \RuntimeException('Server Key Midtrans belum dikonfigurasi.');
            }

            $status = MidtransTransaction::status($payment->payment_code);
            $payload = (array) $status;
            [$paymentStatus, $gatewayStatus] = $this->resolveGatewayStatus(
                (string) ($payload['transaction_status'] ?? ''),
                (string) ($payload['fraud_status'] ?? '')
            );

            $this->applyGatewayStatus($payment, $payload, $paymentStatus, $gatewayStatus);
            $fresh = $payment->fresh();

            return response()->json([
                'message' => 'Status pembayaran disinkronkan.',
                'payment_status' => $fresh->payment_status,
                'gateway_status' => $fresh->gateway_status,
                'amount_paid' => $fresh->amount_paid,
                'paid_at' => $fresh->paid_at ? (string) $fresh->paid_at : null,
            ]);
        } catch (\Throwable $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'payment_status' => $payment->payment_status,
                'gateway_status' => $payment->gateway_status,
            ], 422);
        }
    }

    public function markPaid(Payment $payment): RedirectResponse
    {
        $payment->loadMissing('transaction.booking');

        $payment->update([
            'payment_status' => 'paid',
            'gateway_status' => 'paid',
            'amount_paid' => (float) ($payment->transaction?->grand_total ?? $payment->amount_paid),
            'paid_at' => now(),
        ]);

        $payment->transaction?->booking?->update([
            'status' => 'completed',
        ]);

        return redirect()
            ->back()
            ->with('success', 'Pembayaran berhasil dikonfirmasi lunas.');
    }

    /**
     * Send invoice email for online bookings
     */
    private function sendInvoiceEmail(Transaction $transaction)
    {
        try {
            $booking = $transaction->booking;
            
            // Only send for online bookings
            if (($booking->booking_source ?? 'online') !== 'online') {
                return;
            }

            $email = $booking->user?->email;
            if (!$email) {
                Log::warning('Invoice email skipped - no customer email for transaction ' . $transaction->id);
                return;
            }

            Mail::to($email)->send(new InvoiceMail($transaction));
            
            Log::info('Invoice email sent for transaction ' . $transaction->id . ' to ' . $email);
        } catch (\Throwable $exception) {
            Log::warning('Failed to send invoice email for transaction ' . $transaction->id, [
                'message' => $exception->getMessage(),
            ]);
        }
    }

    protected function createMidtransPayload(Transaction $transaction): array
    {
        Config::$serverKey = config('services.midtrans.serverKey');
        Config::$isProduction = (bool) config('services.midtrans.isProduction');
        Config::$isSanitized = true;
        Config::$is3ds = true;

        if (! Config::$serverKey) {
            throw new \RuntimeException('Server Key Midtrans belum dikonfigurasi.');
        }

        $transaction->loadMissing(['booking.user', 'details.sparepart', 'payment']);

        $itemDetails = [];

        if ((int) $transaction->total_service > 0) {
            $itemDetails[] = [
                'id' => 'SERVICE-' . $transaction->booking_id,
                'price' => (int) $transaction->total_service,
                'quantity' => 1,
                'name' => 'Jasa Servis #' . $transaction->booking_id,
            ];
        }

        foreach ($transaction->details as $detail) {
            $itemDetails[] = [
                'id' => 'SP-' . $detail->sparepart_id,
                'price' => (int) $detail->price,
                'quantity' => (int) $detail->qty,
                'name' => substr($detail->sparepart->name ?? 'Sparepart', 0, 50),
            ];
        }

        $enabledPayments = match ($transaction->payment->payment_method ?? 'transfer') {
            'transfer' => ['bank_transfer'],
            default => null,
        };

        $payload = [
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
        ];

        if ($enabledPayments) {
            $payload['enabled_payments'] = $enabledPayments;
        }

        $response = Snap::createTransaction($payload);

        return [
            'token' => $response->token ?? null,
            'redirect_url' => $response->redirect_url ?? null,
            'raw' => (array) $response,
        ];
    }

    protected function createQrisPayload(Transaction $transaction): array
    {
        Config::$serverKey = config('services.midtrans.serverKey');
        Config::$isProduction = (bool) config('services.midtrans.isProduction');
        Config::$isSanitized = true;
        Config::$is3ds = true;

        if (! Config::$serverKey) {
            throw new \RuntimeException('Server Key Midtrans belum dikonfigurasi.');
        }

        $transaction->loadMissing(['booking.user', 'details.sparepart', 'payment']);

        $response = CoreApi::charge([
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $transaction->payment->payment_code,
                'gross_amount' => (int) $transaction->grand_total,
            ],
            'customer_details' => [
                'first_name' => $transaction->booking->user->name ?? 'Customer',
                'email' => $transaction->booking->user->email ?? 'customer@mail.com',
                'phone' => $transaction->booking->user->phone ?? '',
            ],
            'qris' => [
                'acquirer' => 'gopay',
            ],
        ]);

        $raw = (array) $response;
        $qrAction = collect($raw['actions'] ?? [])->firstWhere('name', 'generate-qr-code');
        $qrUrl = is_array($qrAction)
            ? ($qrAction['url'] ?? null)
            : ($qrAction->url ?? null);

        if (! $qrUrl) {
            throw new \RuntimeException('Midtrans tidak mengembalikan URL QRIS.');
        }

        return [
            'token' => null,
            'redirect_url' => null,
            'qr_url' => $qrUrl,
            'raw' => $raw,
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

    protected function normalizeGatewayMethod(?string $paymentType, ?string $fallback = null): string
    {
        return match ($paymentType) {
            'bank_transfer' => 'transfer',
            'qris', 'gopay', 'shopeepay' => 'qris',
            default => $fallback ?: ($paymentType ?: 'qris'),
        };
    }

    protected function applyGatewayStatus(Payment $payment, array $payload, string $paymentStatus, string $gatewayStatus): void
    {
        $data = [
            'payment_method' => $this->normalizeGatewayMethod($payload['payment_type'] ?? null, $payment->payment_method),
            'payment_status' => $paymentStatus,
            'gateway_status' => $gatewayStatus,
            'gateway_response' => json_encode($payload, JSON_UNESCAPED_SLASHES),
            'amount_paid' => $paymentStatus === 'paid'
                ? (float) ($payload['gross_amount'] ?? $payment->transaction?->grand_total ?? $payment->amount_paid)
                : 0,
            'paid_at' => $paymentStatus === 'paid' ? Carbon::now() : null,
        ];

        $this->updatePaymentGatewayData($payment, $data);

        if ($paymentStatus === 'paid') {
            $payment->loadMissing('transaction.booking');
            $payment->transaction?->booking?->update(['status' => 'completed']);
        }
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
}
