@extends('layouts.staff')

@section('title', 'Laporan Pembayaran - BookingFutsal')
@section('page-title', 'Laporan Pembayaran')

@push('styles')
<style>
    .bf-page-header {
        background: linear-gradient(135deg, var(--bf-green-dark) 0%, #1D3E32 100%);
        border-radius: 0.875rem;
        color: var(--bf-surface);
        border-bottom: 3px solid var(--bf-lime);
    }

    .bf-btn-dark {
        background-color: var(--bf-green-dark);
        border-color: var(--bf-green-dark);
        color: #FFFFFF;
        font-weight: 600;
    }

    .bf-btn-dark:hover,
    .bf-btn-dark:focus {
        background-color: var(--bf-green-dark-hover);
        border-color: var(--bf-green-dark-hover);
        color: #FFFFFF;
    }

    .bf-stat-box {
        background-color: var(--bf-surface);
        border: 1px solid var(--bf-border);
        border-radius: 0.75rem;
        padding: 1rem 1.15rem;
        height: 100%;
    }

    .bf-table th {
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--bf-text-muted);
        font-weight: 700;
        white-space: nowrap;
    }

    .bf-table td {
        font-size: 0.89rem;
        vertical-align: middle;
    }
</style>
@endpush

@section('content')
@php
    $tz = \App\Models\Booking::TIMEZONE;
    $summary = $report['summary'];
    $hasActiveFilter = $filters['date_from'] !== ''
        || $filters['date_to'] !== ''
        || $filters['payment_type'] !== 'all'
        || $filters['payment_method'] !== 'all'
        || $filters['status'] !== 'all';
@endphp

<section class="bf-page-header p-4 mb-4 shadow-sm">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1 text-white">Laporan Pembayaran</h1>
            <p class="text-white-50 small mb-0">
                Statistik transaksi pembayaran berdasarkan jenis, metode, dan status. Pembayaran berstatus menunggu tidak dihitung sebagai uang diterima.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('staff.reports.bookings') }}" class="btn btn-outline-light btn-sm">Laporan Booking</a>
            <a href="{{ route('staff.reports.revenue') }}" class="btn btn-outline-light btn-sm">Laporan Pendapatan</a>
        </div>
    </div>
</section>

