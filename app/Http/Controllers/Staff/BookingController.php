<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Services\BookingExpirationService;
use App\Services\StaffBookingService;
use App\Services\StaffPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingExpirationService $expirationService,
        private readonly StaffBookingService $staffBookingService,
        private readonly StaffPaymentService $staffPaymentService
    ) {
    }

    public function index(Request $request): View
    {
        $this->expirationService->expireOverdue();

        $statusOptions = [
            'all' => 'Semua Status',
            Booking::STATUS_PENDING_PAYMENT => Booking::labelForStatus(Booking::STATUS_PENDING_PAYMENT),
            Booking::STATUS_PENDING_CONFIRMATION => Booking::labelForStatus(Booking::STATUS_PENDING_CONFIRMATION),
            Booking::STATUS_DP_PAID => Booking::labelForStatus(Booking::STATUS_DP_PAID),
            Booking::STATUS_CONFIRMED => Booking::labelForStatus(Booking::STATUS_CONFIRMED),
            Booking::STATUS_CANCELLATION_REQUESTED => Booking::labelForStatus(Booking::STATUS_CANCELLATION_REQUESTED),
            Booking::STATUS_CANCELLED => Booking::labelForStatus(Booking::STATUS_CANCELLED),
            Booking::STATUS_REJECTED => Booking::labelForStatus(Booking::STATUS_REJECTED),
            Booking::STATUS_EXPIRED => Booking::labelForStatus(Booking::STATUS_EXPIRED),
            Booking::STATUS_COMPLETED => Booking::labelForStatus(Booking::STATUS_COMPLETED),
        ];

        $search = trim((string) $request->query('search', ''));
        $rawDate = (string) $request->query('date', '');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) ? $rawDate : '';
        $courtId = $request->filled('court_id') && ctype_digit((string) $request->query('court_id'))
            ? (int) $request->query('court_id')
            : null;
        $rawStatus = (string) $request->query('status', 'all');
        $status = array_key_exists($rawStatus, $statusOptions) ? $rawStatus : 'all';

        $bookingsQuery = Booking::query()
            ->with([
                'user:id,name,phone',
                'court:id,name',
            ]);

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $bookingsQuery->where(function ($query) use ($escaped): void {
                $query->where('booking_code', 'like', '%'.$escaped.'%')
                    ->orWhereHas('user', function ($userQuery) use ($escaped): void {
                        $userQuery->where('name', 'like', '%'.$escaped.'%');
                    });
            });
        }

        if ($date !== '') {
            $targetDate = Carbon::createFromFormat('Y-m-d', $date, Booking::TIMEZONE);
            $bookingsQuery->whereBetween('start_at', [
                $targetDate->copy()->startOfDay(),
                $targetDate->copy()->endOfDay(),
            ]);
        }

        if ($courtId !== null) {
            $bookingsQuery->where('court_id', $courtId);
        }

        if ($status !== 'all') {
            $bookingsQuery->where('status', $status);
        }

        $bookings = $bookingsQuery
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $courts = Court::query()
            ->orderBy('name')
            ->get(['id', 'name', 'status']);

        return view('staff.bookings.index', [
            'bookings' => $bookings,
            'courts' => $courts,
            'statusOptions' => $statusOptions,
            'filters' => [
                'search' => $search,
                'date' => $date,
                'court_id' => $courtId,
                'status' => $status,
            ],
        ]);
    }

    public function show(Booking $booking): View
    {
        $this->expirationService->expireSingleBooking($booking);

        $booking->load([
            'user:id,name,phone,email',
            'court:id,name,status,price_per_hour',
            'payments' => fn ($query) => $query
                ->with('verifiedBy:id,name')
                ->latest('created_at')
                ->latest('id'),
            'statusHistories' => fn ($query) => $query
                ->with('changedBy:id,name,role'),
        ]);

        $eligibility = $this->staffBookingService->getActionEligibility($booking);
        $cashEligibility = $this->staffPaymentService->getCashRecordingEligibility($booking);

        return view('staff.bookings.show', [
            'booking' => $booking,
            'eligibility' => $eligibility,
            'cashEligibility' => $cashEligibility,
        ]);
    }

    public function schedule(Request $request): View
    {
        $this->expirationService->expireOverdue();

        $now = Carbon::now(Booking::TIMEZONE);
        $rawDate = (string) $request->query('date', $now->toDateString());
        $selectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)
            ? $rawDate
            : $now->toDateString();

        $dateCarbon = Carbon::createFromFormat('Y-m-d', $selectedDate, Booking::TIMEZONE);
        $dayStart = $dateCarbon->copy()->startOfDay();
        $dayEnd = $dateCarbon->copy()->endOfDay();

        $courts = Court::query()
            ->orderBy('name')
            ->get(['id', 'name', 'status', 'price_per_hour']);

        $bookingsByCourt = Booking::query()
            ->with(['user:id,name,phone', 'court:id,name'])
            ->whereBetween('start_at', [$dayStart, $dayEnd])
            ->orderBy('start_at')
            ->orderBy('id')
            ->get()
            ->groupBy('court_id');

        $totalBookingsOnDate = $bookingsByCourt->sum(fn ($group) => $group->count());

        return view('staff.bookings.schedule', [
            'selectedDate' => $selectedDate,
            'selectedDateLabel' => $dateCarbon->copy()->locale('id')->translatedFormat('l, d F Y'),
            'courts' => $courts,
            'bookingsByCourt' => $bookingsByCourt,
            'totalBookingsOnDate' => $totalBookingsOnDate,
        ]);
    }

    public function confirm(Request $request, Booking $booking): RedirectResponse
    {
        $updated = $this->staffBookingService->confirm($booking, $request->user());

        return redirect()
            ->route('staff.bookings.show', $updated)
            ->with('success', 'Booking berhasil dikonfirmasi dengan status '.Booking::labelForStatus((string) $updated->status).'.');
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validateWithBag(
            'rejectBooking',
            [
                'reason' => ['required', 'string', 'min:5', 'max:500'],
            ],
            [
                'reason.required' => 'Alasan penolakan booking wajib diisi.',
                'reason.string' => 'Alasan penolakan harus berupa teks yang valid.',
                'reason.min' => 'Alasan penolakan minimal 5 karakter.',
                'reason.max' => 'Alasan penolakan maksimal 500 karakter.',
            ]
        );

        $reason = trim($validated['reason']);
        if (Str::length($reason) < 5) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penolakan minimal 5 karakter yang jelas.',
            ])->errorBag('rejectBooking');
        }

        $this->staffBookingService->reject($booking, $request->user(), $reason);

        return redirect()
            ->route('staff.bookings.show', $booking)
            ->with('success', 'Booking berhasil ditolak dan tercatat dalam riwayat status.');
    }

    public function approveCancellation(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validateWithBag(
            'approveCancellation',
            [
                'notes' => ['nullable', 'string', 'max:500'],
            ],
            [
                'notes.max' => 'Catatan persetujuan maksimal 500 karakter.',
            ]
        );

        $this->staffBookingService->approveCancellation(
            $booking,
            $request->user(),
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('staff.bookings.show', $booking)
            ->with('success', 'Permintaan pembatalan disetujui. Status booking berubah menjadi Dibatalkan.');
    }

    public function rejectCancellation(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validateWithBag(
            'rejectCancellation',
            [
                'reason' => ['required', 'string', 'min:5', 'max:500'],
            ],
            [
                'reason.required' => 'Alasan penolakan pembatalan wajib diisi.',
                'reason.string' => 'Alasan penolakan pembatalan harus berupa teks yang valid.',
                'reason.min' => 'Alasan penolakan pembatalan minimal 5 karakter.',
                'reason.max' => 'Alasan penolakan pembatalan maksimal 500 karakter.',
            ]
        );

        $reason = trim($validated['reason']);
        if (Str::length($reason) < 5) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penolakan pembatalan minimal 5 karakter yang jelas.',
            ])->errorBag('rejectCancellation');
        }

        $updated = $this->staffBookingService->rejectCancellation($booking, $request->user(), $reason);

        return redirect()
            ->route('staff.bookings.show', $updated)
            ->with('success', 'Permintaan pembatalan ditolak. Status booking dikembalikan ke '.Booking::labelForStatus((string) $updated->status).'.');
    }

    public function showPaymentProof(Request $request, Payment $payment): StreamedResponse
    {
        abort_unless($request->user()?->isStaff(), 403);

        if (! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($payment->proof_path, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
