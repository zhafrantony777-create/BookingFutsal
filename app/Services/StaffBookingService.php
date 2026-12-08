<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffBookingService
{
    /**
     * @var list<string>
     */
    private const CONFIRMABLE_STATUSES = [
        Booking::STATUS_PENDING_CONFIRMATION,
        Booking::STATUS_DP_PAID,
        Booking::STATUS_PENDING_PAYMENT,
    ];

    /**
     * @var list<string>
     */
    private const CANCELLABLE_PRE_STATUSES = [
        Booking::STATUS_PENDING_PAYMENT,
        Booking::STATUS_PENDING_CONFIRMATION,
        Booking::STATUS_DP_PAID,
        Booking::STATUS_CONFIRMED,
    ];

    public function __construct(
        private readonly BookingExpirationService $expirationService
    ) {
    }

    /**
     * Evaluasi kelayakan aksi staf berdasarkan data aktual booking dan pembayaran.
     *
     * @return array{
     *     verified_paid_amount: int,
     *     remaining_amount: int,
     *     has_active_payment: bool,
     *     can_confirm: bool,
     *     confirm_target_status: ?string,
     *     confirm_block_reason: ?string,
     *     can_reject: bool,
     *     can_process_cancellation: bool,
     *     cancellation_restore_status: ?string,
     * }
     */
    public function getActionEligibility(Booking $booking, ?CarbonInterface $referenceTime = null): array
    {
        $now = $referenceTime ?? Carbon::now(Booking::TIMEZONE);
        $verifiedPaidAmount = $booking->verifiedPaidAmount();
        $remainingAmount = max(0, (int) $booking->total_price - $verifiedPaidAmount);

        $hasActivePayment = $booking->relationLoaded('payments')
            ? $booking->payments->contains(fn (Payment $payment): bool => in_array($payment->status, Payment::ACTIVE_STATUSES, true))
            : $booking->payments()->whereIn('status', Payment::ACTIVE_STATUSES)->exists();

        $confirmEvaluation = $this->evaluateConfirmEligibility(
            $booking,
            $verifiedPaidAmount,
            $hasActivePayment,
            $now,
            withLock: false
        );

        $canReject = $booking->status === Booking::STATUS_PENDING_CONFIRMATION;
        $canProcessCancellation = $booking->status === Booking::STATUS_CANCELLATION_REQUESTED;
        $cancellationRestoreStatus = $canProcessCancellation
            ? $this->resolvePreCancellationStatus($booking)
            : null;

        return [
            'verified_paid_amount' => $verifiedPaidAmount,
            'remaining_amount' => $remainingAmount,
            'has_active_payment' => $hasActivePayment,
            'can_confirm' => $confirmEvaluation['can_confirm'],
            'confirm_target_status' => $confirmEvaluation['target_status'],
            'confirm_block_reason' => $confirmEvaluation['reason'],
            'can_reject' => $canReject,
            'can_process_cancellation' => $canProcessCancellation,
            'cancellation_restore_status' => $cancellationRestoreStatus,
        ];
    }

    public function confirm(Booking $booking, User $staff): Booking
    {
        abort_unless($staff->isStaff(), 403);

        return DB::transaction(function () use ($booking, $staff): Booking {
            $now = Carbon::now(Booking::TIMEZONE);

            $lockedCourt = Court::query()
                ->whereKey($booking->court_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->expirationService->expireOverdueForCourtInTransaction($lockedCourt->id, $now);

            $lockedBooking = Booking::query()
                ->with('court')
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $verifiedPaidAmount = (int) Payment::query()
                ->where('booking_id', $lockedBooking->id)
                ->where('status', Payment::STATUS_VERIFIED)
                ->lockForUpdate()
                ->sum('amount');

            $hasActivePayment = Payment::query()
                ->where('booking_id', $lockedBooking->id)
                ->whereIn('status', Payment::ACTIVE_STATUSES)
                ->lockForUpdate()
                ->exists();

            $evaluation = $this->evaluateConfirmEligibility(
                $lockedBooking,
                $verifiedPaidAmount,
                $hasActivePayment,
                $now,
                withLock: true,
                court: $lockedCourt
            );

            if (! $evaluation['can_confirm'] || $evaluation['target_status'] === null) {
                throw ValidationException::withMessages([
                    'booking' => $evaluation['reason'] ?? 'Booking ini tidak memenuhi syarat untuk dikonfirmasi.',
                ]);
            }

            $oldStatus = $lockedBooking->status;
            $targetStatus = $evaluation['target_status'];

            $lockedBooking->paid_amount = $verifiedPaidAmount;
            $lockedBooking->remaining_amount = max(0, (int) $lockedBooking->total_price - $verifiedPaidAmount);
            $lockedBooking->payment_expires_at = null;
            $lockedBooking->status = $targetStatus;
            $lockedBooking->save();

            BookingStatusHistory::query()->create([
                'booking_id' => $lockedBooking->id,
                'old_status' => $oldStatus,
                'new_status' => $targetStatus,
                'changed_by' => $staff->id,
                'reason' => null,
                'notes' => 'Booking dikonfirmasi oleh staf menjadi '.Booking::labelForStatus($targetStatus).'.',
            ]);

            return $lockedBooking;
        });
    }

    public function reject(Booking $booking, User $staff, string $reason): Booking
    {
        abort_unless($staff->isStaff(), 403);

        return DB::transaction(function () use ($booking, $staff, $reason): Booking {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->status !== Booking::STATUS_PENDING_CONFIRMATION) {
                throw ValidationException::withMessages([
                    'booking' => 'Hanya booking berstatus Menunggu Konfirmasi yang dapat ditolak.',
                ]);
            }

            $verifiedPaidAmount = (int) Payment::query()
                ->where('booking_id', $lockedBooking->id)
                ->where('status', Payment::STATUS_VERIFIED)
                ->lockForUpdate()
                ->sum('amount');

            $hasUnverifiedPayments = Payment::query()
                ->where('booking_id', $lockedBooking->id)
                ->whereIn('status', Payment::ACTIVE_STATUSES)
                ->lockForUpdate()
                ->exists();

            $oldStatus = $lockedBooking->status;
            $lockedBooking->status = Booking::STATUS_REJECTED;
            $lockedBooking->payment_expires_at = null;
            $lockedBooking->save();

            $noteParts = ['Booking ditolak oleh staf.'];
            if ($verifiedPaidAmount > 0) {
                $noteParts[] = 'Terdapat pembayaran terverifikasi sebesar Rp '.number_format($verifiedPaidAmount, 0, ',', '.').' yang tetap tersimpan untuk penanganan manual.';
            } elseif ($hasUnverifiedPayments) {
                $noteParts[] = 'Riwayat pengajuan pembayaran dan bukti transfer tetap dipertahankan.';
            }

            BookingStatusHistory::query()->create([
                'booking_id' => $lockedBooking->id,
                'old_status' => $oldStatus,
                'new_status' => Booking::STATUS_REJECTED,
                'changed_by' => $staff->id,
                'reason' => $reason,
                'notes' => implode(' ', $noteParts),
            ]);

            return $lockedBooking;
        });
    }

    public function approveCancellation(Booking $booking, User $staff, ?string $notes = null): Booking
    {
        abort_unless($staff->isStaff(), 403);

        return DB::transaction(function () use ($booking, $staff, $notes): Booking {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->status !== Booking::STATUS_CANCELLATION_REQUESTED) {
                throw ValidationException::withMessages([
                    'booking' => 'Hanya booking dengan status Pengajuan Pembatalan yang dapat disetujui pembatalannya.',
                ]);
            }

            $verifiedPaidAmount = (int) Payment::query()
                ->where('booking_id', $lockedBooking->id)
                ->where('status', Payment::STATUS_VERIFIED)
                ->lockForUpdate()
                ->sum('amount');

            $oldStatus = $lockedBooking->status;
            $lockedBooking->status = Booking::STATUS_CANCELLED;
            $lockedBooking->payment_expires_at = null;
            $lockedBooking->save();

            $noteParts = ['Permintaan pembatalan disetujui oleh staf.'];
            if ($verifiedPaidAmount > 0) {
                $noteParts[] = 'Terdapat pembayaran terverifikasi Rp '.number_format($verifiedPaidAmount, 0, ',', '.').' untuk ditindaklanjuti secara manual (tanpa refund otomatis).';
            }
            if ($notes !== null && trim($notes) !== '') {
                $noteParts[] = 'Catatan staf: '.trim($notes);
            }

            BookingStatusHistory::query()->create([
                'booking_id' => $lockedBooking->id,
                'old_status' => $oldStatus,
                'new_status' => Booking::STATUS_CANCELLED,
                'changed_by' => $staff->id,
                'reason' => $lockedBooking->cancellation_reason,
                'notes' => implode(' ', $noteParts),
            ]);

            return $lockedBooking;
        });
    }

    public function rejectCancellation(Booking $booking, User $staff, string $reason): Booking
    {
        abort_unless($staff->isStaff(), 403);

        return DB::transaction(function () use ($booking, $staff, $reason): Booking {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->status !== Booking::STATUS_CANCELLATION_REQUESTED) {
                throw ValidationException::withMessages([
                    'booking' => 'Hanya booking dengan status Pengajuan Pembatalan yang dapat ditolak pembatalannya.',
                ]);
            }

            $restoredStatus = $this->resolvePreCancellationStatus($lockedBooking, withLock: true);

            if ($restoredStatus === null) {
                throw ValidationException::withMessages([
                    'booking' => 'Status operasional sebelum pengajuan pembatalan tidak dapat ditentukan secara pasti sehingga pembatalan tidak dapat ditolak otomatis.',
                ]);
            }

            $oldStatus = $lockedBooking->status;
            $lockedBooking->status = $restoredStatus;
            $lockedBooking->save();

            BookingStatusHistory::query()->create([
                'booking_id' => $lockedBooking->id,
                'old_status' => $oldStatus,
                'new_status' => $restoredStatus,
                'changed_by' => $staff->id,
                'reason' => $reason,
                'notes' => 'Permintaan pembatalan ditolak oleh staf; status dikembalikan ke '.Booking::labelForStatus($restoredStatus).'.',
            ]);

            return $lockedBooking;
        });
    }

    /**
     * Menentukan status operasional sebelum `cancellation_requested` secara deterministik:
     * 1. Dari `booking_status_histories` terbaru saat masuk ke `cancellation_requested`.
     * 2. Fallback khusus data lama sebelum tabel riwayat ada, diturunkan dari tabel `payments` & `payment_expires_at`.
     */
    private function resolvePreCancellationStatus(Booking $booking, bool $withLock = false): ?string
    {
        $historyQuery = BookingStatusHistory::query()
            ->where('booking_id', $booking->id)
            ->where('new_status', Booking::STATUS_CANCELLATION_REQUESTED)
            ->latest('created_at')
            ->latest('id');

        if ($withLock) {
            $historyQuery->lockForUpdate();
        }

        $latestCancelHistory = $historyQuery->first();

        if (
            $latestCancelHistory !== null
            && is_string($latestCancelHistory->old_status)
            && in_array($latestCancelHistory->old_status, self::CANCELLABLE_PRE_STATUSES, true)
        ) {
            return $latestCancelHistory->old_status;
        }

        $activePaymentQuery = Payment::query()
            ->where('booking_id', $booking->id)
            ->whereIn('status', Payment::ACTIVE_STATUSES);

        if ($withLock) {
            $activePaymentQuery->lockForUpdate();
        }

        if ($activePaymentQuery->exists()) {
            return Booking::STATUS_PENDING_CONFIRMATION;
        }

        $verifiedSumQuery = Payment::query()
            ->where('booking_id', $booking->id)
            ->where('status', Payment::STATUS_VERIFIED);

        if ($withLock) {
            $verifiedSumQuery->lockForUpdate();
        }

        $verifiedPaidAmount = (int) $verifiedSumQuery->sum('amount');
        $effectivePaidAmount = max($verifiedPaidAmount, (int) $booking->paid_amount);
        $totalPrice = (int) $booking->total_price;

        if ($totalPrice > 0 && $effectivePaidAmount >= $totalPrice) {
            return Booking::STATUS_CONFIRMED;
        }

        if ($effectivePaidAmount > 0) {
            return Booking::STATUS_DP_PAID;
        }

        if ($booking->payment_expires_at !== null) {
            return Booking::STATUS_PENDING_PAYMENT;
        }

        return Booking::STATUS_PENDING_CONFIRMATION;
    }

    /**
     * @return array{can_confirm: bool, target_status: ?string, reason: ?string}
     */
    private function evaluateConfirmEligibility(
        Booking $booking,
        int $verifiedPaidAmount,
        bool $hasActivePayment,
        CarbonInterface $now,
        bool $withLock,
        ?Court $court = null
    ): array {
        if (in_array($booking->status, [Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED, Booking::STATUS_REJECTED, Booking::STATUS_COMPLETED], true)) {
            return [
                'can_confirm' => false,
                'target_status' => null,
                'reason' => 'Booking dengan status '.Booking::labelForStatus((string) $booking->status).' tidak dapat dikonfirmasi.',
            ];
        }

        if ($booking->status === Booking::STATUS_CONFIRMED) {
            return [
                'can_confirm' => false,
                'target_status' => null,
                'reason' => 'Booking ini sudah berstatus Terkonfirmasi.',
            ];
        }

        if ($booking->status === Booking::STATUS_CANCELLATION_REQUESTED) {
            return [
                'can_confirm' => false,
                'target_status' => null,
                'reason' => 'Booking sedang dalam status Pengajuan Pembatalan. Proses persetujuan atau penolakan pembatalan terlebih dahulu.',
            ];
        }

        if (! in_array($booking->status, self::CONFIRMABLE_STATUSES, true)) {
            return [
                'can_confirm' => false,
                'target_status' => null,
                'reason' => 'Status booking saat ini tidak dapat dikonfirmasi.',
            ];
        }

        $targetCourt = $court ?? $booking->court;
        if (! $targetCourt || ! $targetCourt->isActive()) {
            return [
                'can_confirm' => false,
                'target_status' => null,
                'reason' => 'Lapangan untuk booking ini sedang tidak aktif atau dalam perawatan.',
            ];
        }

        if ($booking->start_at === null || $booking->end_at === null || $booking->end_at->lessThanOrEqualTo($now)) {
            return [
                'can_confirm' => false,
                'target_status' => null,
                'reason' => 'Jadwal bermain untuk booking ini sudah berakhir atau tidak valid.',
            ];
        }

        $totalPrice = (int) $booking->total_price;
        $dpAmount = (int) $booking->dp_amount;
        if ($dpAmount <= 0 && $totalPrice > 0) {
            $dpPercentage = max(1, min(100, (int) $booking->dp_percentage));
            $dpAmount = (int) round(($totalPrice * $dpPercentage) / 100);
        }

        $targetStatus = null;
        if ($totalPrice > 0 && $verifiedPaidAmount >= $totalPrice) {
            $targetStatus = Booking::STATUS_CONFIRMED;
        } elseif ($booking->status !== Booking::STATUS_DP_PAID && $dpAmount > 0 && $verifiedPaidAmount >= $dpAmount) {
            $targetStatus = Booking::STATUS_DP_PAID;
        }

        if ($targetStatus === null) {
            $paymentReason = $hasActivePayment
                ? 'Pembayaran belum diverifikasi (masih menunggu verifikasi transfer atau pembayaran tunai di kasir). Verifikasi pembayaran terlebih dahulu sebelum mengonfirmasi booking.'
                : 'Pembayaran terverifikasi belum memenuhi minimal DP atau pelunasan yang dipersyaratkan.';

            return [
                'can_confirm' => false,
                'target_status' => null,
                'reason' => $paymentReason,
            ];
        }

        $conflictQuery = Booking::query()
            ->where('court_id', $targetCourt->id)
            ->whereKeyNot($booking->id)
            ->blocking()
            ->overlapping($booking->start_at, $booking->end_at);

        if ($withLock) {
            $conflictQuery->lockForUpdate();
        }

        if ($conflictQuery->exists()) {
            return [
                'can_confirm' => false,
                'target_status' => null,
                'reason' => 'Jadwal booking ini bentrok dengan booking lain yang masih aktif memblokir jadwal.',
            ];
        }

        return [
            'can_confirm' => true,
            'target_status' => $targetStatus,
            'reason' => null,
        ];
    }
}
