<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\BankAccount;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Court;
use App\Models\Payment;
use App\Services\BookingExpirationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public const OPEN_HOUR = 8;
    public const CLOSE_HOUR = 22;

    public function __construct(
        private readonly BookingExpirationService $expirationService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $this->expirationService->expireOverdue(userId: $user->id);

        $filterOptions = [
            'all' => 'Semua',
            Booking::STATUS_PENDING_PAYMENT => 'Menunggu Pembayaran',
            Booking::STATUS_PENDING_CONFIRMATION => 'Menunggu Konfirmasi',
            Booking::STATUS_DP_PAID => 'DP Terbayar',
            Booking::STATUS_CONFIRMED => 'Terkonfirmasi',
            Booking::STATUS_CANCELLATION_REQUESTED => 'Pengajuan Pembatalan',
        ];

        $requestedFilter = (string) $request->query('status', 'all');
        $activeFilter = array_key_exists($requestedFilter, $filterOptions) ? $requestedFilter : 'all';

        $rawCounts = Booking::query()
            ->where('user_id', $user->id)
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $filterCounts = [
            'all' => array_sum(array_map('intval', $rawCounts)),
            Booking::STATUS_PENDING_PAYMENT => (int) ($rawCounts[Booking::STATUS_PENDING_PAYMENT] ?? 0),
            Booking::STATUS_PENDING_CONFIRMATION => (int) ($rawCounts[Booking::STATUS_PENDING_CONFIRMATION] ?? 0),
            Booking::STATUS_DP_PAID => (int) ($rawCounts[Booking::STATUS_DP_PAID] ?? 0),
            Booking::STATUS_CONFIRMED => (int) ($rawCounts[Booking::STATUS_CONFIRMED] ?? 0),
            Booking::STATUS_CANCELLATION_REQUESTED => (int) ($rawCounts[Booking::STATUS_CANCELLATION_REQUESTED] ?? 0),
        ];

        $bookingsQuery = Booking::query()
            ->with([
                'court',
                'payments' => fn ($query) => $query->latest('created_at')->latest('id'),
            ])
            ->where('user_id', $user->id)
            ->whereIn('status', Booking::BLOCKING_STATUSES);

        if ($activeFilter !== 'all') {
            $bookingsQuery->where('status', $activeFilter);
        }

        $bookings = $bookingsQuery
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('customer.bookings.index', [
            'bookings' => $bookings,
            'filterOptions' => $filterOptions,
            'filterCounts' => $filterCounts,
            'activeFilter' => $activeFilter,
        ]);
    }

    public function create(Request $request, ?int $court = null): View|RedirectResponse
    {
        $activeCourts = Court::query()
            ->where('status', Court::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();

        $selectedCourt = null;

        if ($court !== null) {
            $requestedCourt = Court::query()->findOrFail($court);

            if (! $requestedCourt->isActive()) {
                return redirect()
                    ->route('customer.courts.show', $requestedCourt->id)
                    ->with('error', 'Lapangan ini sedang tidak aktif atau dalam perawatan sehingga tidak dapat dipesan.');
            }

            $selectedCourt = $requestedCourt;
        } elseif ($request->old('court_id')) {
            $selectedCourt = $activeCourts->firstWhere('id', (int) $request->old('court_id'));
        }

        if ($selectedCourt === null) {
            $selectedCourt = $activeCourts->first();
        }

        if ($selectedCourt !== null) {
            $this->expirationService->expireOverdue(courtId: $selectedCourt->id);
        }

        $now = Carbon::now(Booking::TIMEZONE);
        $today = $now->toDateString();

        $oldDate = $request->old('booking_date');
        $initialDate = (is_string($oldDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $oldDate) && $oldDate >= $today)
            ? $oldDate
            : $today;

        $initialSlots = $selectedCourt
            ? $this->buildSlotsForDate($selectedCourt, $initialDate)
            : [];

        $oldSlots = is_array($request->old('slots'))
            ? array_values(array_map('strval', $request->old('slots')))
            : [];

        return view('customer.bookings.create', [
            'activeCourts' => $activeCourts,
            'selectedCourt' => $selectedCourt,
            'today' => $today,
            'initialDate' => $initialDate,
            'initialSlots' => $initialSlots,
            'oldSlots' => $oldSlots,
            'currentMonth' => (int) Carbon::createFromFormat('Y-m-d', $initialDate, Booking::TIMEZONE)->format('n'),
            'currentYear' => (int) Carbon::createFromFormat('Y-m-d', $initialDate, Booking::TIMEZONE)->format('Y'),
        ]);
    }

    public function availability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $court = Court::query()->findOrFail($validated['court_id']);

        if (! $court->isActive()) {
            return response()->json([
                'message' => 'Lapangan ini sedang tidak tersedia untuk dipesan.',
            ], 422);
        }

        $this->expirationService->expireOverdue(courtId: $court->id);

        $today = Carbon::now(Booking::TIMEZONE)->toDateString();
        $date = $validated['date'];
        $isPastDate = $date < $today;

        $slots = $isPastDate
            ? $this->buildPastDateSlots()
            : $this->buildSlotsForDate($court, $date);

        $dateLabel = Carbon::createFromFormat('Y-m-d', $date, Booking::TIMEZONE)
            ->locale('id')
            ->translatedFormat('l, d F Y');

        return response()->json([
            'court' => [
                'id' => $court->id,
                'name' => $court->name,
                'price_per_hour' => $court->price_per_hour,
                'status' => $court->status,
            ],
            'date' => $date,
            'date_label' => $dateLabel,
            'is_past_date' => $isPastDate,
            'slots' => $slots,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate(
            [
                'court_id' => ['required', 'integer', 'exists:courts,id'],
                'booking_date' => ['required', 'date_format:Y-m-d'],
                'slots' => ['required', 'array', 'min:1'],
                'slots.*' => ['required', 'string', 'regex:/^(0[89]|1[0-9]|2[01]):00$/'],
                'notes' => ['nullable', 'string', 'max:500'],
            ],
            [
                'court_id.required' => 'Silakan pilih lapangan terlebih dahulu.',
                'court_id.exists' => 'Lapangan yang dipilih tidak ditemukan.',
                'booking_date.required' => 'Silakan pilih tanggal bermain.',
                'booking_date.date_format' => 'Format tanggal bermain tidak valid.',
                'slots.required' => 'Silakan pilih minimal satu slot waktu.',
                'slots.min' => 'Silakan pilih minimal satu slot waktu.',
                'slots.*.regex' => 'Slot waktu yang dipilih tidak valid.',
                'notes.max' => 'Catatan maksimal 500 karakter.',
            ]
        );

        $now = Carbon::now(Booking::TIMEZONE);
        $today = $now->toDateString();
        $bookingDate = $validated['booking_date'];

        if ($bookingDate < $today) {
            throw ValidationException::withMessages([
                'booking_date' => 'Tanggal lampau tidak dapat dipilih.',
            ]);
        }

        $selectedHours = collect($validated['slots'])
            ->map(fn (string $slot): int => (int) substr($slot, 0, 2))
            ->unique()
            ->sort()
            ->values();

        if ($selectedHours->count() !== count($validated['slots'])) {
            throw ValidationException::withMessages([
                'slots' => 'Terdapat duplikasi slot waktu pada pilihan Anda.',
            ]);
        }

        // Validasi bahwa seluruh slot yang dipilih berurutan tanpa jeda
        for ($i = 1; $i < $selectedHours->count(); $i++) {
            if ($selectedHours[$i] !== $selectedHours[$i - 1] + 1) {
                throw ValidationException::withMessages([
                    'slots' => 'Slot waktu harus dipilih secara berurutan tanpa jeda.',
                ]);
            }
        }

        $firstHour = $selectedHours->first();
        $duration = $selectedHours->count();

        if ($firstHour < self::OPEN_HOUR || ($firstHour + $duration) > self::CLOSE_HOUR) {
            throw ValidationException::withMessages([
                'slots' => 'Slot waktu berada di luar jam operasional (08.00–22.00).',
            ]);
        }

        $startAt = Carbon::createFromFormat(
            'Y-m-d H:i:s',
            sprintf('%s %02d:00:00', $bookingDate, $firstHour),
            Booking::TIMEZONE
        );
        $endAt = $startAt->copy()->addHours($duration);

        if ($startAt->lessThanOrEqualTo($now)) {
            throw ValidationException::withMessages([
                'slots' => 'Slot waktu yang sudah lewat tidak dapat dipesan.',
            ]);
        }

        $booking = DB::transaction(function () use ($request, $validated, $startAt, $endAt, $duration, $now): Booking {
            $lockedCourt = Court::query()
                ->whereKey($validated['court_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedCourt->isActive()) {
                throw ValidationException::withMessages([
                    'court_id' => 'Lapangan yang dipilih sedang tidak tersedia untuk dipesan.',
                ]);
            }

            // Pastikan booking pending_payment yang sudah melewati batas waktu pada lapangan ini
            // dilepas secara atomik sebelum pemeriksaan bentrok jadwal.
            $this->expirationService->expireOverdueForCourtInTransaction($lockedCourt->id, $now);

            $hasOverlap = Booking::query()
                ->where('court_id', $lockedCourt->id)
                ->blocking()
                ->overlapping($startAt, $endAt)
                ->lockForUpdate()
                ->exists();

            if ($hasOverlap) {
                throw ValidationException::withMessages([
                    'slots' => 'Slot waktu yang Anda pilih sudah dipesan atau bertabrakan dengan jadwal lain. Silakan pilih slot lain.',
                ]);
            }

            $pricePerHour = (int) $lockedCourt->price_per_hour;
            $totalPrice = $duration * $pricePerHour;

            $dpPercentage = AppSetting::dpPercentage();
            $expiryMinutes = AppSetting::paymentExpiryMinutes();
            $dpAmount = (int) round(($totalPrice * $dpPercentage) / 100);
            $paidAmount = 0;
            $remainingAmount = $totalPrice;
            $paymentExpiresAt = $now->copy()->addMinutes($expiryMinutes);

            $newBooking = new Booking([
                'booking_code' => $this->generateUniqueBookingCode($now),
                'user_id' => $request->user()->id,
                'court_id' => $lockedCourt->id,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'duration' => $duration,
                'price_per_hour' => $pricePerHour,
                'total_price' => $totalPrice,
                'dp_percentage' => $dpPercentage,
                'dp_amount' => $dpAmount,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'payment_expires_at' => $paymentExpiresAt,
                'notes' => isset($validated['notes']) && trim($validated['notes']) !== ''
                    ? trim($validated['notes'])
                    : null,
            ]);

            $newBooking->status = Booking::STATUS_PENDING_PAYMENT;
            $newBooking->save();

            if (Schema::hasTable('booking_status_histories')) {
                BookingStatusHistory::query()->create([
                    'booking_id' => $newBooking->id,
                    'old_status' => null,
                    'new_status' => Booking::STATUS_PENDING_PAYMENT,
                    'changed_by' => $request->user()->id,
                    'reason' => null,
                    'notes' => 'Booking dibuat oleh pelanggan.',
                ]);
            }

            return $newBooking;
        });

        $successMessage = 'Pesanan Anda berhasil dibuat dan sedang menunggu pembayaran sebelum batas waktu berakhir.';

        if ($request->expectsJson()) {
            $request->session()->flash('success', $successMessage);

            return response()->json([
                'message' => $successMessage,
                'redirect_url' => route('customer.bookings.show', $booking),
            ]);
        }

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('success', $successMessage);
    }

    public function show(Request $request, Booking $booking): View
    {
        abort_if($booking->user_id !== $request->user()->id, 403);

        $this->expirationService->expireSingleBooking($booking);

        $booking->load([
            'court',
            'payments' => fn ($query) => $query->latest('created_at')->latest('id'),
        ]);

        $now = Carbon::now(Booking::TIMEZONE);
        $activeBankAccounts = BankAccount::query()->active()->get();

        $activePayment = $booking->payments->first(
            fn (Payment $payment): bool => in_array($payment->status, Payment::ACTIVE_STATUSES, true)
        );

        $latestRejectedPayment = $booking->payments->firstWhere('status', Payment::STATUS_REJECTED);

        $verifiedPaidAmount = $booking->verifiedPaidAmount();
        $remainingAmount = $booking->computedRemainingAmount();

        $canSubmitPayment = in_array($booking->status, [
            Booking::STATUS_PENDING_PAYMENT,
            Booking::STATUS_DP_PAID,
        ], true) && $activePayment === null && $remainingAmount > 0;

        $canRequestCancellation = $booking->canRequestCancellation($now);
        $hasBookingStarted = $booking->start_at !== null && $booking->start_at->lessThanOrEqualTo($now);

        return view('customer.bookings.show', [
            'booking' => $booking,
            'activeBankAccounts' => $activeBankAccounts,
            'activePayment' => $activePayment,
            'latestRejectedPayment' => $latestRejectedPayment,
            'verifiedPaidAmount' => $verifiedPaidAmount,
            'remainingAmount' => $remainingAmount,
            'canSubmitPayment' => $canSubmitPayment,
            'canRequestCancellation' => $canRequestCancellation,
            'hasBookingStarted' => $hasBookingStarted,
            'expiryMinutes' => AppSetting::paymentExpiryMinutes(),
            'serverNowIso' => $now->toIso8601String(),
        ]);
    }

    public function requestCancellation(Request $request, Booking $booking): RedirectResponse
    {
        abort_if($booking->user_id !== $request->user()->id, 403);

        $validated = $request->validate(
            [
                'cancellation_reason' => ['required', 'string', 'min:5', 'max:500'],
            ],
            [
                'cancellation_reason.required' => 'Alasan pembatalan wajib diisi.',
                'cancellation_reason.string' => 'Alasan pembatalan harus berupa teks yang valid.',
                'cancellation_reason.min' => 'Alasan pembatalan minimal 5 karakter.',
                'cancellation_reason.max' => 'Alasan pembatalan maksimal 500 karakter.',
            ]
        );

        $reason = trim($validated['cancellation_reason']);
        if (Str::length($reason) < 5) {
            throw ValidationException::withMessages([
                'cancellation_reason' => 'Alasan pembatalan minimal 5 karakter yang jelas.',
            ]);
        }

        $this->expirationService->expireSingleBooking($booking);

        DB::transaction(function () use ($request, $booking, $reason): void {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($lockedBooking->user_id !== $request->user()->id, 403);

            $now = Carbon::now(Booking::TIMEZONE);

            if ($lockedBooking->status === Booking::STATUS_CANCELLATION_REQUESTED) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Pengajuan pembatalan untuk pesanan ini sudah dikirim dan sedang menunggu konfirmasi Admin atau Kasir.',
                ]);
            }

            if ($lockedBooking->start_at === null || $lockedBooking->start_at->lessThanOrEqualTo($now)) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Pesanan yang sudah dimulai atau selesai tidak dapat diajukan pembatalannya.',
                ]);
            }

            if (! $lockedBooking->canRequestCancellation($now)) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Status pesanan saat ini tidak dapat diajukan pembatalan.',
                ]);
            }

            $previousStatus = $lockedBooking->status;
            $lockedBooking->status = Booking::STATUS_CANCELLATION_REQUESTED;
            $lockedBooking->cancellation_reason = $reason;
            $lockedBooking->cancellation_requested_at = $now;
            $lockedBooking->save();

            if (Schema::hasTable('booking_status_histories')) {
                BookingStatusHistory::query()->create([
                    'booking_id' => $lockedBooking->id,
                    'old_status' => $previousStatus,
                    'new_status' => Booking::STATUS_CANCELLATION_REQUESTED,
                    'changed_by' => $request->user()->id,
                    'reason' => $reason,
                    'notes' => 'Pengajuan pembatalan oleh pelanggan.',
                ]);
            }
        });

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('success', 'Pengajuan pembatalan berhasil dikirim dan sedang menunggu konfirmasi Admin atau Kasir.');
    }

    /**
     * @return list<array{
     *     start: string,
     *     end: string,
     *     label: string,
     *     available: bool,
     *     reason: ?string
     * }>
     */
    private function buildSlotsForDate(Court $court, string $date): array
    {
        $now = Carbon::now(Booking::TIMEZONE);
        $dayStart = Carbon::createFromFormat('Y-m-d H:i:s', sprintf('%s %02d:00:00', $date, self::OPEN_HOUR), Booking::TIMEZONE);
        $dayEnd = Carbon::createFromFormat('Y-m-d H:i:s', sprintf('%s %02d:00:00', $date, self::CLOSE_HOUR), Booking::TIMEZONE);

        $blockingBookings = Booking::query()
            ->where('court_id', $court->id)
            ->blocking()
            ->overlapping($dayStart, $dayEnd)
            ->get(['start_at', 'end_at']);

        $slots = [];

        for ($hour = self::OPEN_HOUR; $hour < self::CLOSE_HOUR; $hour++) {
            $slotStart = Carbon::createFromFormat('Y-m-d H:i:s', sprintf('%s %02d:00:00', $date, $hour), Booking::TIMEZONE);
            $slotEnd = $slotStart->copy()->addHour();

            $isBooked = $blockingBookings->contains(
                fn (Booking $booking): bool => $booking->start_at->lt($slotEnd) && $booking->end_at->gt($slotStart)
            );

            $isPast = $slotStart->lessThanOrEqualTo($now);

            $available = ! $isBooked && ! $isPast;
            $reason = $isBooked ? 'booked' : ($isPast ? 'past' : null);

            $slots[] = [
                'start' => sprintf('%02d:00', $hour),
                'end' => sprintf('%02d:00', $hour + 1),
                'label' => sprintf('%02d.00–%02d.00', $hour, $hour + 1),
                'available' => $available,
                'reason' => $reason,
            ];
        }

        return $slots;
    }

    /**
     * @return list<array{
     *     start: string,
     *     end: string,
     *     label: string,
     *     available: bool,
     *     reason: string
     * }>
     */
    private function buildPastDateSlots(): array
    {
        $slots = [];

        for ($hour = self::OPEN_HOUR; $hour < self::CLOSE_HOUR; $hour++) {
            $slots[] = [
                'start' => sprintf('%02d:00', $hour),
                'end' => sprintf('%02d:00', $hour + 1),
                'label' => sprintf('%02d.00–%02d.00', $hour, $hour + 1),
                'available' => false,
                'reason' => 'past',
            ];
        }

        return $slots;
    }

    private function generateUniqueBookingCode(Carbon $now): string
    {
        do {
            $code = 'BF-'.$now->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Booking::query()->where('booking_code', $code)->exists());

        return $code;
    }
}
