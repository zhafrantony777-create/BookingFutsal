<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Services\StaffReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly StaffReportService $reportService
    ) {
    }

    public function bookings(Request $request): View
    {
        abort_unless($request->user()?->isStaff(), 403);

        $statusOptions = [
            'all' => 'Semua Status',
            Booking::STATUS_PENDING_PAYMENT => Booking::labelForStatus(Booking::STATUS_PENDING_PAYMENT),
            Booking::STATUS_PENDING_CONFIRMATION => Booking::labelForStatus(Booking::STATUS_PENDING_CONFIRMATION),
            Booking::STATUS_DP_PAID => Booking::labelForStatus(Booking::STATUS_DP_PAID),
            Booking::STATUS_CONFIRMED => Booking::labelForStatus(Booking::STATUS_CONFIRMED),
            Booking::STATUS_CANCELLATION_REQUESTED => Booking::labelForStatus(Booking::STATUS_CANCELLATION_REQUESTED),
            Booking::STATUS_COMPLETED => Booking::labelForStatus(Booking::STATUS_COMPLETED),
            Booking::STATUS_CANCELLED => Booking::labelForStatus(Booking::STATUS_CANCELLED),
            Booking::STATUS_REJECTED => Booking::labelForStatus(Booking::STATUS_REJECTED),
            Booking::STATUS_EXPIRED => Booking::labelForStatus(Booking::STATUS_EXPIRED),
        ];

        $dateFrom = $this->sanitizeDate((string) $request->query('date_from', ''));
        $dateTo = $this->sanitizeDate((string) $request->query('date_to', ''));
        $courtId = $request->filled('court_id') && ctype_digit((string) $request->query('court_id'))
            ? (int) $request->query('court_id')
            : null;
        $rawStatus = (string) $request->query('status', 'all');
        $status = array_key_exists($rawStatus, $statusOptions) ? $rawStatus : 'all';

        $filters = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'court_id' => $courtId,
            'status' => $status,
        ];

        $report = $this->reportService->getBookingReport($filters);
        $courts = Court::query()->orderBy('name')->get(['id', 'name']);

        return view('staff.reports.bookings', [
            'report' => $report,
            'courts' => $courts,
            'statusOptions' => $statusOptions,
            'filters' => $filters,
        ]);
    }

    public function payments(Request $request): View
    {
        abort_unless($request->user()?->isStaff(), 403);

        $typeOptions = [
            'all' => 'Semua Jenis',
            Payment::TYPE_DP => 'DP',
            Payment::TYPE_FULL => 'Pembayaran Penuh',
            Payment::TYPE_REMAINING => 'Pelunasan Sisa DP',
        ];

        $methodOptions = [
            'all' => 'Semua Metode',
            Payment::METHOD_BANK_TRANSFER => 'Transfer Bank',
            Payment::METHOD_CASH => 'Bayar di Tempat (Kasir)',
        ];

        $statusOptions = [
            'all' => 'Semua Status',
            Payment::STATUS_PENDING_VERIFICATION => 'Menunggu Verifikasi',
            Payment::STATUS_AWAITING_CASH => 'Menunggu Bayar di Tempat',
            Payment::STATUS_VERIFIED => 'Terverifikasi',
            Payment::STATUS_REJECTED => 'Ditolak',
            Payment::STATUS_CANCELLED => 'Dibatalkan',
        ];

        $dateFrom = $this->sanitizeDate((string) $request->query('date_from', ''));
        $dateTo = $this->sanitizeDate((string) $request->query('date_to', ''));

        $rawType = (string) $request->query('payment_type', 'all');
        $paymentType = array_key_exists($rawType, $typeOptions) ? $rawType : 'all';

        $rawMethod = (string) $request->query('payment_method', 'all');
        $paymentMethod = array_key_exists($rawMethod, $methodOptions) ? $rawMethod : 'all';

        $rawStatus = (string) $request->query('status', 'all');
        $status = array_key_exists($rawStatus, $statusOptions) ? $rawStatus : 'all';

        $filters = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'payment_type' => $paymentType,
            'payment_method' => $paymentMethod,
            'status' => $status,
        ];

        $report = $this->reportService->getPaymentReport($filters);

        return view('staff.reports.payments', [
            'report' => $report,
            'typeOptions' => $typeOptions,
            'methodOptions' => $methodOptions,
            'statusOptions' => $statusOptions,
            'filters' => $filters,
        ]);
    }

    public function revenue(Request $request): View
    {
        abort_unless($request->user()?->isStaff(), 403);

        $methodOptions = [
            'all' => 'Semua Metode',
            Payment::METHOD_BANK_TRANSFER => 'Transfer Bank',
            Payment::METHOD_CASH => 'Bayar di Tempat (Kasir)',
        ];

        $dateFrom = $this->sanitizeDate((string) $request->query('date_from', ''));
        $dateTo = $this->sanitizeDate((string) $request->query('date_to', ''));

        $rawMethod = (string) $request->query('payment_method', 'all');
        $paymentMethod = array_key_exists($rawMethod, $methodOptions) ? $rawMethod : 'all';

        $filters = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'payment_method' => $paymentMethod,
        ];

        $report = $this->reportService->getRevenueReport($filters);

        return view('staff.reports.revenue', [
            'report' => $report,
            'methodOptions' => $methodOptions,
            'filters' => $filters,
        ]);
    }

    private function sanitizeDate(string $rawDate): string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            return '';
        }

        $parsed = Carbon::createFromFormat('!Y-m-d', $rawDate, Booking::TIMEZONE);

        return $parsed !== false && $parsed->format('Y-m-d') === $rawDate ? $rawDate : '';
    }
}
