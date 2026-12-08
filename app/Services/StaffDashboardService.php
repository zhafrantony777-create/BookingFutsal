<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class StaffDashboardService
{
    /**
     * Status booking yang sah untuk dihitung sebagai lapangan sedang digunakan saat ini.
     * Booking pending_payment, pending_confirmation, cancelled, expired, rejected, dan completed tidak dihitung.
     *
     * @var list<string>
     */
    public const ACTIVE_COURT_USAGE_STATUSES = [
        Booking::STATUS_DP_PAID,
        Booking::STATUS_CONFIRMED,
    ];

    public function __construct(
        private readonly BookingExpirationService $expirationService
    ) {
    }

    /**
     * @return array{
     *     now: Carbon,
     *     todayLabel: string,
     *     summary: array{
     *         today_bookings_count: int,
     *         pending_confirmation_count: int,
     *         pending_verification_payments_count: int,
     *         today_revenue: int,
     *     },
     *     activeCourtsCount: int,
     *     totalActiveCourtsCount: int,
     *     activeCourtBookings: Collection<int, Booking>,
     *     todaySchedule: Collection<int, Booking>,
     *     recentBookings: Collection<int, Booking>,
     *     recentPayments: Collection<int, Payment>,
     * }
     */
    public function getDashboardData(): array
    {
        $this->expirationService->expireOverdue();

        $now = Carbon::now(Booking::TIMEZONE);
        $startOfToday = $now->copy()->startOfDay();
        $endOfToday = $now->copy()->endOfDay();

        $hasBookingsTable = Schema::hasTable('bookings');
        $hasPaymentsTable = Schema::hasTable('payments');
        $hasCourtsTable = Schema::hasTable('courts');

        $todayBookingsCount = 0;
        $pendingConfirmationCount = 0;
        $todaySchedule = collect();
        $activeCourtBookings = collect();
        $recentBookings = collect();

        if ($hasBookingsTable) {
            $todayBookingsCount = Booking::query()
                ->whereBetween('start_at', [$startOfToday, $endOfToday])
                ->count();

            $pendingConfirmationCount = Booking::query()
                ->where('status', Booking::STATUS_PENDING_CONFIRMATION)
                ->count();

            $todaySchedule = Booking::query()
                ->with(['court:id,name', 'user:id,name'])
                ->whereBetween('start_at', [$startOfToday, $endOfToday])
                ->orderBy('start_at')
                ->get();

            $activeCourtBookings = Booking::query()
                ->with(['court:id,name', 'user:id,name'])
                ->whereIn('status', self::ACTIVE_COURT_USAGE_STATUSES)
                ->where('start_at', '<=', $now)
                ->where('end_at', '>', $now)
                ->orderBy('start_at')
                ->get()
                ->unique('court_id')
                ->values();

            $recentBookings = Booking::query()
                ->with(['court:id,name', 'user:id,name'])
                ->latest('created_at')
                ->latest('id')
                ->limit(5)
                ->get();
        }

        $pendingVerificationPaymentsCount = 0;
        $todayRevenue = 0;
        $recentPayments = collect();

        if ($hasPaymentsTable) {
            $pendingVerificationPaymentsCount = Payment::query()
                ->where('payment_method', Payment::METHOD_BANK_TRANSFER)
                ->where('status', Payment::STATUS_PENDING_VERIFICATION)
                ->count();

            $todayRevenue = (int) Payment::query()
                ->where('status', Payment::STATUS_VERIFIED)
                ->whereNotNull('verified_at')
                ->whereBetween('verified_at', [$startOfToday, $endOfToday])
                ->sum('amount');

            $recentPayments = Payment::query()
                ->with(['booking:id,booking_code', 'user:id,name'])
                ->orderByRaw('COALESCE(verified_at, paid_at, created_at) DESC')
                ->latest('id')
                ->limit(5)
                ->get();
        }

        $totalActiveCourtsCount = $hasCourtsTable
            ? Court::query()->where('status', Court::STATUS_ACTIVE)->count()
            : 0;

        return [
            'now' => $now,
            'todayLabel' => $now->copy()->locale('id')->translatedFormat('l, d F Y'),
            'summary' => [
                'today_bookings_count' => $todayBookingsCount,
                'pending_confirmation_count' => $pendingConfirmationCount,
                'pending_verification_payments_count' => $pendingVerificationPaymentsCount,
                'today_revenue' => $todayRevenue,
            ],
            'activeCourtsCount' => $activeCourtBookings->count(),
            'totalActiveCourtsCount' => $totalActiveCourtsCount,
            'activeCourtBookings' => $activeCourtBookings,
            'todaySchedule' => $todaySchedule,
            'recentBookings' => $recentBookings,
            'recentPayments' => $recentPayments,
        ];
    }
}
