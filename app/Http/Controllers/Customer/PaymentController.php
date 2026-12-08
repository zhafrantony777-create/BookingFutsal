<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Payment;
use App\Services\BookingExpirationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(
        private readonly BookingExpirationService $expirationService
    ) {
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        abort_if($booking->user_id !== $request->user()->id, 403);

        // Pastikan status kedaluwarsa tersimpan lebih dulu sebelum transaksi pengajuan pembayaran.
        $this->expirationService->expireSingleBooking($booking);
        $booking->refresh();

        if ($booking->status === Booking::STATUS_EXPIRED) {
            return redirect()
                ->route('customer.bookings.show', $booking)
                ->withErrors([
                    'payment' => 'Batas waktu pembayaran telah habis. Pesanan ini sudah kedaluwarsa dan tidak dapat dibayar.',
                ]);
        }

        $validated = $request->validate(
            [
                'payment_type' => ['required', 'string', 'in:dp,full,remaining'],
                'payment_method' => ['required', 'string', 'in:bank_transfer,cash'],
                'bank_account_id' => Rule::when(
                    $request->input('payment_method') === Payment::METHOD_BANK_TRANSFER,
                    ['required', 'integer'],
                    ['nullable']
                ),
                'proof' => Rule::when(
                    $request->input('payment_method') === Payment::METHOD_BANK_TRANSFER,
                    [
                        'required',
                        'file',
                        'mimes:jpg,jpeg,png,webp',
                        'mimetypes:image/jpeg,image/png,image/webp',
                        'max:5120',
                    ],
                    ['nullable']
                ),
                'notes' => ['nullable', 'string', 'max:500'],
            ],
            [
                'payment_type.required' => 'Silakan pilih jenis pembayaran.',
                'payment_type.in' => 'Jenis pembayaran yang dipilih tidak valid.',
                'payment_method.required' => 'Silakan pilih metode pembayaran.',
                'payment_method.in' => 'Metode pembayaran yang dipilih tidak valid.',
                'bank_account_id.required' => 'Silakan pilih rekening bank tujuan transfer.',
                'bank_account_id.integer' => 'Rekening bank tujuan tidak valid.',
                'proof.required' => 'Silakan unggah gambar bukti transfer.',
                'proof.file' => 'Bukti transfer harus berupa file yang valid.',
                'proof.mimes' => 'Format bukti transfer harus JPG, JPEG, PNG, atau WebP.',
                'proof.mimetypes' => 'Format file bukti transfer harus berupa gambar JPG, JPEG, PNG, atau WebP.',
                'proof.max' => 'Ukuran gambar bukti transfer maksimal 5 MB.',
                'notes.max' => 'Catatan pembayaran maksimal 500 karakter.',
            ]
        );

        $paymentMethod = $validated['payment_method'];
        $paymentType = $validated['payment_type'];
        $now = Carbon::now(Booking::TIMEZONE);

        $proofFile = $request->file('proof');
        $proofHash = null;

        if ($paymentMethod === Payment::METHOD_BANK_TRANSFER) {
            if (! $proofFile || ! $proofFile->isValid()) {
                throw ValidationException::withMessages([
                    'proof' => 'File bukti transfer gagal diunggah. Silakan coba lagi.',
                ]);
            }

            $realPath = $proofFile->getRealPath();
            $imageInfo = $realPath ? @getimagesize($realPath) : false;

            if (
                $imageInfo === false
                || ! in_array($imageInfo['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)
            ) {
                throw ValidationException::withMessages([
                    'proof' => 'File bukti transfer harus berupa gambar JPG, JPEG, PNG, atau WebP yang valid.',
                ]);
            }

            $computedHash = hash_file('sha256', $realPath);
            if ($computedHash === false) {
                throw ValidationException::withMessages([
                    'proof' => 'Gagal memverifikasi integritas file bukti transfer.',
                ]);
            }

            $proofHash = $computedHash;
        }

        $storedProofPath = null;

        try {
            $payment = DB::transaction(function () use (
                $request,
                $booking,
                $validated,
                $paymentType,
                $paymentMethod,
                $proofFile,
                $proofHash,
                $now,
                &$storedProofPath
            ): Payment {
                $lockedBooking = Booking::query()
                    ->whereKey($booking->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_if($lockedBooking->user_id !== $request->user()->id, 403);

                if (
                    $lockedBooking->status === Booking::STATUS_PENDING_PAYMENT
                    && $lockedBooking->payment_expires_at !== null
                    && $lockedBooking->payment_expires_at->lessThanOrEqualTo($now)
                ) {
                    throw ValidationException::withMessages([
                        'payment' => 'Batas waktu pembayaran telah habis. Pesanan ini tidak dapat dibayar.',
                    ]);
                }

                if (! in_array($lockedBooking->status, [Booking::STATUS_PENDING_PAYMENT, Booking::STATUS_DP_PAID], true)) {
                    throw ValidationException::withMessages([
                        'payment' => 'Status pesanan saat ini tidak mengizinkan pengajuan pembayaran baru.',
                    ]);
                }

                $hasActivePayment = Payment::query()
                    ->where('booking_id', $lockedBooking->id)
                    ->whereIn('status', Payment::ACTIVE_STATUSES)
                    ->lockForUpdate()
                    ->exists();

                if ($hasActivePayment) {
                    throw ValidationException::withMessages([
                        'payment' => 'Masih terdapat pengajuan pembayaran yang sedang menunggu proses untuk pesanan ini.',
                    ]);
                }

                $amount = $this->resolvePaymentAmount($lockedBooking, $paymentType);

                $bankAccount = null;
                $paymentStatus = Payment::STATUS_AWAITING_CASH;
                $paidAt = null;

                if ($paymentMethod === Payment::METHOD_BANK_TRANSFER) {
                    $bankAccount = BankAccount::query()
                        ->whereKey($validated['bank_account_id'])
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (! $bankAccount) {
                        throw ValidationException::withMessages([
                            'bank_account_id' => 'Rekening tujuan transfer tidak tersedia atau sedang tidak aktif.',
                        ]);
                    }

                    $duplicateProofExists = Payment::query()
                        ->where('proof_hash', $proofHash)
                        ->whereIn('status', [
                            Payment::STATUS_PENDING_VERIFICATION,
                            Payment::STATUS_VERIFIED,
                        ])
                        ->lockForUpdate()
                        ->exists();

                    if ($duplicateProofExists) {
                        throw ValidationException::withMessages([
                            'proof' => 'Bukti transfer ini sudah pernah digunakan pada pengajuan pembayaran lain.',
                        ]);
                    }

                    $storedProofPath = $proofFile->store('payment-proofs/'.$lockedBooking->id, 'local');

                    if (! is_string($storedProofPath) || $storedProofPath === '') {
                        throw ValidationException::withMessages([
                            'proof' => 'Gagal menyimpan file bukti transfer secara aman.',
                        ]);
                    }

                    $paymentStatus = Payment::STATUS_PENDING_VERIFICATION;
                    $paidAt = $now;
                }

                $payment = Payment::query()->create([
                    'payment_code' => $this->generateUniquePaymentCode($now),
                    'booking_id' => $lockedBooking->id,
                    'user_id' => $request->user()->id,
                    'bank_account_id' => $bankAccount?->id,
                    'payment_type' => $paymentType,
                    'payment_method' => $paymentMethod,
                    'amount' => $amount,
                    'bank_name' => $bankAccount?->bank_name,
                    'account_holder' => $bankAccount?->account_holder,
                    'account_number' => $bankAccount?->account_number,
                    'proof_path' => $storedProofPath,
                    'proof_hash' => $proofHash,
                    'status' => $paymentStatus,
                    'paid_at' => $paidAt,
                    'notes' => isset($validated['notes']) && trim($validated['notes']) !== ''
                        ? trim($validated['notes'])
                        : null,
                ]);

                $previousStatus = $lockedBooking->status;
                $lockedBooking->status = Booking::STATUS_PENDING_CONFIRMATION;

                // Aturan expiry khusus: begitu Bayar di Tempat dipilih sebelum batas waktu,
                // payment_expires_at tidak lagi digunakan untuk membatalkan booking ini.
                if ($paymentMethod === Payment::METHOD_CASH) {
                    $lockedBooking->payment_expires_at = null;
                }

                $lockedBooking->save();

                if (Schema::hasTable('booking_status_histories')) {
                    BookingStatusHistory::query()->create([
                        'booking_id' => $lockedBooking->id,
                        'old_status' => $previousStatus,
                        'new_status' => Booking::STATUS_PENDING_CONFIRMATION,
                        'changed_by' => $request->user()->id,
                        'reason' => null,
                        'notes' => $paymentMethod === Payment::METHOD_CASH
                            ? 'Pelanggan memilih pembayaran di tempat ('.$payment->payment_code.').'
                            : 'Pelanggan mengunggah bukti transfer ('.$payment->payment_code.').',
                    ]);
                }

                return $payment;
            });
        } catch (Throwable $exception) {
            if (is_string($storedProofPath) && $storedProofPath !== '') {
                Storage::disk('local')->delete($storedProofPath);
            }

            throw $exception;
        }

        $successMessage = $payment->payment_method === Payment::METHOD_BANK_TRANSFER
            ? 'Bukti transfer berhasil dikirim dan sedang menunggu verifikasi Admin atau Kasir.'
            : 'Pilihan Bayar di Tempat berhasil disimpan. Silakan lakukan pembayaran melalui Kasir saat datang.';

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('success', $successMessage);
    }

    public function showProof(Request $request, Payment $payment): StreamedResponse
    {
        abort_if($payment->user_id !== $request->user()->id, 403);

        if (! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($payment->proof_path, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function resolvePaymentAmount(Booking $booking, string $paymentType): int
    {
        $totalPrice = (int) $booking->total_price;
        $paidAmount = (int) $booking->paid_amount;
        $remainingAmount = (int) $booking->remaining_amount;

        if ($booking->status === Booking::STATUS_PENDING_PAYMENT) {
            if ($paidAmount > 0) {
                throw ValidationException::withMessages([
                    'payment_type' => 'Status pembayaran pesanan tidak konsisten. Silakan hubungi pengelola.',
                ]);
            }

            if (! in_array($paymentType, [Payment::TYPE_DP, Payment::TYPE_FULL], true)) {
                throw ValidationException::withMessages([
                    'payment_type' => 'Silakan pilih pembayaran DP atau pembayaran penuh.',
                ]);
            }

            if ($paymentType === Payment::TYPE_DP) {
                $dpAmount = (int) $booking->dp_amount;
                if ($dpAmount <= 0) {
                    $dpPercentage = max(1, min(100, (int) $booking->dp_percentage));
                    $dpAmount = (int) round(($totalPrice * $dpPercentage) / 100);
                }

                $amount = $dpAmount;
            } else {
                $amount = $totalPrice;
            }
        } elseif ($booking->status === Booking::STATUS_DP_PAID) {
            if ($paymentType !== Payment::TYPE_REMAINING) {
                throw ValidationException::withMessages([
                    'payment_type' => 'DP sudah terverifikasi. Pengajuan berikutnya hanya untuk pelunasan sisa pembayaran.',
                ]);
            }

            $amount = $remainingAmount;
        } else {
            throw ValidationException::withMessages([
                'payment' => 'Status pesanan saat ini tidak memerlukan pembayaran.',
            ]);
        }

        if ($amount <= 0 || $amount > $remainingAmount) {
            throw ValidationException::withMessages([
                'payment_type' => 'Nominal pembayaran tidak valid atau melebihi sisa tagihan.',
            ]);
        }

        return $amount;
    }

    private function generateUniquePaymentCode(Carbon $now): string
    {
        do {
            $code = 'PAY-'.$now->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Payment::query()->where('payment_code', $code)->exists());

        return $code;
    }
}
