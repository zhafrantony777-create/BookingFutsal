@extends('layouts.staff')

@section('title', 'Riwayat Transaksi - BookingFutsal')
@section('page-title', 'Riwayat Transaksi')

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
    $hasActiveFilter = $filters['search'] !== ''
        || $filters['date_from'] !== ''
        || $filters['date_to'] !== ''
        || $filters['payment_method'] !== 'all'
        || $filters['status'] !== 'all';
@endphp

<section class="bf-page-header p-4 mb-4 shadow-sm">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1 text-white">Riwayat Transaksi</h1>
            <p class="text-white-50 small mb-0">
                Arsip kronologis seluruh transaksi pembayaran pelanggan yang tercatat di sistem (diurutkan dari terbaru).
            </p>
        </div>
        <a href="{{ route('staff.reports.revenue') }}" class="btn btn-outline-light btn-sm">
            Lihat Laporan Pendapatan
        </a>
    </div>
</section>

{{-- Filter & Pencarian Riwayat Transaksi --}}
<section class="bf-card p-3 p-md-4 shadow-sm mb-4" aria-labelledby="filter-transaksi-heading">
    <h2 id="filter-transaksi-heading" class="visually-hidden">Filter Riwayat Transaksi</h2>

    <form method="GET" action="{{ route('staff.transactions.index') }}" class="row g-3 align-items-end">
        <div class="col-12 col-md-6 col-xl-3">
            <label for="filter-search" class="form-label small fw-semibold text-muted mb-1">Cari Kode Transaksi / Booking</label>
            <input
                type="text"
                id="filter-search"
                name="search"
                value="{{ $filters['search'] }}"
                class="form-control"
                placeholder="PAY-..., BF-..., atau nama"
            >
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <label for="filter-date-from" class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
            <input type="date" id="filter-date-from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <label for="filter-date-to" class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
            <input type="date" id="filter-date-to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
        </div>

        <div class="col-12 col-sm-6 col-md-4 col-xl-2">
            <label for="filter-method" class="form-label small fw-semibold text-muted mb-1">Metode Pembayaran</label>
            <select id="filter-method" name="payment_method" class="form-select">
                @foreach ($methodOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['payment_method'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-4 col-xl-2">
            <label for="filter-status" class="form-label small fw-semibold text-muted mb-1">Status</label>
            <select id="filter-status" name="status" class="form-select">
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-md-4 col-xl-1 d-flex gap-2">
            <button type="submit" class="btn bf-btn-dark flex-grow-1">Cari</button>
            @if ($hasActiveFilter)
                <a href="{{ route('staff.transactions.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>
</section>

{{-- Tabel Riwayat Transaksi --}}
<section class="bf-card shadow-sm overflow-hidden" aria-labelledby="tabel-transaksi-heading">
    <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 id="tabel-transaksi-heading" class="h6 fw-bold mb-0" style="color: var(--bf-green-dark);">
            Daftar Seluruh Transaksi
        </h2>
        <span class="badge text-bg-light border">
            Total: {{ number_format($transactions->total(), 0, ',', '.') }} transaksi
        </span>
    </div>

    @if ($transactions->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-hover bf-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Kode Pembayaran</th>
                        <th>Kode Booking</th>
                        <th>Pelanggan</th>
                        <th>Lapangan</th>
                        <th>Jenis</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Tanggal Transaksi</th>
                        <th>Petugas Verifikasi</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $transaction)
                        @php
                            $booking = $transaction->booking;
                            $transactionTime = ($transaction->verified_at ?? $transaction->rejected_at ?? $transaction->paid_at ?? $transaction->created_at)
                                ?->copy()
                                ->timezone($tz);
                        @endphp
                        <tr>
                            <td class="ps-4 fw-bold" style="color: var(--bf-green-dark);">
                                {{ $transaction->payment_code }}
                            </td>
                            <td>
                                @if ($booking)
                                    <a href="{{ route('staff.bookings.show', $booking) }}" class="fw-semibold text-decoration-none" style="color: var(--bf-green-dark);">
                                        {{ $booking->booking_code }}
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $transaction->user?->name ?? '-' }}</div>
                                @if ($transaction->user?->phone)
                                    <div class="small text-muted">{{ $transaction->user->phone }}</div>
                                @endif
                            </td>
                            <td>{{ $booking?->court?->name ?? '-' }}</td>
                            <td>{{ $transaction->typeLabel() }}</td>
                            <td>{{ $transaction->methodLabel() }}</td>
                            <td class="fw-bold" style="color: var(--bf-green-dark);">
                                Rp {{ number_format((int) $transaction->amount, 0, ',', '.') }}
                            </td>
                            <td>
                                <span class="badge {{ $transaction->statusBadgeClass() }}">
                                    {{ $transaction->statusLabel() }}
                                </span>
                            </td>
                            <td>
                                <div>{{ $transactionTime?->format('d/m/Y') ?? '-' }}</div>
                                <div class="small text-muted">{{ $transactionTime?->format('H:i') ?? '-' }} WIB</div>
                            </td>
                            <td class="small text-muted">
                                {{ $transaction->verifiedBy?->name ?? '-' }}
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('staff.transactions.show', $transaction) }}" class="btn btn-sm bf-btn-dark">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="p-3 p-md-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $transactions->firstItem() }}&ndash;{{ $transactions->lastItem() }} dari {{ $transactions->total() }} transaksi
                </div>
                <div>{{ $transactions->links('pagination::bootstrap-5') }}</div>
            </div>
        @endif
    @else
        <div class="p-5 text-center">
            <div class="fw-bold mb-1" style="color: var(--bf-green-dark);">
                {{ $hasActiveFilter ? 'Tidak ada transaksi yang sesuai filter' : 'Belum ada riwayat transaksi' }}
            </div>
            <p class="small text-muted mb-3">
                {{ $hasActiveFilter
                    ? 'Coba ubah kata kunci pencarian, rentang tanggal, metode pembayaran, atau status yang dipilih.'
                    : 'Riwayat transaksi pembayaran akan tampil di sini setelah ada pengajuan atau pencatatan pembayaran.' }}
            </p>
            @if ($hasActiveFilter)
                <a href="{{ route('staff.transactions.index') }}" class="btn btn-sm btn-outline-secondary">
                    Tampilkan Semua Transaksi
                </a>
            @endif
        </div>
    @endif
</section>
@endsection
