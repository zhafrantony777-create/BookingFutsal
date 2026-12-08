<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\BookingExpirationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly BookingExpirationService $expirationService
    ) {
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $this->expirationService->expireOverdue(userId: $user->id);

        $courtsRouteName = $this->resolveFirstAvailableRoute([
            'customer.courts.index',
            'courts.index',
        ]);

        $bookingDetailRouteName = $this->resolveFirstAvailableRoute([
            'customer.bookings.show',
            'bookings.show',
        ]);

        $bookingsIndexRouteName = $this->resolveFirstAvailableRoute([
            'customer.bookings.index',
        ]);

        $hasBookingsTable = Schema::hasTable('bookings');
        $hasCourtsTable = Schema::hasTable('courts');

        return view('customer.dashboard', [
            'user' => $user,
            'courtsUrl' => $courtsRouteName ? route($courtsRouteName) : '#lapangan-tersedia',
            'hasCourtsRoute' => $courtsRouteName !== null,
            'bookingsIndexUrl' => $bookingsIndexRouteName ? route($bookingsIndexRouteName) : null,
            'bookingDetailRouteName' => $bookingDetailRouteName,
            'hasBookingsDataSource' => $hasBookingsTable,
            'summary' => $this->getCustomerBookingSummary($user, $hasBookingsTable),
            'upcomingBookings' => $this->getUpcomingBookings($user, $hasBookingsTable),
            'availableCourts' => $this->getAvailableCourts($hasCourtsTable),
        ]);
    }

    /**
     * @param  list<string>  $candidates
     */
    private function resolveFirstAvailableRoute(array $candidates): ?string
    {
        foreach ($candidates as $routeName) {
            if (Route::has($routeName)) {
                return $routeName;
            }
        }

        return null;
    }

    /**
     * @return array{
     *     active_orders: int,
     *     pending_payment: int,
     *     pending_confirmation: int,
     *     total_orders: int
     * }
     */
    private function getCustomerBookingSummary(User $user, bool $hasBookingsTable): array
    {
        $default = [
            'active_orders' => 0,
            'pending_payment' => 0,
            'pending_confirmation' => 0,
            'total_orders' => 0,
        ];

        if (! $hasBookingsTable || ! Schema::hasColumn('bookings', 'user_id')) {
            return $default;
        }

        $baseQuery = $this->customerBookingsQuery($user);
        $totalOrders = (clone $baseQuery)->count();

        if (! Schema::hasColumn('bookings', 'status')) {
            return [
                ...$default,
                'total_orders' => $totalOrders,
            ];
        }

        $pendingPaymentStatuses = ['pending_payment', 'waiting_payment', 'unpaid', 'pending'];
        $pendingConfirmationStatuses = ['pending_confirmation', 'waiting_confirmation', 'waiting_verification', 'verifying'];
        $inactiveStatuses = ['cancelled', 'canceled', 'rejected', 'completed', 'finished', 'expired'];

        return [
            'active_orders' => (clone $baseQuery)->whereNotIn('status', $inactiveStatuses)->count(),
            'pending_payment' => (clone $baseQuery)->whereIn('status', $pendingPaymentStatuses)->count(),
            'pending_confirmation' => (clone $baseQuery)->whereIn('status', $pendingConfirmationStatuses)->count(),
            'total_orders' => $totalOrders,
        ];
    }

    private function getUpcomingBookings(User $user, bool $hasBookingsTable): Collection
    {
        if (! $hasBookingsTable || ! Schema::hasColumn('bookings', 'user_id')) {
            return collect();
        }

        $query = $this->customerBookingsQuery($user);

        if (Schema::hasColumn('bookings', 'status')) {
            $query->whereNotIn('status', ['cancelled', 'canceled', 'rejected', 'completed', 'finished', 'expired']);
        }

        if (Schema::hasColumn('bookings', 'start_at') && Schema::hasColumn('bookings', 'end_at')) {
            $now = Carbon::now('Asia/Jakarta');

            $records = $query
                ->where('end_at', '>', $now)
                ->orderBy('start_at')
                ->limit(3)
                ->get();

            $courtNames = $this->resolveCourtNamesMap($records);

            return $records->map(function (object|array $booking) use ($courtNames): array {
                $id = data_get($booking, 'id');
                $courtId = data_get($booking, 'court_id');

                $courtName = data_get($booking, 'court.name')
                    ?? data_get($booking, 'court_name')
                    ?? ($courtId !== null ? ($courtNames[$courtId] ?? null) : null)
                    ?? '-';

                $startAt = data_get($booking, 'start_at');
                $endAt = data_get($booking, 'end_at');

                $startCarbon = $startAt ? Carbon::parse($startAt, 'Asia/Jakarta') : null;
                $endCarbon = $endAt ? Carbon::parse($endAt, 'Asia/Jakarta') : null;

                $formattedDate = $startCarbon ? $startCarbon->locale('id')->translatedFormat('d M Y') : '-';
                $timeLabel = ($startCarbon && $endCarbon)
                    ? $startCarbon->format('H.i').' - '.$endCarbon->format('H.i')
                    : '-';

                $totalPrice = data_get($booking, 'total_price')
                    ?? data_get($booking, 'total_amount')
                    ?? data_get($booking, 'price');

                $status = (string) (data_get($booking, 'status') ?? 'pending_confirmation');

                return [
                    'id' => $id,
                    'booking_code' => data_get($booking, 'booking_code') ?? data_get($booking, 'code') ?? ($id ? '#'.$id : '-'),
                    'court_name' => $courtName,
                    'date_label' => $formattedDate,
                    'time_label' => $timeLabel,
                    'total_price' => is_numeric($totalPrice) ? (float) $totalPrice : null,
                    'status' => $status,
                    'status_label' => $this->formatStatusLabel($status),
                    'status_badge_class' => $this->resolveStatusBadgeClass($status),
                ];
            });
        }

        $dateColumn = $this->firstExistingColumn('bookings', ['booking_date', 'play_date', 'date']);
        $startTimeColumn = $this->firstExistingColumn('bookings', ['start_time', 'jam_mulai']);
        $endTimeColumn = $this->firstExistingColumn('bookings', ['end_time', 'jam_selesai']);

        if ($dateColumn !== null) {
            $query->whereDate($dateColumn, '>=', Carbon::today('Asia/Jakarta')->toDateString())
                ->orderBy($dateColumn);
        }

        if ($startTimeColumn !== null) {
            $query->orderBy($startTimeColumn);
        }

        if ($dateColumn === null && Schema::hasColumn('bookings', 'created_at')) {
            $query->latest('created_at');
        }

        $records = $query->limit(3)->get();

        $courtNames = $this->resolveCourtNamesMap($records);

        return $records->map(function (object|array $booking) use ($dateColumn, $startTimeColumn, $endTimeColumn, $courtNames): array {
            $id = data_get($booking, 'id');
            $courtId = data_get($booking, 'court_id');

            $courtName = data_get($booking, 'court.name')
                ?? data_get($booking, 'court_name')
                ?? ($courtId !== null ? ($courtNames[$courtId] ?? null) : null)
                ?? '-';

            $rawDate = $dateColumn !== null ? data_get($booking, $dateColumn) : null;
            $formattedDate = $rawDate ? Carbon::parse($rawDate)->translatedFormat('d M Y') : '-';

            $startTime = $startTimeColumn !== null ? data_get($booking, $startTimeColumn) : null;
            $endTime = $endTimeColumn !== null ? data_get($booking, $endTimeColumn) : null;

            $timeLabel = '-';
            if ($startTime && $endTime) {
                $timeLabel = substr((string) $startTime, 0, 5).' - '.substr((string) $endTime, 0, 5);
            } elseif ($startTime) {
                $timeLabel = substr((string) $startTime, 0, 5);
            }

            $totalPrice = data_get($booking, 'total_price')
                ?? data_get($booking, 'total_amount')
                ?? data_get($booking, 'price');

            $status = (string) (data_get($booking, 'status') ?? 'pending');

            return [
                'id' => $id,
                'booking_code' => data_get($booking, 'booking_code') ?? data_get($booking, 'code') ?? ($id ? '#'.$id : '-'),
                'court_name' => $courtName,
                'date_label' => $formattedDate,
                'time_label' => $timeLabel,
                'total_price' => is_numeric($totalPrice) ? (float) $totalPrice : null,
                'status' => $status,
                'status_label' => $this->formatStatusLabel($status),
                'status_badge_class' => $this->resolveStatusBadgeClass($status),
            ];
        });
    }

    private function getAvailableCourts(bool $hasCourtsTable): Collection
    {
        if (! $hasCourtsTable) {
            return collect();
        }

        $courtModelClass = 'App\\Models\\Court';
        $query = class_exists($courtModelClass)
            ? $courtModelClass::query()
            : DB::table('courts');

        if (Schema::hasColumn('courts', 'is_active')) {
            $query->where('is_active', true);
        } elseif (Schema::hasColumn('courts', 'status')) {
            $query->whereIn('status', ['active', 'available', 'tersedia']);
        }

        if (Schema::hasColumn('courts', 'name')) {
            $query->orderBy('name');
        }

        return $query->limit(3)->get()->map(function (object|array $court): array {
            $photoPath = data_get($court, 'photo')
                ?? data_get($court, 'image')
                ?? data_get($court, 'photo_path')
                ?? data_get($court, 'thumbnail');

            $photoUrl = null;
            if (is_string($photoPath) && $photoPath !== '') {
                $photoUrl = str_starts_with($photoPath, 'http://') || str_starts_with($photoPath, 'https://') || str_starts_with($photoPath, '/')
                    ? $photoPath
                    : Storage::url($photoPath);
            }

            $price = data_get($court, 'price_per_hour')
                ?? data_get($court, 'hourly_price')
                ?? data_get($court, 'price');

            $isActive = data_get($court, 'is_active');
            $rawStatus = data_get($court, 'status');

            if ($rawStatus !== null) {
                $statusLabel = $this->formatCourtStatusLabel((string) $rawStatus);
            } elseif ($isActive !== null) {
                $statusLabel = $isActive ? 'Tersedia' : 'Tidak Aktif';
            } else {
                $statusLabel = 'Tersedia';
            }

            return [
                'id' => data_get($court, 'id'),
                'name' => (string) (data_get($court, 'name') ?? 'Lapangan'),
                'photo_url' => $photoUrl,
                'price_per_hour' => is_numeric($price) ? (float) $price : null,
                'status_label' => $statusLabel,
            ];
        });
    }

    private function customerBookingsQuery(User $user)
    {
        if (method_exists($user, 'bookings')) {
            $relation = $user->bookings();

            if (Schema::hasTable('courts') && method_exists($relation->getRelated(), 'court')) {
                $relation->with('court');
            }

            return $relation;
        }

        $bookingModelClass = 'App\\Models\\Booking';
        if (class_exists($bookingModelClass)) {
            $query = $bookingModelClass::query()->where('user_id', $user->id);

            if (Schema::hasTable('courts') && method_exists($bookingModelClass, 'court')) {
                $query->with('court');
            }

            return $query;
        }

        return DB::table('bookings')->where('user_id', $user->id);
    }

    /**
     * @param  list<string>  $columns
     */
    private function firstExistingColumn(string $table, array $columns): ?string
    {
        foreach ($columns as $column) {
            if (Schema::hasColumn($table, $column)) {
                return $column;
            }
        }

        return null;
    }

    /**
     * @return array<int|string, string>
     */
    private function resolveCourtNamesMap(Collection $bookings): array
    {
        if (! Schema::hasTable('courts') || ! Schema::hasColumn('courts', 'name')) {
            return [];
        }

        $courtIds = $bookings
            ->map(fn ($booking) => data_get($booking, 'court_id'))
            ->filter()
            ->unique()
            ->values();

        if ($courtIds->isEmpty()) {
            return [];
        }

        return DB::table('courts')
            ->whereIn('id', $courtIds)
            ->pluck('name', 'id')
            ->all();
    }

    private function formatStatusLabel(string $status): string
    {
        return match (strtolower($status)) {
            'pending_payment', 'waiting_payment', 'unpaid', 'pending' => 'Menunggu Pembayaran',
            'pending_confirmation', 'waiting_confirmation', 'waiting_verification', 'verifying' => 'Menunggu Konfirmasi',
            'dp_paid' => 'DP Terbayar',
            'confirmed', 'paid', 'active', 'booked' => 'Terkonfirmasi',
            'completed', 'finished' => 'Selesai',
            'cancelled', 'canceled' => 'Dibatalkan',
            'rejected' => 'Ditolak',
            default => ucwords(str_replace('_', ' ', $status)),
        };
    }

    private function resolveStatusBadgeClass(string $status): string
    {
        return match (strtolower($status)) {
            'pending_payment', 'waiting_payment', 'unpaid', 'pending' => 'text-bg-warning',
            'pending_confirmation', 'waiting_confirmation', 'waiting_verification', 'verifying' => 'text-bg-info',
            'dp_paid', 'confirmed', 'paid', 'active', 'booked' => 'text-bg-success',
            'completed', 'finished' => 'text-bg-secondary',
            'cancelled', 'canceled', 'rejected' => 'text-bg-danger',
            default => 'text-bg-secondary',
        };
    }

    private function formatCourtStatusLabel(string $status): string
    {
        return match (strtolower($status)) {
            'active', 'available', 'tersedia' => 'Tersedia',
            'maintenance', 'perbaikan' => 'Perawatan',
            'inactive', 'unavailable' => 'Tidak Tersedia',
            default => ucwords(str_replace('_', ' ', $status)),
        };
    }
}
