<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Payment;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BookingExpirationService
{
    public function expireOverdue(?int $userId = null, ?int $courtId = null): int
    {
        if (! Schema::hasTable('bookings') || ! Schema::hasColumn('bookings', 'payment_expires_at')) {
            return 0;
        }

        $now = Carbon::now(Booking::TIMEZONE);
        $hasPaymentsTable = Schema::hasTable('payments');

        $candidateQuery = Booking::query()
            ->where('status', Booking::STATUS_PENDING_PAYMENT)
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<=', $now)
            ->where('paid_amount', 0);

        if ($hasPaymentsTable) {
            $candidateQuery->whereDoesntHave('payments', function ($query): void {
                $query->whereIn('status', [
                    Payment::STATUS_VERIFIED,
                    Payment::STATUS_PENDING_VERIFICATION,
                    Payment::STATUS_AWAITING_CASH,
                ]);
            });
        }

        if ($userId !== null) {
            $candidateQuery->where('user_id', $userId);
        }

        if ($courtId !== null) {
            $candidateQuery->where('court_id', $courtId);
        }

        $candidateIds = $candidateQuery->pluck('id')->all();

        if ($candidateIds === []) {
            return 0;
        }

        return DB::transaction(fn (): int => $this->expireLockedIds($candidateIds, $now));
    }

    public function expireSingleBooking(Booking $booking): bool
    {
        if (
            $booking->status !== Booking::STATUS_PENDING_PAYMENT
            || $booking->payment_expires_at === null
        ) {
            return false;
        }

        $now = Carbon::now(Booking::TIMEZONE);

        if ($booking->payment_expires_at->greaterThan($now)) {
            return false;
        }

        $expiredCount = DB::transaction(fn (): int => $this->expireLockedIds([$booking->id], $now));

        if ($expiredCount > 0) {
            $booking->refresh();

            return true;
        }

        return false;
    }

    /**
     * Dipanggil di dalam DB::transaction aktif (misalnya saat BookingController::store())
     * sebelum pengecekan overlap dengan lockForUpdate().
     */
    public function expireOverdueForCourtInTransaction(int $courtId, CarbonInterface $now): int
    {
        if (! Schema::hasColumn('bookings', 'payment_expires_at')) {
            return 0;
        }

        $candidateQuery = Booking::query()
            ->where('court_id', $courtId)
            ->where('status', Booking::STATUS_PENDING_PAYMENT)
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<=', $now)
            ->where('paid_amount', 0);

        if (Schema::hasTable('payments')) {
            $candidateQuery->whereDoesntHave('payments', function ($query): void {
                $query->whereIn('status', [
                    Payment::STATUS_VERIFIED,
                    Payment::STATUS_PENDING_VERIFICATION,
                    Payment::STATUS_AWAITING_CASH,
                ]);
            });
        }

        $candidateIds = $candidateQuery->pluck('id')->all();

        if ($candidateIds === []) {
            return 0;
        }

        return $this->expireLockedIds($candidateIds, $now);
    }

    /**
     * @param  list<int>  $candidateIds
     */
    private function expireLockedIds(array $candidateIds, CarbonInterface $now): int
    {
        $hasPaymentsTable = Schema::hasTable('payments');

        $lockedBookings = Booking::query()
            ->whereIn('id', $candidateIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $hasHistoryTable = Schema::hasTable('booking_status_histories');
        $expiredCount = 0;

        foreach ($lockedBookings as $lockedBooking) {
            if ($lockedBooking->status !== Booking::STATUS_PENDING_PAYMENT) {
                continue;
            }

            if ($lockedBooking->payment_expires_at === null || $lockedBooking->payment_expires_at->greaterThan($now)) {
                continue;
            }

            if ((int) $lockedBooking->paid_amount > 0) {
                continue;
            }

            if ($hasPaymentsTable) {
                $hasProtectedPayment = $lockedBooking->payments()
                    ->whereIn('status', [
                        Payment::STATUS_VERIFIED,
                        Payment::STATUS_PENDING_VERIFICATION,
                        Payment::STATUS_AWAITING_CASH,
                    ])
                    ->exists();

                if ($hasProtectedPayment) {
                    continue;
                }
            }

            $oldStatus = $lockedBooking->status;
            $lockedBooking->status = Booking::STATUS_EXPIRED;
            $lockedBooking->save();

            if ($hasHistoryTable) {
                BookingStatusHistory::query()->create([
                    'booking_id' => $lockedBooking->id,
                    'old_status' => $oldStatus,
                    'new_status' => Booking::STATUS_EXPIRED,
                    'changed_by' => null,
                    'reason' => 'Batas waktu pembayaran berakhir.',
                    'notes' => 'Perubahan status otomatis oleh sistem kedaluwarsa.',
                ]);
            }

            $expiredCount++;
        }

        return $expiredCount;
    }
}
