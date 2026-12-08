<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class StaffTransactionService
{
    public function __construct(
        private readonly BookingExpirationService $expirationService
    ) {
    }

    /**
     * @param  array{
     *     search: string,
     *     date_from: string,
     *     date_to: string,
     *     payment_method: string,
     *     status: string,
     * }  $filters
     */
    public function getTransactions(array $filters): LengthAwarePaginator
    {
        $this->expirationService->expireOverdue();

        $query = Payment::query()
            ->with([
                'booking:id,booking_code,court_id,start_at,end_at,status',
                'booking.court:id,name',
                'user:id,name,phone',
                'verifiedBy:id,name,role',
            ]);

        if ($filters['search'] !== '') {
            $escaped = addcslashes($filters['search'], '%_\\');
            $query->where(function (Builder $searchQuery) use ($escaped): void {
                $searchQuery->where('payment_code', 'like', '%'.$escaped.'%')
                    ->orWhereHas('booking', function (Builder $bookingQuery) use ($escaped): void {
                        $bookingQuery->where('booking_code', 'like', '%'.$escaped.'%');
                    })
                    ->orWhereHas('user', function (Builder $userQuery) use ($escaped): void {
                        $userQuery->where('name', 'like', '%'.$escaped.'%');
                    });
            });
        }

        if ($filters['date_from'] !== '' || $filters['date_to'] !== '') {
            $start = $filters['date_from'] !== ''
                ? Carbon::createFromFormat('Y-m-d', $filters['date_from'], Booking::TIMEZONE)->startOfDay()
                : Carbon::createFromFormat('Y-m-d', $filters['date_to'], Booking::TIMEZONE)->startOfDay();
            $end = $filters['date_to'] !== ''
                ? Carbon::createFromFormat('Y-m-d', $filters['date_to'], Booking::TIMEZONE)->endOfDay()
                : Carbon::createFromFormat('Y-m-d', $filters['date_from'], Booking::TIMEZONE)->endOfDay();

            if ($start->greaterThan($end)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }

            $query->where(function (Builder $dateQuery) use ($start, $end): void {
                $dateQuery->whereBetween('verified_at', [$start, $end])
                    ->orWhere(function (Builder $q) use ($start, $end): void {
                        $q->whereNull('verified_at')->whereBetween('rejected_at', [$start, $end]);
                    })
                    ->orWhere(function (Builder $q) use ($start, $end): void {
                        $q->whereNull('verified_at')->whereNull('rejected_at')->whereBetween('paid_at', [$start, $end]);
                    })
                    ->orWhere(function (Builder $q) use ($start, $end): void {
                        $q->whereNull('verified_at')->whereNull('rejected_at')->whereNull('paid_at')->whereBetween('created_at', [$start, $end]);
                    });
            });
        }

        if ($filters['payment_method'] !== 'all') {
            $query->where('payment_method', $filters['payment_method']);
        }

        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        return $query
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function loadTransactionDetail(Payment $payment): Payment
    {
        if ($payment->booking) {
            $this->expirationService->expireSingleBooking($payment->booking);
        }

        $payment->load([
            'booking.court:id,name,status,price_per_hour',
            'booking.user:id,name,phone,email',
            'user:id,name,phone,email',
            'verifiedBy:id,name,role',
            'bankAccount:id,bank_name,account_holder,account_number',
        ]);

        return $payment;
    }
}
