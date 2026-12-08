@extends('layouts.staff')

@section('title', 'Laporan Pendapatan - BookingFutsal')
@section('page-title', 'Laporan Pendapatan')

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
        padding: 1.1rem 1.25rem;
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
    $hasActiveFilter = $filters['date_from'] !== ''
        || $filters['date_to'] !== ''
        || $filters['payment_method'] !== 'all';
@endphp

<section class="bf-page-header p-4 mb-4 shadow-sm">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1 text-white">Laporan Pendapatan</h1>
            <p class="text-white-50 small mb-0">
                Hanya menghitung transaksi pembayaran berstatus <strong>Terverifikasi</strong> berdasarkan tanggal verifikasi (WIB / Asia/Jakarta).
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('staff.reports.bookings') }}" class="btn btn-outline-light btn-sm">Laporan Booking</a>
            <a href="{{ route('staff.reports.payments') }}" class="btn btn-outline-light btn-sm">Laporan Pembayaran</a>
        </div>
    </div>
</section>

{{-- Filter Laporan Pendapatan --}}
<section class="bf-card p-3 p-md-4 shadow-sm mb-4" aria-labelledby="filter-laporan-pendapatan-heading">
    <h2 id="filter-laporan-pendapatan-heading" class="visually-hidden">Filter Laporan Pendapatan</h2>

    <form method="GET" action="{{ route('staff.reports.revenue') }}" class="row g-3 align-items-end">
        <div class="col-12 col-sm-4 col-md-3">
            <label for="filter-date-from" class="form-label small fw-semibold text-muted mb-1">Tanggal Verifikasi Mulai</label>
            <input type="date" id="filter-date-from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
        </div>

        <div class="col-12 col-sm-4 col-md-3">
            <label for="filter-date-to" class="form-label small fw-semibold text-muted mb-1">Tanggal Verifikasi Selesai</label>
            <input type="date" id="filter-date-to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
        </div>

        <div class="col-12 col-sm-4 col-md-3">
            <label for="filter-method" class="form-label small fw-semibold text-muted mb-1">Metode Pembayaran</label>
            <select id="filter-method" name="payment_method" class="form-select">
                @foreach ($methodOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['payment_method'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-md-3 d-flex gap-2">
            <button type="submit" class="btn bf-btn-dark flex-grow-1">Terapkan</button>
            @if ($hasActiveFilter)
                <a href="{{ route('staff.reports.revenue') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>
</section>

{{-- 4 Kartu Ringkasan Pendapatan --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Total Pendapatan Terverifikasi</div>
            <div class="fs-4 fw-bold text-success">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</div>
            <div class="small text-muted">Akumulasi payment berstatus Terverifikasi</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Transfer Bank Terverifikasi</div>
            <div class="fs-4 fw-bold" style="color: var(--bf-green-dark);">Rp {{ number_format($report['total_transfer_revenue'], 0, ',', '.') }}</div>
            <div class="small text-muted">{{ number_format($report['transfer_count'], 0, ',', '.') }} transaksi transfer</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Tunai (Kasir) Terverifikasi</div>
            <div class="fs-4 fw-bold" style="color: var(--bf-green-dark);">Rp {{ number_format($report['total_cash_revenue'], 0, ',', '.') }}</div>
            <div class="small text-muted">{{ number_format($report['cash_count'], 0, ',', '.') }} transaksi tunai</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Jumlah Transaksi Terverifikasi</div>
            <div class="fs-4 fw-bold" style="color: var(--bf-green-dark);">{{ number_format($report['verified_transactions_count'], 0, ',', '.') }}</div>
            <div class="small text-muted">DP &amp; pelunasan dihitung terpisah</div>
        </div>
    </div>
</div>

{{-- Rincian per Metode & Jenis + Rincian per Hari --}}
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-5">
        <section class="bf-card shadow-sm p-4 mb-4" aria-labelledby="pendapatan-metode-heading">
            <h2 id="pendapatan-metode-heading" class="h6 fw-bold mb-3" style="color: var(--bf-green-dark);">
                Rincian Pendapatan per Metode Pembayaran
            </h2>
            <div class="table-responsive">
                <table class="table table-sm bf-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Metode</th>
                            <th class="text-end">Transaksi</th>
                            <th class="text-end">Porsi</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['by_method'] as $methodRow)
                            <tr>
                                <td class="fw-semibold">{{ $methodRow['label'] }}</td>
                                <td class="text-end">{{ number_format($methodRow['count'], 0, ',', '.') }}</td>
                                <td class="text-end text-muted">{{ number_format($methodRow['share_percentage'], 1, ',', '.') }}%</td>
                                <td class="text-end fw-bold" style="color: var(--bf-green-dark);">Rp {{ number_format($methodRow['total_amount'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bf-card shadow-sm p-4" aria-labelledby="pendapatan-jenis-heading">
            <h2 id="pendapatan-jenis-heading" class="h6 fw-bold mb-3" style="color: var(--bf-green-dark);">
                Rincian Pendapatan per Jenis Pembayaran
            </h2>
            <div class="table-responsive">
                <table class="table table-sm bf-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Jenis Transaksi</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['by_type'] as $typeRow)
                            <tr>
                                <td class="fw-semibold">{{ $typeRow['label'] }}</td>
                                <td class="text-end">{{ number_format($typeRow['count'], 0, ',', '.') }}</td>
                                <td class="text-end fw-bold" style="color: var(--bf-green-dark);">Rp {{ number_format($typeRow['total_amount'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="col-12 col-lg-7">
        <section class="bf-card shadow-sm h-100 p-4" aria-labelledby="pendapatan-harian-heading">
            <h2 id="pendapatan-harian-heading" class="h6 fw-bold mb-3" style="color: var(--bf-green-dark);">
                Rincian Pendapatan per Hari
            </h2>
            @if ($report['daily_breakdown']->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-sm table-hover bf-table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal Verifikasi</th>
                                <th class="text-end">Transaksi</th>
                                <th class="text-end">Transfer</th>
                                <th class="text-end">Tunai</th>
                                <th class="text-end">Total Hari Ini</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['daily_breakdown'] as $dayRow)
                                <tr>
                                    <td class="fw-medium">{{ $dayRow['date_label'] }}</td>
                                    <td class="text-end">{{ number_format($dayRow['transactions_count'], 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format($dayRow['transfer_amount'], 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format($dayRow['cash_amount'], 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold text-success">Rp {{ number_format($dayRow['total_amount'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="py-4 text-center text-muted small">
                    Belum ada transaksi terverifikasi pada rentang tanggal ini.
                </div>
            @endif
        </section>
    </div>
</div>

{{-- Daftar Transaksi Terverifikasi Penyusun Pendapatan --}}
<section class="bf-card shadow-sm overflow-hidden" aria-labelledby="daftar-pendapatan-verified-heading">
    <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 id="daftar-pendapatan-verified-heading" class="h6 fw-bold mb-0" style="color: var(--bf-green-dark);">
            Transaksi Terverifikasi Penyusun Pendapatan
        </h2>
        <span class="badge text-bg-light border">
            {{ number_format($report['verified_payments']->total(), 0, ',', '.') }} transaksi
        </span>
    </div>

    @if ($report['verified_payments']->isNotEmpty())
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
                        <th>Tanggal Verifikasi</th>
                        <th>Petugas Verifikasi</th>
                        <th class="text-end pe-4">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['verified_payments'] as $payment)
                        @php
                            $verifiedTime = ($payment->verified_at ?? $payment->paid_at ?? $payment->created_at)?->copy()->timezone($tz);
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
                            <td class="fw-bold text-success">Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}</td>
                            <td>
                                <div>{{ $verifiedTime?->format('d/m/Y') ?? '-' }}</div>
                                <div class="small text-muted">{{ $verifiedTime?->format('H:i') ?? '-' }} WIB</div>
                            </td>
                            <td>{{ $payment->verifiedBy?->name ?? '-' }}</td>
                            <td class="text-end pe-4">
                                <a href="{{ route('staff.transactions.show', $payment) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($report['verified_payments']->hasPages())
            <div class="p-3 p-md-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $report['verified_payments']->firstItem() }}&ndash;{{ $report['verified_payments']->lastItem() }} dari {{ $report['verified_payments']->total() }} transaksi
                </div>
                <div>{{ $report['verified_payments']->links('pagination::bootstrap-5') }}</div>
            </div>
        @endif
    @else
        <div class="p-5 text-center text-muted small">
            {{ $hasActiveFilter ? 'Tidak ada pendapatan terverifikasi pada filter ini.' : 'Belum ada transaksi berstatus terverifikasi.' }}
        </div>
    @endif
</section>
@endsection
