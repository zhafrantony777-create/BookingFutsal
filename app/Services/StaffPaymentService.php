<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffPaymentService
{
    /**
     * @var list<string>
     */
    private const BLOCKED_BOOKING_STATUSES = [
        Booking::STATUS_CANCELLED,
        Booking::STATUS_EXPIRED,
        Booking::STATUS_REJECTED,
        Booking::STATUS_COMPLETED,
        Booking::STATUS_CANCELLATION_REQUESTED,
    ];

    /**
     * Mengevaluasi opsi pencatatan pembayaran tunai langsung oleh kasir/admin untuk suatu booking.
     *
     * @return array{
     *     eligible: bool,
     *     block_reason: ?string,
     *     awaiting_cash_payment: ?Payment,
     *     options: array<string, array{label: string, amount: int}>,
     * }
     */
    public function getCashRecordingEligibility(Booking $booking): array
    {
        $payments = $booking->relationLoaded('payments')
            ? $booking->payments
            : $booking->payments()->orderBy('id')->get();

        $pendingTransfer = $payments->firstWhere('status', Payment::STATUS_PENDING_VERIFICATION);
        $awaitingCash = $payments->firstWhere('status', Payment::STATUS_AWAITING_CASH);

        if (in_array($booking->status, self::BLOCKED_BOOKING_STATUSES, true)) {
            return [
                'eligible' => false,
                'block_reason' => 'Booking berstatus '.Booking::labelForStatus((string) $booking->status).' sehingga tidak dapat menerima pembayaran baru.',
                'awaiting_cash_payment' => $awaitingCash,
                'options' => [],
            ];
        }

        if ($pendingTransfer !== null) {
            return [
                'eligible' => false,
                'block_reason' => 'Masih terdapat pengajuan transfer ('.$pendingTransfer->payment_code.') yang menunggu verifikasi. Proses verifikasi atau penolakan transfer terlebih dahulu.',
                'awaiting_cash_payment' => $awaitingCash,
                'options' => [],
            ];
        }

        if ($awaitingCash !== null) {
            return [
                'eligible' => false,
                'block_reason' => 'Pelanggan sudah memilih Bayar di Tempat ('.$awaitingCash->payment_code.'). Gunakan tombol Konfirmasi Pembayaran Tunai pada pengajuan tersebut.',
                'awaiting_cash_payment' => $awaitingCash,
                'options' => [],
            ];
        }

        $verifiedPayments = $payments->where('status', Payment::STATUS_VERIFIED);
        $verifiedPaidAmount = (int) $verifiedPayments->sum('amount');
        $hasVerifiedDp = $verifiedPayments->contains('payment_type', Payment::TYPE_DP);
        $totalPrice = (int) $booking->total_price;
        $remainingAmount = max(0, $totalPrice - $verifiedPaidAmount);

        if ($totalPrice <= 0 || $remainingAmount <= 0) {
            return [
                'eligible' => false,
                'block_reason' => 'Tagihan booking ini sudah lunas (sisa tagihan Rp 0).',
                'awaiting_cash_payment' => null,
                'options' => [],
            ];
        }

        $options = [];

        if ($verifiedPaidAmount === 0 && ! $hasVerifiedDp) {
            $dpAmount = $this->computeExpectedDpAmount($booking);
            if ($dpAmount > 0 && $dpAmount < $totalPrice) {
                $options[Payment::TYPE_DP] = [
                    'label' => 'DP ('.$booking->dp_percentage.'%)',
                    'amount' => $dpAmount,
                ];
            }

            $options[Payment::TYPE_FULL] = [
                'label' => 'Pembayaran Penuh',
                'amount' => $totalPrice,
            ];
        } elseif ($verifiedPaidAmount > 0 && $remainingAmount > 0) {
            $options[Payment::TYPE_REMAINING] = [
                'label' => 'Pelunasan Sisa Tagihan',
                'amount' => $remainingAmount,
            ];
        }

        return [
            'eligible' => $options !== [],
            'block_reason' => $options === [] ? 'Tidak ada jenis pembayaran tunai yang tersedia untuk booking ini.' : null,
            'awaiting_cash_payment' => null,
            'options' => $options,
        ];
    }

    public function verifyTransfer(Payment $payment, User $staff): Payment
    {
        abort_unless($staff->isStaff(), 403);

        return DB::transaction(function () use ($payment, $staff): Payment {
            $now = Carbon::now(Booking::TIMEZONE);

            $lockedBooking = Booking::query()
                ->whereKey($payment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPayments = $this->lockPaymentsForBooking($lockedBooking->id);
            $lockedPayment = $lockedPayments->firstWhere('id', $payment->id);

            if (! $lockedPayment instanceof Payment) {
                throw ValidationException::withMessages([
                    'payment' => 'Data pembayaran tidak ditemukan pada booking terkait.',
                ]);
            }

            if ($lockedPayment->payment_method !== Payment::METHOD_BANK_TRANSFER) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran metode Transfer Bank yang dapat diverifikasi sebagai bukti transfer.',
                ]);
            }

            if ($lockedPayment->status !== Payment::STATUS_PENDING_VERIFICATION) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini berstatus '.$lockedPayment->statusLabel().' dan tidak berada dalam antrean verifikasi transfer.',
                ]);
            }

            $this->assertBookingCanReceivePayment($lockedBooking);

            $verifiedPayments = $lockedPayments->where('status', Payment::STATUS_VERIFIED);
            $verifiedPaidAmount = (int) $verifiedPayments->sum('amount');
            $hasVerifiedDp = $verifiedPayments->contains('payment_type', Payment::TYPE_DP);

            $this->assertPaymentMatchesBookingTotals(
                $lockedBooking,
                $lockedPayment->payment_type,
                (int) $lockedPayment->amount,
                $verifiedPaidAmount,
                $hasVerifiedDp
            );

            $lockedPayment->status = Payment::STATUS_VERIFIED;
            $lockedPayment->verified_by = $staff->id;
            $lockedPayment->verified_at = $now;
            $lockedPayment->rejected_at = null;
            $lockedPayment->rejection_reason = null;
            $lockedPayment->save();

            $newPaidAmount = $verifiedPaidAmount + (int) $lockedPayment->amount;
            $this->syncBookingAfterPaymentVerified(
                $lockedBooking,
                $newPaidAmount,
                $staff,
                'Verifikasi transfer bank '.$lockedPayment->payment_code.' sebesar Rp '.number_format((int) $lockedPayment->amount, 0, ',', '.').'.'
            );

            return $lockedPayment;
        });
    }

    public function rejectTransfer(Payment $payment, User $staff, string $reason, string $errorBag = 'rejectTransfer'): Payment
    {
        abort_unless($staff->isStaff(), 403);

        $cleanReason = trim($reason);

        return DB::transaction(function () use ($payment, $staff, $cleanReason, $errorBag): Payment {
            $now = Carbon::now(Booking::TIMEZONE);

            $lockedBooking = Booking::query()
                ->whereKey($payment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPayments = $this->lockPaymentsForBooking($lockedBooking->id);
            $lockedPayment = $lockedPayments->firstWhere('id', $payment->id);

            if (! $lockedPayment instanceof Payment) {
                throw ValidationException::withMessages([
                    'payment' => 'Data pembayaran tidak ditemukan pada booking terkait.',
                ])->errorBag($errorBag);
            }

            if ($lockedPayment->payment_method !== Payment::METHOD_BANK_TRANSFER) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran metode Transfer Bank yang dapat ditolak melalui verifikasi bukti transfer.',
                ])->errorBag($errorBag);
            }

            if ($lockedPayment->status !== Payment::STATUS_PENDING_VERIFICATION) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini berstatus '.$lockedPayment->statusLabel().' dan tidak dapat ditolak ulang.',
                ])->errorBag($errorBag);
            }

            $lockedPayment->status = Payment::STATUS_REJECTED;
            $lockedPayment->rejection_reason = $cleanReason;
            $lockedPayment->verified_by = $staff->id;
            $lockedPayment->verified_at = null;
            $lockedPayment->rejected_at = $now;
            $lockedPayment->save();

            $verifiedPaidAmount = (int) $lockedPayments
                ->where('status', Payment::STATUS_VERIFIED)
                ->sum('amount');
            $remainingAmount = max(0, (int) $lockedBooking->total_price - $verifiedPaidAmount);

            $lockedBooking->paid_amount = $verifiedPaidAmount;
            $lockedBooking->remaining_amount = $remainingAmount;

            $oldStatus = $lockedBooking->status;
            $targetStatus = $oldStatus;

            if ($oldStatus === Booking::STATUS_PENDING_CONFIRMATION) {
                if ($verifiedPaidAmount > 0 && $remainingAmount > 0) {
                    $targetStatus = Booking::STATUS_DP_PAID;
                } else {
                    $targetStatus = Booking::STATUS_PENDING_PAYMENT;
                    if (
                        $lockedBooking->payment_expires_at === null
                        || $lockedBooking->payment_expires_at->lessThanOrEqualTo($now)
                    ) {
                        $lockedBooking->payment_expires_at = $now->copy()->addMinutes(AppSetting::paymentExpiryMinutes());
                    }
                }
            }

            $lockedBooking->status = $targetStatus;
            $lockedBooking->save();

            if (Schema::hasTable('booking_status_histories') && $oldStatus !== $targetStatus) {
                BookingStatusHistory::query()->create([
                    'booking_id' => $lockedBooking->id,
                    'old_status' => $oldStatus,
                    'new_status' => $targetStatus,
                    'changed_by' => $staff->id,
                    'reason' => $cleanReason,
                    'notes' => 'Bukti transfer '.$lockedPayment->payment_code.' ditolak staf; booking dikembalikan ke '.Booking::labelForStatus($targetStatus).' agar pelanggan dapat mengajukan ulang pembayaran.',
                ]);
            }

            return $lockedPayment;
        });
    }

    public function confirmAwaitingCash(Payment $payment, User $staff, ?string $notes = null): Payment
    {
        abort_unless($staff->isStaff(), 403);

        return DB::transaction(function () use ($payment, $staff, $notes): Payment {
            $now = Carbon::now(Booking::TIMEZONE);

            $lockedBooking = Booking::query()
                ->whereKey($payment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPayments = $this->lockPaymentsForBooking($lockedBooking->id);
            $lockedPayment = $lockedPayments->firstWhere('id', $payment->id);

            if (! $lockedPayment instanceof Payment) {
                throw ValidationException::withMessages([
                    'payment' => 'Data pembayaran tidak ditemukan pada booking terkait.',
                ]);
            }

            if ($lockedPayment->payment_method !== Payment::METHOD_CASH) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran metode Bayar di Tempat (Kasir) yang dapat dikonfirmasi sebagai pembayaran tunai.',
                ]);
            }

            if ($lockedPayment->status !== Payment::STATUS_AWAITING_CASH) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran tunai ini berstatus '.$lockedPayment->statusLabel().' dan tidak menunggu konfirmasi tunai.',
                ]);
            }

            return $this->confirmAwaitingCashLocked($lockedBooking, $lockedPayments, $lockedPayment, $staff, $now, $notes);
        });
    }

    public function recordCashPayment(
        int $bookingId,
        string $paymentType,
        User $staff,
        ?string $notes = null,
        string $errorBag = 'recordCashPayment'
    ): Payment {
        abort_unless($staff->isStaff(), 403);

        if (! in_array($paymentType, [Payment::TYPE_DP, Payment::TYPE_FULL, Payment::TYPE_REMAINING], true)) {
            throw ValidationException::withMessages([
                'payment_type' => 'Jenis pembayaran tunai tidak valid.',
            ])->errorBag($errorBag);
        }

        return DB::transaction(function () use ($bookingId, $paymentType, $staff, $notes, $errorBag): Payment {
            $now = Carbon::now(Booking::TIMEZONE);

            $lockedBooking = Booking::query()
                ->whereKey($bookingId)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPayments = $this->lockPaymentsForBooking($lockedBooking->id);

            $this->assertBookingCanReceivePayment($lockedBooking, $errorBag);

            $pendingTransfer = $lockedPayments->firstWhere('status', Payment::STATUS_PENDING_VERIFICATION);
            if ($pendingTransfer !== null) {
                throw ValidationException::withMessages([
                    'payment_type' => 'Masih terdapat pengajuan transfer ('.$pendingTransfer->payment_code.') yang menunggu verifikasi. Proses pengajuan tersebut terlebih dahulu.',
                ])->errorBag($errorBag);
            }

            $awaitingCash = $lockedPayments->firstWhere('status', Payment::STATUS_AWAITING_CASH);
            if ($awaitingCash instanceof Payment) {
                if ($awaitingCash->payment_type === $paymentType) {
                    return $this->confirmAwaitingCashLocked($lockedBooking, $lockedPayments, $awaitingCash, $staff, $now, $notes, $errorBag);
                }

                throw ValidationException::withMessages([
                    'payment_type' => 'Sudah ada pengajuan Bayar di Tempat untuk jenis '.$awaitingCash->typeLabel().' ('.$awaitingCash->payment_code.'). Konfirmasi pengajuan yang sudah ada tersebut.',
                ])->errorBag($errorBag);
            }

            $verifiedPayments = $lockedPayments->where('status', Payment::STATUS_VERIFIED);
            $verifiedPaidAmount = (int) $verifiedPayments->sum('amount');
            $hasVerifiedDp = $verifiedPayments->contains('payment_type', Payment::TYPE_DP);

            $amount = $this->computeServerPaymentAmount(
                $lockedBooking,
                $paymentType,
                $verifiedPaidAmount,
                $hasVerifiedDp,
                $errorBag
            );

            $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

            $createdPayment = Payment::query()->create([
                'payment_code' => $this->generateUniquePaymentCode($now),
                'booking_id' => $lockedBooking->id,
                'user_id' => $lockedBooking->user_id,
                'bank_account_id' => null,
                'payment_type' => $paymentType,
                'payment_method' => Payment::METHOD_CASH,
                'amount' => $amount,
                'bank_name' => null,
                'account_holder' => null,
                'account_number' => null,
                'proof_path' => null,
                'proof_hash' => null,
                'status' => Payment::STATUS_VERIFIED,
                'rejection_reason' => null,
                'paid_at' => $now,
                'verified_by' => $staff->id,
                'verified_at' => $now,
                'rejected_at' => null,
                'notes' => $cleanNotes,
            ]);

            $newPaidAmount = $verifiedPaidAmount + $amount;
            $this->syncBookingAfterPaymentVerified(
                $lockedBooking,
                $newPaidAmount,
                $staff,
                'Pencatatan pembayaran tunai di kasir ('.$createdPayment->payment_code.') sebesar Rp '.number_format($amount, 0, ',', '.').'.'
            );

            return $createdPayment;
        });
    }

    /**
     * @param  Collection<int, Payment>  $lockedPayments
     */
    private function confirmAwaitingCashLocked(
        Booking $lockedBooking,
        Collection $lockedPayments,
        Payment $lockedPayment,
        User $staff,
        Carbon $now,
        ?string $notes = null,
        ?string $errorBag = null
    ): Payment {
        $this->assertBookingCanReceivePayment($lockedBooking, $errorBag);

        $verifiedPayments = $lockedPayments->where('status', Payment::STATUS_VERIFIED);
        $verifiedPaidAmount = (int) $verifiedPayments->sum('amount');
        $hasVerifiedDp = $verifiedPayments->contains('payment_type', Payment::TYPE_DP);

        $this->assertPaymentMatchesBookingTotals(
            $lockedBooking,
            $lockedPayment->payment_type,
            (int) $lockedPayment->amount,
            $verifiedPaidAmount,
            $hasVerifiedDp,
            $errorBag
        );

        $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;
        if ($cleanNotes !== null) {
            $existingNotes = trim((string) ($lockedPayment->notes ?? ''));
            $lockedPayment->notes = $existingNotes !== ''
                ? $existingNotes.' | Kasir: '.$cleanNotes
                : $cleanNotes;
        }

        $lockedPayment->status = Payment::STATUS_VERIFIED;
        $lockedPayment->paid_at = $now;
        $lockedPayment->verified_by = $staff->id;
        $lockedPayment->verified_at = $now;
        $lockedPayment->rejected_at = null;
        $lockedPayment->rejection_reason = null;
        $lockedPayment->save();

        $newPaidAmount = $verifiedPaidAmount + (int) $lockedPayment->amount;
        $this->syncBookingAfterPaymentVerified(
            $lockedBooking,
            $newPaidAmount,
            $staff,
            'Konfirmasi pembayaran tunai di tempat '.$lockedPayment->payment_code.' sebesar Rp '.number_format((int) $lockedPayment->amount, 0, ',', '.').'.'
        );

        return $lockedPayment;
    }

    /**
     * @return Collection<int, Payment>
     */
    private function lockPaymentsForBooking(int $bookingId): Collection
    {
        return Payment::query()
            ->where('booking_id', $bookingId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    private function assertBookingCanReceivePayment(Booking $booking, ?string $errorBag = null): void
    {
        if (in_array($booking->status, self::BLOCKED_BOOKING_STATUSES, true)) {
            $exception = ValidationException::withMessages([
                'payment' => 'Booking berstatus '.Booking::labelForStatus((string) $booking->status).' tidak dapat diproses pembayarannya.',
            ]);

            if ($errorBag !== null) {
                $exception->errorBag($errorBag);
            }

            throw $exception;
        }
    }

    private function computeExpectedDpAmount(Booking $booking): int
    {
        $totalPrice = (int) $booking->total_price;
        $dpAmount = (int) $booking->dp_amount;

        if ($dpAmount <= 0 && $totalPrice > 0) {
            $dpPercentage = max(1, min(100, (int) $booking->dp_percentage));
            $dpAmount = (int) round(($totalPrice * $dpPercentage) / 100);
        }

        return $dpAmount;
    }

    private function computeServerPaymentAmount(
        Booking $booking,
        string $paymentType,
        int $verifiedPaidAmount,
        bool $hasVerifiedDp,
        ?string $errorBag = null
    ): int {
        $totalPrice = (int) $booking->total_price;
        $remainingAmount = max(0, $totalPrice - $verifiedPaidAmount);

        if ($totalPrice <= 0 || $remainingAmount <= 0) {
            $exception = ValidationException::withMessages([
                'payment_type' => 'Tagihan booking ini sudah lunas atau nominal tidak valid.',
            ]);

            if ($errorBag !== null) {
                $exception->errorBag($errorBag);
            }

            throw $exception;
        }

        if ($paymentType === Payment::TYPE_DP) {
            if ($verifiedPaidAmount > 0 || $hasVerifiedDp) {
                $exception = ValidationException::withMessages([
                    'payment_type' => 'Pembayaran DP sudah pernah diverifikasi. Gunakan jenis Pelunasan Sisa Tagihan.',
                ]);

                if ($errorBag !== null) {
                    $exception->errorBag($errorBag);
                }

                throw $exception;
            }

            $amount = $this->computeExpectedDpAmount($booking);
        } elseif ($paymentType === Payment::TYPE_FULL) {
            if ($verifiedPaidAmount > 0 || $hasVerifiedDp) {
                $exception = ValidationException::withMessages([
                    'payment_type' => 'Sudah ada pembayaran terverifikasi sebelumnya. Gunakan jenis Pelunasan Sisa Tagihan.',
                ]);

                if ($errorBag !== null) {
                    $exception->errorBag($errorBag);
                }

                throw $exception;
            }

            $amount = $totalPrice;
        } elseif ($paymentType === Payment::TYPE_REMAINING) {
            if ($verifiedPaidAmount <= 0) {
                $exception = ValidationException::withMessages([
                    'payment_type' => 'Pelunasan sisa hanya dapat dipilih jika DP sebelumnya sudah terverifikasi.',
                ]);

                if ($errorBag !== null) {
                    $exception->errorBag($errorBag);
                }

                throw $exception;
            }

            $amount = $remainingAmount;
        } else {
            $exception = ValidationException::withMessages([
                'payment_type' => 'Jenis pembayaran tidak valid.',
            ]);

            if ($errorBag !== null) {
                $exception->errorBag($errorBag);
            }

            throw $exception;
        }

        if ($amount <= 0 || $amount > $remainingAmount) {
            $exception = ValidationException::withMessages([
                'payment_type' => 'Nominal pembayaran melebihi sisa tagihan booking.',
            ]);

            if ($errorBag !== null) {
                $exception->errorBag($errorBag);
            }

            throw $exception;
        }

        return $amount;
    }

    private function assertPaymentMatchesBookingTotals(
        Booking $booking,
        string $paymentType,
        int $amount,
        int $verifiedPaidAmount,
        bool $hasVerifiedDp,
        ?string $errorBag = null
    ): void {
        $totalPrice = (int) $booking->total_price;
        $remainingAmount = max(0, $totalPrice - $verifiedPaidAmount);

        if ($amount <= 0 || $remainingAmount <= 0 || $amount > $remainingAmount || ($verifiedPaidAmount + $amount) > $totalPrice) {
            $exception = ValidationException::withMessages([
                'payment' => 'Nominal pembayaran tidak valid atau melebihi sisa tagihan booking (Rp '.number_format($remainingAmount, 0, ',', '.').').',
            ]);

            if ($errorBag !== null) {
                $exception->errorBag($errorBag);
            }

            throw $exception;
        }

        if ($paymentType === Payment::TYPE_DP && ($hasVerifiedDp || $verifiedPaidAmount > 0)) {
            $exception = ValidationException::withMessages([
                'payment' => 'Pembayaran DP untuk booking ini sudah pernah terverifikasi sebelumnya.',
            ]);

            if ($errorBag !== null) {
                $exception->errorBag($errorBag);
            }

            throw $exception;
        }

        if ($paymentType === Payment::TYPE_FULL && ($hasVerifiedDp || $verifiedPaidAmount > 0)) {
            $exception = ValidationException::withMessages([
                'payment' => 'Pembayaran penuh tidak dapat diverifikasi karena sudah ada pembayaran terverifikasi sebelumnya.',
            ]);

            if ($errorBag !== null) {
                $exception->errorBag($errorBag);
            }

            throw $exception;
        }

        if ($paymentType === Payment::TYPE_REMAINING && $verifiedPaidAmount <= 0) {
            $exception = ValidationException::withMessages([
                'payment' => 'Pelunasan sisa hanya sah apabila DP sebelumnya sudah terverifikasi.',
            ]);

            if ($errorBag !== null) {
                $exception->errorBag($errorBag);
            }

            throw $exception;
        }
    }

    private function syncBookingAfterPaymentVerified(
        Booking $lockedBooking,
        int $newPaidAmount,
        User $staff,
        string $historyNote
    ): void {
        $totalPrice = (int) $lockedBooking->total_price;
        $newRemainingAmount = max(0, $totalPrice - $newPaidAmount);
        $oldStatus = $lockedBooking->status;

        if ($oldStatus === Booking::STATUS_CONFIRMED) {
            $targetStatus = Booking::STATUS_CONFIRMED;
        } elseif ($newRemainingAmount > 0) {
            $targetStatus = Booking::STATUS_DP_PAID;
        } else {
            $targetStatus = Booking::STATUS_PENDING_CONFIRMATION;
        }

        $lockedBooking->paid_amount = $newPaidAmount;
        $lockedBooking->remaining_amount = $newRemainingAmount;
        $lockedBooking->payment_expires_at = null;
        $lockedBooking->status = $targetStatus;
        $lockedBooking->save();

        if (Schema::hasTable('booking_status_histories') && $oldStatus !== $targetStatus) {
            BookingStatusHistory::query()->create([
                'booking_id' => $lockedBooking->id,
                'old_status' => $oldStatus,
                'new_status' => $targetStatus,
                'changed_by' => $staff->id,
                'reason' => null,
                'notes' => $historyNote,
            ]);
        }
    }

    private function generateUniquePaymentCode(Carbon $now): string
    {
        do {
            $code = 'PAY-'.$now->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Payment::query()->where('payment_code', $code)->exists());

        return $code;
    }
}
