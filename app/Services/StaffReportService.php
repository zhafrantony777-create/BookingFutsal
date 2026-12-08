<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class StaffReportService
{
    public function __construct(
        private readonly BookingExpirationService $expirationService
    ) {
    }

    /**
     * @param  array{date_from: string, date_to: string, court_id: ?int, status: string}  $filters
     * @return array{
     *     total_bookings: int,
     *     total_hours: int,
     *     total_booking_value: int,
     *     by_status: Collection<int, array{status: string, label: string, badge_class: string, count: int}>,
     *     by_court: Collection<int, array{court_id: int, court_name: string, count: int, hours: int, total_value: int}>,
     *     by_date: Collection<int, array{date: string, date_label: string, count: int, hours: int, total_value: int}>,
     *     bookings: LengthAwarePaginator,
     * }
     */
    public function getBookingReport(array $filters): array
    {
        $this->expirationService->expireOverdue();

        $baseQuery = Booking::query();

        if ($filters['date_from'] !== '' || $filters['date_to'] !== '') {
            [$start, $end] = $this->resolveJakartaDateRange($filters['date_from'], $filters['date_to']);
            $baseQuery->whereBetween('start_at', [$start, $end]);
        }

        if ($filters['court_id'] !== null) {
            $baseQuery->where('court_id', $filters['court_id']);
        }

        if ($filters['status'] !== 'all') {
            $baseQuery->where('status', $filters['status']);
        }

        $totalBookings = (clone $baseQuery)->count();
        $totalHours = (int) (clone $baseQuery)->sum('duration');
        $totalBookingValue = (int) (clone $baseQuery)->sum('total_price');

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $orderedStatuses = [
            Booking::STATUS_PENDING_PAYMENT,
            Booking::STATUS_PENDING_CONFIRMATION,
            Booking::STATUS_DP_PAID,
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CANCELLATION_REQUESTED,
            Booking::STATUS_COMPLETED,
            Booking::STATUS_CANCELLED,
            Booking::STATUS_REJECTED,
            Booking::STATUS_EXPIRED,
        ];

        $byStatus = collect($orderedStatuses)->map(function (string $statusKey) use ($statusCounts): array {
            return [
                'status' => $statusKey,
                'label' => Booking::labelForStatus($statusKey),
                'badge_class' => Booking::badgeClassForStatus($statusKey),
                'count' => (int) ($statusCounts[$statusKey] ?? 0),
            ];
        });

        $courtNames = Court::query()->pluck('name', 'id');

        $byCourt = (clone $baseQuery)
            ->selectRaw('court_id, COUNT(*) as aggregate_count, COALESCE(SUM(duration), 0) as total_hours, COALESCE(SUM(total_price), 0) as total_value')
            ->groupBy('court_id')
            ->orderByDesc('aggregate_count')
            ->get()
            ->map(function ($row) use ($courtNames): array {
                $courtId = (int) $row->court_id;

                return [
                    'court_id' => $courtId,
                    'court_name' => (string) ($courtNames[$courtId] ?? 'Lapangan #'.$courtId),
                    'count' => (int) $row->aggregate_count,
                    'hours' => (int) $row->total_hours,
                    'total_value' => (int) $row->total_value,
                ];
            });

        $byDate = (clone $baseQuery)
            ->select(['id', 'start_at', 'duration', 'total_price'])
            ->orderByDesc('start_at')
            ->get()
            ->groupBy(function (Booking $booking): string {
                return $booking->start_at
                    ? $booking->start_at->copy()->timezone(Booking::TIMEZONE)->toDateString()
                    : 'unknown';
            })
            ->reject(fn ($group, string $dateKey): bool => $dateKey === 'unknown')
            ->map(function (Collection $group, string $dateKey): array {
                $dateObj = Carbon::createFromFormat('Y-m-d', $dateKey, Booking::TIMEZONE);

                return [
                    'date' => $dateKey,
                    'date_label' => $dateObj->locale('id')->translatedFormat('l, d M Y'),
                    'count' => $group->count(),
                    'hours' => (int) $group->sum('duration'),
                    'total_value' => (int) $group->sum('total_price'),
                ];
            })
            ->sortKeysDesc()
            ->values();

        $bookings = (clone $baseQuery)
            ->with([
                'user:id,name,phone',
                'court:id,name',
            ])
            ->orderByDesc('start_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return [
            'total_bookings' => $totalBookings,
            'total_hours' => $totalHours,
            'total_booking_value' => $totalBookingValue,
            'by_status' => $byStatus,
            'by_court' => $byCourt,
            'by_date' => $byDate,
            'bookings' => $bookings,
        ];
    }

    /**
     * @param  array{date_from: string, date_to: string, payment_type: string, payment_method: string, status: string}  $filters
     * @return array{
     *     summary: array{
     *         total_transactions: int,
     *         count_dp: int,
     *         count_full: int,
     *         count_remaining: int,
     *         count_transfer: int,
     *         count_cash: int,
     *         count_pending_verification: int,
     *         amount_pending_verification: int,
     *         count_awaiting_cash: int,
     *         amount_awaiting_cash: int,
     *         count_verified: int,
     *         amount_verified: int,
     *         count_rejected: int,
     *         amount_rejected: int,
     *         count_cancelled: int,
     *         amount_cancelled: int,
     *     },
     *     payments: LengthAwarePaginator,
     * }
     */
    public function getPaymentReport(array $filters): array
    {
        $this->expirationService->expireOverdue();

        $baseQuery = Payment::query();

        if ($filters['date_from'] !== '' || $filters['date_to'] !== '') {
            [$start, $end] = $this->resolveJakartaDateRange($filters['date_from'], $filters['date_to']);
            $this->applyPaymentEventDateFilter($baseQuery, $start, $end, includeRejectedAt: true);
        }

        if ($filters['payment_type'] !== 'all') {
            $baseQuery->where('payment_type', $filters['payment_type']);
        }

        if ($filters['payment_method'] !== 'all') {
            $baseQuery->where('payment_method', $filters['payment_method']);
        }

        if ($filters['status'] !== 'all') {
            $baseQuery->where('status', $filters['status']);
        }

        $totalTransactions = (clone $baseQuery)->count();

        $typeCounts = (clone $baseQuery)
            ->selectRaw('payment_type, COUNT(*) as aggregate_count')
            ->groupBy('payment_type')
            ->pluck('aggregate_count', 'payment_type');

        $methodCounts = (clone $baseQuery)
            ->selectRaw('payment_method, COUNT(*) as aggregate_count')
            ->groupBy('payment_method')
            ->pluck('aggregate_count', 'payment_method');

        $statusAggregates = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate_count, COALESCE(SUM(amount), 0) as aggregate_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $payments = (clone $baseQuery)
            ->with([
                'booking:id,booking_code,court_id,start_at,end_at,status',
                'booking.court:id,name',
                'user:id,name,phone',
                'verifiedBy:id,name',
            ])
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return [
            'summary' => [
                'total_transactions' => $totalTransactions,
                'count_dp' => (int) ($typeCounts[Payment::TYPE_DP] ?? 0),
                'count_full' => (int) ($typeCounts[Payment::TYPE_FULL] ?? 0),
                'count_remaining' => (int) ($typeCounts[Payment::TYPE_REMAINING] ?? 0),
                'count_transfer' => (int) ($methodCounts[Payment::METHOD_BANK_TRANSFER] ?? 0),
                'count_cash' => (int) ($methodCounts[Payment::METHOD_CASH] ?? 0),
                'count_pending_verification' => (int) ($statusAggregates[Payment::STATUS_PENDING_VERIFICATION]->aggregate_count ?? 0),
                'amount_pending_verification' => (int) ($statusAggregates[Payment::STATUS_PENDING_VERIFICATION]->aggregate_amount ?? 0),
                'count_awaiting_cash' => (int) ($statusAggregates[Payment::STATUS_AWAITING_CASH]->aggregate_count ?? 0),
                'amount_awaiting_cash' => (int) ($statusAggregates[Payment::STATUS_AWAITING_CASH]->aggregate_amount ?? 0),
                'count_verified' => (int) ($statusAggregates[Payment::STATUS_VERIFIED]->aggregate_count ?? 0),
                'amount_verified' => (int) ($statusAggregates[Payment::STATUS_VERIFIED]->aggregate_amount ?? 0),
                'count_rejected' => (int) ($statusAggregates[Payment::STATUS_REJECTED]->aggregate_count ?? 0),
                'amount_rejected' => (int) ($statusAggregates[Payment::STATUS_REJECTED]->aggregate_amount ?? 0),
                'count_cancelled' => (int) ($statusAggregates[Payment::STATUS_CANCELLED]->aggregate_count ?? 0),
                'amount_cancelled' => (int) ($statusAggregates[Payment::STATUS_CANCELLED]->aggregate_amount ?? 0),
            ],
            'payments' => $payments,
        ];
    }

    /**
     * Laporan pendapatan hanya menghitung transaksi pada tabel payments berstatus verified.
     * Pembayaran pending_verification, awaiting_cash, rejected, cancelled, dan total_price booking belum diterima tidak dihitung.
     *
     * @param  array{date_from: string, date_to: string, payment_method: string}  $filters
     * @return array{
     *     total_revenue: int,
     *     total_transfer_revenue: int,
     *     transfer_count: int,
     *     total_cash_revenue: int,
     *     cash_count: int,
     *     verified_transactions_count: int,
     *     by_method: Collection<int, array{method: string, label: string, count: int, total_amount: int, share_percentage: float}>,
     *     by_type: Collection<int, array{type: string, label: string, count: int, total_amount: int}>,
     *     daily_breakdown: Collection<int, array{date: string, date_label: string, transactions_count: int, transfer_amount: int, cash_amount: int, total_amount: int}>,
     *     verified_payments: LengthAwarePaginator,
     * }
     */
    public function getRevenueReport(array $filters): array
    {
        $this->expirationService->expireOverdue();

        $baseQuery = Payment::query()
            ->where('status', Payment::STATUS_VERIFIED);

        if ($filters['date_from'] !== '' || $filters['date_to'] !== '') {
            [$start, $end] = $this->resolveJakartaDateRange($filters['date_from'], $filters['date_to']);
            $this->applyPaymentEventDateFilter($baseQuery, $start, $end, includeRejectedAt: false);
        }

        if ($filters['payment_method'] !== 'all') {
            $baseQuery->where('payment_method', $filters['payment_method']);
        }

        $verifiedRows = (clone $baseQuery)
            ->select(['id', 'payment_type', 'payment_method', 'amount', 'verified_at', 'paid_at', 'created_at'])
            ->get();

        $totalRevenue = (int) $verifiedRows->sum('amount');
        $verifiedTransactionsCount = $verifiedRows->count();

        $transferRows = $verifiedRows->where('payment_method', Payment::METHOD_BANK_TRANSFER);
        $cashRows = $verifiedRows->where('payment_method', Payment::METHOD_CASH);

        $totalTransferRevenue = (int) $transferRows->sum('amount');
        $transferCount = $transferRows->count();

        $totalCashRevenue = (int) $cashRows->sum('amount');
        $cashCount = $cashRows->count();

        $byMethod = collect([
            [
                'method' => Payment::METHOD_BANK_TRANSFER,
                'label' => 'Transfer Bank',
                'count' => $transferCount,
                'total_amount' => $totalTransferRevenue,
                'share_percentage' => $totalRevenue > 0 ? round(($totalTransferRevenue / $totalRevenue) * 100, 1) : 0.0,
            ],
            [
                'method' => Payment::METHOD_CASH,
                'label' => 'Bayar di Tempat (Kasir)',
                'count' => $cashCount,
                'total_amount' => $totalCashRevenue,
                'share_percentage' => $totalRevenue > 0 ? round(($totalCashRevenue / $totalRevenue) * 100, 1) : 0.0,
            ],
        ]);

        $byType = collect([
            Payment::TYPE_DP => 'DP',
            Payment::TYPE_FULL => 'Pembayaran Penuh',
            Payment::TYPE_REMAINING => 'Pelunasan Sisa DP',
        ])->map(function (string $label, string $typeKey) use ($verifiedRows): array {
            $subset = $verifiedRows->where('payment_type', $typeKey);

            return [
                'type' => $typeKey,
                'label' => $label,
                'count' => $subset->count(),
                'total_amount' => (int) $subset->sum('amount'),
            ];
        })->values();

        $dailyBreakdown = $verifiedRows
            ->groupBy(function (Payment $payment): string {
                $eventTime = $payment->verified_at ?? $payment->paid_at ?? $payment->created_at;

                return $eventTime
                    ? $eventTime->copy()->timezone(Booking::TIMEZONE)->toDateString()
                    : 'unknown';
            })
            ->reject(fn ($group, string $dateKey): bool => $dateKey === 'unknown')
            ->map(function (Collection $group, string $dateKey): array {
                $dateObj = Carbon::createFromFormat('Y-m-d', $dateKey, Booking::TIMEZONE);

                return [
                    'date' => $dateKey,
                    'date_label' => $dateObj->locale('id')->translatedFormat('l, d M Y'),
                    'transactions_count' => $group->count(),
                    'transfer_amount' => (int) $group->where('payment_method', Payment::METHOD_BANK_TRANSFER)->sum('amount'),
                    'cash_amount' => (int) $group->where('payment_method', Payment::METHOD_CASH)->sum('amount'),
                    'total_amount' => (int) $group->sum('amount'),
                ];
            })
            ->sortKeysDesc()
            ->values();

        $verifiedPayments = (clone $baseQuery)
            ->with([
                'booking:id,booking_code,court_id,start_at,end_at',
                'booking.court:id,name',
                'user:id,name,phone',
                'verifiedBy:id,name',
            ])
            ->orderByRaw('COALESCE(verified_at, paid_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return [
            'total_revenue' => $totalRevenue,
            'total_transfer_revenue' => $totalTransferRevenue,
            'transfer_count' => $transferCount,
            'total_cash_revenue' => $totalCashRevenue,
            'cash_count' => $cashCount,
            'verified_transactions_count' => $verifiedTransactionsCount,
            'by_method' => $byMethod,
            'by_type' => $byType,
            'daily_breakdown' => $dailyBreakdown,
            'verified_payments' => $verifiedPayments,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveJakartaDateRange(string $dateFrom, string $dateTo): array
    {
        $start = $dateFrom !== ''
            ? Carbon::createFromFormat('Y-m-d', $dateFrom, Booking::TIMEZONE)->startOfDay()
            : Carbon::createFromFormat('Y-m-d', $dateTo, Booking::TIMEZONE)->startOfDay();

        $end = $dateTo !== ''
            ? Carbon::createFromFormat('Y-m-d', $dateTo, Booking::TIMEZONE)->endOfDay()
            : Carbon::createFromFormat('Y-m-d', $dateFrom, Booking::TIMEZONE)->endOfDay();

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }

    private function applyPaymentEventDateFilter(Builder $query, Carbon $start, Carbon $end, bool $includeRejectedAt): void
    {
        $query->where(function (Builder $dateQuery) use ($start, $end, $includeRejectedAt): void {
            $dateQuery->whereBetween('verified_at', [$start, $end]);

            if ($includeRejectedAt) {
                $dateQuery->orWhere(function (Builder $q) use ($start, $end): void {
                    $q->whereNull('verified_at')->whereBetween('rejected_at', [$start, $end]);
                });
            }

            $dateQuery->orWhere(function (Builder $q) use ($start, $end, $includeRejectedAt): void {
                $q->whereNull('verified_at');
                if ($includeRejectedAt) {
                    $q->whereNull('rejected_at');
                }
                $q->whereBetween('paid_at', [$start, $end]);
            });

            $dateQuery->orWhere(function (Builder $q) use ($start, $end, $includeRejectedAt): void {
                $q->whereNull('verified_at');
                if ($includeRejectedAt) {
                    $q->whereNull('rejected_at');
                }
                $q->whereNull('paid_at')->whereBetween('created_at', [$start, $end]);
            });
        });
    }
}