{{-- Filter Laporan Pembayaran --}}
<section class="bf-card p-3 p-md-4 shadow-sm mb-4" aria-labelledby="filter-laporan-pembayaran-heading">
    <h2 id="filter-laporan-pembayaran-heading" class="visually-hidden">Filter Laporan Pembayaran</h2>

    <form method="GET" action="{{ route('staff.reports.payments') }}" class="row g-3 align-items-end">
        <div class="col-6 col-md-2">
            <label for="filter-date-from" class="form-label small fw-semibold text-muted mb-1">Tanggal Mulai</label>
            <input type="date" id="filter-date-from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
        </div>

        <div class="col-6 col-md-2">
            <label for="filter-date-to" class="form-label small fw-semibold text-muted mb-1">Tanggal Selesai</label>
            <input type="date" id="filter-date-to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
        </div>

        <div class="col-12 col-sm-4 col-md-2">
            <label for="filter-type" class="form-label small fw-semibold text-muted mb-1">Jenis Pembayaran</label>
            <select id="filter-type" name="payment_type" class="form-select">
                @foreach ($typeOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['payment_type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-4 col-md-2">
            <label for="filter-method" class="form-label small fw-semibold text-muted mb-1">Metode Pembayaran</label>
            <select id="filter-method" name="payment_method" class="form-select">
                @foreach ($methodOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['payment_method'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-4 col-md-2">
            <label for="filter-status" class="form-label small fw-semibold text-muted mb-1">Status Pembayaran</label>
            <select id="filter-status" name="status" class="form-select">
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn bf-btn-dark flex-grow-1">Terapkan</button>
            @if ($hasActiveFilter)
                <a href="{{ route('staff.reports.payments') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>
</section>

{{-- Ringkasan Jenis, Metode, dan Status Pembayaran --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Total Transaksi</div>
            <div class="fs-4 fw-bold" style="color: var(--bf-green-dark);">{{ number_format($summary['total_transactions'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Pembayaran DP</div>
            <div class="fs-4 fw-bold" style="color: var(--bf-green-dark);">{{ number_format($summary['count_dp'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Pembayaran Penuh</div>
            <div class="fs-4 fw-bold" style="color: var(--bf-green-dark);">{{ number_format($summary['count_full'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Pelunasan Sisa</div>
            <div class="fs-4 fw-bold" style="color: var(--bf-green-dark);">{{ number_format($summary['count_remaining'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Transfer Bank</div>
            <div class="fs-4 fw-bold" style="color: var(--bf-green-dark);">{{ number_format($summary['count_transfer'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Tunai (Kasir)</div>
            <div class="fs-4 fw-bold" style="color: var(--bf-green-dark);">{{ number_format($summary['count_cash'], 0, ',', '.') }}</div>
        </div>
    </div>
</div>

{{-- Pemisahan Ketat Status Pembayaran --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bf-stat-box shadow-sm">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge text-bg-success">Terverifikasi (Diterima)</span>
                <span class="fw-bold">{{ number_format($summary['count_verified'], 0, ',', '.') }}</span>
            </div>
            <div class="fs-5 fw-bold text-success">Rp {{ number_format($summary['amount_verified'], 0, ',', '.') }}</div>
            <div class="small text-muted">Dana sah yang telah masuk/diverifikasi</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bf-stat-box shadow-sm">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge text-bg-info">Menunggu Verifikasi</span>
                <span class="fw-bold">{{ number_format($summary['count_pending_verification'], 0, ',', '.') }}</span>
            </div>
            <div class="fs-5 fw-bold" style="color: var(--bf-green-dark);">Rp {{ number_format($summary['amount_pending_verification'], 0, ',', '.') }}</div>
            <div class="small text-muted">Belum dihitung sebagai dana diterima</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bf-stat-box shadow-sm">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge text-bg-warning">Menunggu Bayar Tunai</span>
                <span class="fw-bold">{{ number_format($summary['count_awaiting_cash'], 0, ',', '.') }}</span>
            </div>
            <div class="fs-5 fw-bold" style="color: var(--bf-green-dark);">Rp {{ number_format($summary['amount_awaiting_cash'], 0, ',', '.') }}</div>
            <div class="small text-muted">Belum diterima kasir</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bf-stat-box shadow-sm">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge text-bg-danger">Ditolak</span>
                <span class="fw-bold">{{ number_format($summary['count_rejected'], 0, ',', '.') }}</span>
            </div>
            <div class="fs-5 fw-bold text-danger">Rp {{ number_format($summary['amount_rejected'], 0, ',', '.') }}</div>
            <div class="small text-muted">Tidak dihitung ke pendapatan</div>
        </div>
    </div>
</div>

{{-- Tabel Data Pembayaran --}}
<section class="bf-card shadow-sm overflow-hidden" aria-labelledby="daftar-laporan-pembayaran-heading">
    <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 id="daftar-laporan-pembayaran-heading" class="h6 fw-bold mb-0" style="color: var(--bf-green-dark);">
            Rincian Transaksi Pembayaran
        </h2>
        <span class="badge text-bg-light border">
            {{ number_format($report['payments']->total(), 0, ',', '.') }} transaksi
        </span>
    </div>

    @if ($report['payments']->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-hover bf-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Kode Pembayaran</th>
                        <th>Kode Booking</th>
                        <th>Pelanggan</th>
                        <th>Jenis</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th class="text-end pe-4">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['payments'] as $payment)
                        @php
                            $displayTime = ($payment->verified_at ?? $payment->rejected_at ?? $payment->paid_at ?? $payment->created_at)?->copy()->timezone($tz);
                        @endphp
                        <tr>
                            <td class="ps-4 fw-bold" style="color: var(--bf-green-dark);">{{ $payment->payment_code }}</td>
                            <td>
                                @if ($payment->booking)
                                    <a href="{{ route('staff.bookings.show', $payment->booking) }}" class="fw-semibold text-decoration-none" style="color: var(--bf-green-dark);">
                                        {{ $payment->booking->booking_code }}
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $payment->user?->name ?? '-' }}</td>
                            <td>{{ $payment->typeLabel() }}</td>
                            <td>{{ $payment->methodLabel() }}</td>
                            <td class="fw-semibold">Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $payment->statusBadgeClass() }}">{{ $payment->statusLabel() }}</span>
                            </td>
                            <td>
                                <div>{{ $displayTime?->format('d/m/Y') ?? '-' }}</div>
                                <div class="small text-muted">{{ $displayTime?->format('H:i') ?? '-' }} WIB</div>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('staff.transactions.show', $payment) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($report['payments']->hasPages())
            <div class="p-3 p-md-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $report['payments']->firstItem() }}&ndash;{{ $report['payments']->lastItem() }} dari {{ $report['payments']->total() }} transaksi
                </div>
                <div>{{ $report['payments']->links('pagination::bootstrap-5') }}</div>
            </div>
        @endif
    @else
        <div class="p-5 text-center text-muted small">
            {{ $hasActiveFilter ? 'Tidak ada data pembayaran yang sesuai dengan filter.' : 'Belum ada transaksi pembayaran.' }}
        </div>
    @endif
</section>
@endsection
