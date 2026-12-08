<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingExpirationService;
use App\Services\StaffPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly BookingExpirationService $expirationService,
        private readonly StaffPaymentService $staffPaymentService
    ) {
    }

    public function index(Request $request): View
    {
        $this->expirationService->expireOverdue();

        $statusTabs = [
            Payment::STATUS_PENDING_VERIFICATION => 'Verifikasi Transfer',
            Payment::STATUS_AWAITING_CASH => 'Menunggu Bayar Tunai',
            Payment::STATUS_VERIFIED => 'Terverifikasi',
            Payment::STATUS_REJECTED => 'Ditolak',
            'all' => 'Semua Pembayaran',
        ];

        $methodOptions = [
            'all' => 'Semua Metode',
            Payment::METHOD_BANK_TRANSFER => 'Transfer Bank',
            Payment::METHOD_CASH => 'Bayar di Tempat (Kasir)',
        ];

        $typeOptions = [
            'all' => 'Semua Jenis',
            Payment::TYPE_DP => 'DP',
            Payment::TYPE_FULL => 'Pembayaran Penuh',
            Payment::TYPE_REMAINING => 'Pelunasan Sisa DP',
        ];

        $rawStatus = (string) $request->query('status', Payment::STATUS_PENDING_VERIFICATION);
        $status = array_key_exists($rawStatus, $statusTabs)
            ? $rawStatus
            : Payment::STATUS_PENDING_VERIFICATION;

        $rawMethod = (string) $request->query('payment_method', 'all');
        $paymentMethod = array_key_exists($rawMethod, $methodOptions) ? $rawMethod : 'all';

        $rawType = (string) $request->query('payment_type', 'all');
        $paymentType = array_key_exists($rawType, $typeOptions) ? $rawType : 'all';

        $search = trim((string) $request->query('search', ''));

        $rawDateFrom = (string) $request->query('date_from', '');
        $dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDateFrom) ? $rawDateFrom : '';

        $rawDateTo = (string) $request->query('date_to', '');
        $dateTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDateTo) ? $rawDateTo : '';

        $paymentsQuery = Payment::query()
            ->with([
                'booking.court:id,name',
                'user:id,name,phone',
                'verifiedBy:id,name',
            ]);

        if ($status === Payment::STATUS_PENDING_VERIFICATION) {
            // Antrean verifikasi transfer tidak boleh mencampur pembayaran menunggu tunai.
            $paymentsQuery
                ->where('status', Payment::STATUS_PENDING_VERIFICATION)
                ->where('payment_method', Payment::METHOD_BANK_TRANSFER);
        } elseif ($status !== 'all') {
            $paymentsQuery->where('status', $status);
        }

        if ($paymentMethod !== 'all') {
            $paymentsQuery->where('payment_method', $paymentMethod);
        }

        if ($paymentType !== 'all') {
            $paymentsQuery->where('payment_type', $paymentType);
        }

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $paymentsQuery->where(function ($query) use ($escaped): void {
                $query->where('payment_code', 'like', '%'.$escaped.'%')
                    ->orWhereHas('booking', function ($bookingQuery) use ($escaped): void {
                        $bookingQuery->where('booking_code', 'like', '%'.$escaped.'%');
                    })
                    ->orWhereHas('user', function ($userQuery) use ($escaped): void {
                        $userQuery->where('name', 'like', '%'.$escaped.'%');
                    });
            });
        }

        if ($dateFrom !== '' || $dateTo !== '') {
            $start = $dateFrom !== ''
                ? Carbon::createFromFormat('Y-m-d', $dateFrom, Booking::TIMEZONE)->startOfDay()
                : Carbon::createFromFormat('Y-m-d', $dateTo, Booking::TIMEZONE)->startOfDay();
            $end = $dateTo !== ''
                ? Carbon::createFromFormat('Y-m-d', $dateTo, Booking::TIMEZONE)->endOfDay()
                : Carbon::createFromFormat('Y-m-d', $dateFrom, Booking::TIMEZONE)->endOfDay();

            if ($start->greaterThan($end)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }

            $paymentsQuery->where(function ($query) use ($start, $end): void {
                $query->whereBetween('verified_at', [$start, $end])
                    ->orWhere(function ($q) use ($start, $end): void {
                        $q->whereNull('verified_at')->whereBetween('paid_at', [$start, $end]);
                    })
                    ->orWhere(function ($q) use ($start, $end): void {
                        $q->whereNull('verified_at')->whereNull('paid_at')->whereBetween('created_at', [$start, $end]);
                    });
            });
        }

        $payments = $paymentsQuery
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $tabCounts = [
            Payment::STATUS_PENDING_VERIFICATION => Payment::query()
                ->where('status', Payment::STATUS_PENDING_VERIFICATION)
                ->where('payment_method', Payment::METHOD_BANK_TRANSFER)
                ->count(),
            Payment::STATUS_AWAITING_CASH => Payment::query()
                ->where('status', Payment::STATUS_AWAITING_CASH)
                ->count(),
            Payment::STATUS_VERIFIED => Payment::query()
                ->where('status', Payment::STATUS_VERIFIED)
                ->count(),
            Payment::STATUS_REJECTED => Payment::query()
                ->where('status', Payment::STATUS_REJECTED)
                ->count(),
            'all' => Payment::query()->count(),
        ];

        $cashEligibleBookings = Booking::query()
            ->with([
                'user:id,name,phone',
                'court:id,name',
                'payments:id,booking_id,payment_type,payment_method,amount,status,payment_code',
            ])
            ->whereIn('status', [
                Booking::STATUS_PENDING_PAYMENT,
                Booking::STATUS_DP_PAID,
            ])
            ->where('remaining_amount', '>', 0)
            ->whereDoesntHave('payments', function ($query): void {
                $query->whereIn('status', Payment::ACTIVE_STATUSES);
            })
            ->latest('created_at')
            ->limit(50)
            ->get()
            ->map(function (Booking $booking): array {
                $eligibility = $this->staffPaymentService->getCashRecordingEligibility($booking);

                return [
                    'booking' => $booking,
                    'eligibility' => $eligibility,
                ];
            })
            ->filter(fn (array $item): bool => $item['eligibility']['eligible'])
            ->values();

        return view('staff.payments.index', [
            'payments' => $payments,
            'statusTabs' => $statusTabs,
            'tabCounts' => $tabCounts,
            'methodOptions' => $methodOptions,
            'typeOptions' => $typeOptions,
            'cashEligibleBookings' => $cashEligibleBookings,
            'filters' => [
                'status' => $status,
                'payment_method' => $paymentMethod,
                'payment_type' => $paymentType,
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function show(Payment $payment): View
    {
        if ($payment->booking) {
            $this->expirationService->expireSingleBooking($payment->booking);
        }

        $payment->load([
            'booking.court:id,name,status,price_per_hour',
            'booking.user:id,name,phone,email',
            'booking.payments' => fn ($query) => $query
                ->with('verifiedBy:id,name')
                ->latest('created_at')
                ->latest('id'),
            'user:id,name,phone,email',
            'verifiedBy:id,name,role',
            'bankAccount:id,bank_name,account_holder,account_number',
        ]);

        $bookingBlocked = $payment->booking !== null && in_array($payment->booking->status, [
            Booking::STATUS_CANCELLED,
            Booking::STATUS_EXPIRED,
            Booking::STATUS_REJECTED,
            Booking::STATUS_COMPLETED,
            Booking::STATUS_CANCELLATION_REQUESTED,
        ], true);

        $isPendingTransfer = $payment->payment_method === Payment::METHOD_BANK_TRANSFER
            && $payment->status === Payment::STATUS_PENDING_VERIFICATION;

        $isAwaitingCash = $payment->payment_method === Payment::METHOD_CASH
            && $payment->status === Payment::STATUS_AWAITING_CASH;

        return view('staff.payments.show', [
            'payment' => $payment,
            'bookingBlocked' => $bookingBlocked,
            'canVerifyTransfer' => $isPendingTransfer && ! $bookingBlocked,
            'canRejectTransfer' => $isPendingTransfer,
            'canConfirmCash' => $isAwaitingCash && ! $bookingBlocked,
        ]);
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $verified = $this->staffPaymentService->verifyTransfer($payment, $request->user());

        $message = 'Pembayaran transfer '.$verified->payment_code.' berhasil diverifikasi (Rp '.number_format((int) $verified->amount, 0, ',', '.').').';

        return $this->redirectAfterAction($request, $verified, $message);
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validateWithBag(
            'rejectTransfer',
            [
                'reason' => ['required', 'string', 'min:5', 'max:500'],
            ],
            [
                'reason.required' => 'Alasan penolakan pembayaran wajib diisi.',
                'reason.string' => 'Alasan penolakan harus berupa teks yang valid.',
                'reason.min' => 'Alasan penolakan minimal 5 karakter.',
                'reason.max' => 'Alasan penolakan maksimal 500 karakter.',
            ]
        );

        $reason = trim($validated['reason']);
        if (Str::length($reason) < 5) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penolakan minimal 5 karakter yang jelas.',
            ])->errorBag('rejectTransfer');
        }

        $rejected = $this->staffPaymentService->rejectTransfer($payment, $request->user(), $reason, 'rejectTransfer');

        $message = 'Bukti transfer '.$rejected->payment_code.' ditolak dan alasan penolakan telah disimpan.';

        return $this->redirectAfterAction($request, $rejected, $message);
    }

    public function storeCash(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag(
            'recordCashPayment',
            [
                'booking_id' => ['required', 'integer', 'exists:bookings,id'],
                'payment_type' => ['required', 'string', 'in:dp,full,remaining'],
                'notes' => ['nullable', 'string', 'max:500'],
            ],
            [
                'booking_id.required' => 'Booking tujuan wajib dipilih.',
                'booking_id.integer' => 'Booking tujuan tidak valid.',
                'booking_id.exists' => 'Data booking tidak ditemukan.',
                'payment_type.required' => 'Jenis pembayaran tunai wajib dipilih.',
                'payment_type.in' => 'Jenis pembayaran tunai tidak valid.',
                'notes.max' => 'Catatan pembayaran maksimal 500 karakter.',
            ]
        );

        $payment = $this->staffPaymentService->recordCashPayment(
            (int) $validated['booking_id'],
            (string) $validated['payment_type'],
            $request->user(),
            $validated['notes'] ?? null,
            'recordCashPayment'
        );

        $message = 'Pembayaran tunai '.$payment->payment_code.' ('.$payment->typeLabel().') sebesar Rp '.number_format((int) $payment->amount, 0, ',', '.').' berhasil dicatat dan diverifikasi.';

        return $this->redirectAfterAction($request, $payment, $message);
    }

    public function confirmCash(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validateWithBag(
            'confirmCashPayment',
            [
                'notes' => ['nullable', 'string', 'max:500'],
            ],
            [
                'notes.max' => 'Catatan konfirmasi maksimal 500 karakter.',
            ]
        );

        $confirmed = $this->staffPaymentService->confirmAwaitingCash(
            $payment,
            $request->user(),
            $validated['notes'] ?? null
        );

        $message = 'Pembayaran tunai di tempat '.$confirmed->payment_code.' sebesar Rp '.number_format((int) $confirmed->amount, 0, ',', '.').' berhasil dikonfirmasi.';

        return $this->redirectAfterAction($request, $confirmed, $message);
    }

    private function redirectAfterAction(Request $request, Payment $payment, string $message): RedirectResponse
    {
        if ($request->input('redirect_to') === 'booking') {
            return redirect()
                ->route('staff.bookings.show', $payment->booking_id)
                ->with('success', $message);
        }

        return redirect()
            ->route('staff.payments.show', $payment)
            ->with('success', $message);
    }
}
