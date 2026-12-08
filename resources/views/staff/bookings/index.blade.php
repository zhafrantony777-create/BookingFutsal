@extends('layouts.staff')

@section('title', 'Manajemen Booking - BookingFutsal')
@section('page-title', 'Manajemen Booking')

@push('styles')
<style>
    .bf-page-header {
        background: linear-gradient(135deg, var(--bf-green-dark) 0%, #1D3E32 100%);
        border-radius: 0.875rem;
        color: var(--bf-surface);
        border-bottom: 3px solid var(--bf-lime);
    }

    .bf-btn-lime {
        background-color: var(--bf-lime);
        border-color: var(--bf-lime);
        color: var(--bf-green-dark);
        font-weight: 700;
    }

    .bf-btn-lime:hover,
    .bf-btn-lime:focus {
        background-color: var(--bf-lime-hover);
        border-color: var(--bf-lime-hover);
        color: var(--bf-green-dark);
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
    $hasActiveFilter = $filters['search'] !== '' || $filters['date'] !== '' || $filters['court_id'] !== null || $filters['status'] !== 'all';
@endphp

<section class="bf-page-header p-4 mb-4 shadow-sm">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1 text-white">Manajemen Booking</h1>
            <p class="text-white-50 small mb-0">
                Daftar seluruh pesanan lapangan dari semua pelanggan beserta status pembayaran dan penanganannya.
            </p>
        </div>
        <a href="{{ route('staff.bookings.schedule') }}" class="btn bf-btn-lime btn-sm px-3 py-2">
            Lihat Jadwal Lapangan
        </a>
    </div>
</section>

{{-- Filter & Pencarian --}}
<section class="bf-card p-3 p-md-4 shadow-sm mb-4" aria-labelledby="filter-booking-heading">
    <h2 id="filter-booking-heading" class="visually-hidden">Filter Daftar Booking</h2>

    <form method="GET" action="{{ route('staff.bookings.index') }}" class="row g-3 align-items-end">
        <div class="col-12 col-md-6 col-xl-4">
            <label for="filter-search" class="form-label small fw-semibold text-muted mb-1">Cari Kode Booking / Pelanggan</label>
            <input
                type="text"
                id="filter-search"
                name="search"
                value="{{ $filters['search'] }}"
                class="form-control"
                placeholder="Contoh: BF-20261207 atau nama pelanggan"
            >
        </div>

        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
            <label for="filter-date" class="form-label small fw-semibold text-muted mb-1">Tanggal Bermain</label>
            <input
                type="date"
                id="filter-date"
                name="date"
                value="{{ $filters['date'] }}"
                class="form-control"
            >
        </div>

        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
            <label for="filter-court" class="form-label small fw-semibold text-muted mb-1">Lapangan</label>
            <select id="filter-court" name="court_id" class="form-select">
                <option value="">Semua Lapangan</option>
                @foreach ($courts as $court)
                    <option value="{{ $court->id }}" @selected($filters['court_id'] === $court->id)>
                        {{ $court->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-4 col-xl-2">
            <label for="filter-status" class="form-label small fw-semibold text-muted mb-1">Status Booking</label>
            <select id="filter-status" name="status" class="form-select">
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-8 col-xl-2 d-flex gap-2">
            <button type="submit" class="btn bf-btn-dark flex-grow-1">
                Filter
            </button>
            @if ($hasActiveFilter)
                <a href="{{ route('staff.bookings.index') }}" class="btn btn-outline-secondary">
                    Reset
                </a>
            @endif
        </div>
    </form>
</section>

{{-- Tabel Daftar Booking --}}
<section class="bf-card shadow-sm overflow-hidden" aria-labelledby="tabel-booking-heading">
    <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 id="tabel-booking-heading" class="h6 fw-bold mb-0" style="color: var(--bf-green-dark);">
            Daftar Seluruh Booking
        </h2>
        <span class="badge text-bg-light border">
            Total: {{ number_format($bookings->total(), 0, ',', '.') }} booking
        </span>
    </div>

    @if ($bookings->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-hover bf-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Kode Booking</th>
                        <th>Pelanggan</th>
                        <th>Lapangan</th>
                        <th>Tanggal &amp; Jam</th>
                        <th>Durasi</th>
                        <th>Total Harga</th>
                        <th>Sudah Dibayar</th>
                        <th>Sisa Tagihan</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bookings as $booking)
                        @php
                            $startAt = $booking->start_at?->copy()->timezone($tz);
                            $endAt = $booking->end_at?->copy()->timezone($tz);
                        @endphp
                        <tr>
                            <td class="ps-4 fw-bold" style="color: var(--bf-green-dark);">
                                {{ $booking->booking_code }}
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $booking->user?->name ?? '-' }}</div>
                                @if ($booking->user?->phone)
                                    <div class="small text-muted">{{ $booking->user->phone }}</div>
                                @endif
                            </td>
                            <td>{{ $booking->court?->name ?? '-' }}</td>
                            <td>
                                @if ($startAt && $endAt)
                                    <div class="fw-medium">{{ $startAt->format('d/m/Y') }}</div>
                                    <div class="small text-muted">{{ $startAt->format('H:i') }} &ndash; {{ $endAt->format('H:i') }} WIB</div>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $booking->duration }} jam</td>
                            <td class="fw-semibold">Rp {{ number_format((int) $booking->total_price, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format((int) $booking->paid_amount, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format((int) $booking->remaining_amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $booking->statusBadgeClass() }}">
                                    {{ $booking->statusLabel() }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('staff.bookings.show', $booking) }}" class="btn btn-sm bf-btn-dark">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($bookings->hasPages())
            <div class="p-3 p-md-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $bookings->firstItem() }}&ndash;{{ $bookings->lastItem() }} dari {{ $bookings->total() }} booking
                </div>
                <div>
                    {{ $bookings->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @endif
    @else
        <div class="p-5 text-center">
            <div class="fw-bold mb-1" style="color: var(--bf-green-dark);">
                {{ $hasActiveFilter ? 'Tidak ada booking yang sesuai filter' : 'Belum ada data booking' }}
            </div>
            <p class="small text-muted mb-3">
                {{ $hasActiveFilter
                    ? 'Coba ubah kata kunci pencarian, tanggal, lapangan, atau status filter yang dipilih.'
                    : 'Pesanan lapangan yang dibuat oleh pelanggan akan tampil di halaman ini.' }}
            </p>
            @if ($hasActiveFilter)
                <a href="{{ route('staff.bookings.index') }}" class="btn btn-sm btn-outline-secondary">
                    Tampilkan Semua Booking
                </a>
            @endif
        </div>
    @endif
</section>
@endsection
