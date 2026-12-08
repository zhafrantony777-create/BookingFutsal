<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\StaffTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly StaffTransactionService $transactionService
    ) {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isStaff(), 403);

        $methodOptions = [
            'all' => 'Semua Metode',
            Payment::METHOD_BANK_TRANSFER => 'Transfer Bank',
            Payment::METHOD_CASH => 'Bayar di Tempat (Kasir)',
        ];

        $statusOptions = [
            'all' => 'Semua Status',
            Payment::STATUS_VERIFIED => 'Terverifikasi',
            Payment::STATUS_PENDING_VERIFICATION => 'Menunggu Verifikasi',
            Payment::STATUS_AWAITING_CASH => 'Menunggu Bayar di Tempat',
            Payment::STATUS_REJECTED => 'Ditolak',
            Payment::STATUS_CANCELLED => 'Dibatalkan',
        ];

        $search = trim((string) $request->query('search', ''));
        $dateFrom = $this->sanitizeDate((string) $request->query('date_from', ''));
        $dateTo = $this->sanitizeDate((string) $request->query('date_to', ''));

        $rawMethod = (string) $request->query('payment_method', 'all');
        $paymentMethod = array_key_exists($rawMethod, $methodOptions) ? $rawMethod : 'all';

        $rawStatus = (string) $request->query('status', 'all');
        $status = array_key_exists($rawStatus, $statusOptions) ? $rawStatus : 'all';

        $filters = [
            'search' => $search,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'payment_method' => $paymentMethod,
            'status' => $status,
        ];

        $transactions = $this->transactionService->getTransactions($filters);

        return view('staff.transactions.index', [
            'transactions' => $transactions,
            'methodOptions' => $methodOptions,
            'statusOptions' => $statusOptions,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Payment $payment): View
    {
        abort_unless($request->user()?->isStaff(), 403);

        $transaction = $this->transactionService->loadTransactionDetail($payment);

        return view('staff.transactions.show', [
            'transaction' => $transaction,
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
