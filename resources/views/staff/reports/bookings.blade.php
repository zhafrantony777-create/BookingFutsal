@extends('layouts.staff')

@section('title', 'Laporan Booking - BookingFutsal')
@section('page-title', 'Laporan Booking')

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
        || $filters['court_id'] !== null
        || $filters['status'] !== 'all';
@endphp

<section class="bf-page-header p-4 mb-4 shadow-sm">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1 text-white">Laporan Booking</h1>
            <p class="text-white-50 small mb-0">
                Rekapitulasi jumlah pesanan lapangan berdasarkan status, tanggal main, dan lapangan (zona waktu WIB / Asia/Jakarta).
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('staff.reports.payments') }}" class="btn btn-outline-light btn-sm">Laporan Pembayaran</a>
            <a href="{{ route('staff.reports.revenue') }}" class="btn btn-outline-light btn-sm">Laporan Pendapatan</a>
        </div>
    </div>
</section>

{{-- Filter Laporan Booking --}}
<section class="bf-card p-3 p-md-4 shadow-sm mb-4" aria-labelledby="filter-laporan-booking-heading">
    <h2 id="filter-laporan-booking-heading" class="visually-hidden">Filter Laporan Booking</h2>

    <form method="GET" action="{{ route('staff.reports.bookings') }}" class="row g-3 align-items-end">
        <div class="col-12 col-sm-6 col-md-3">
            <label for="filter-date-from" class="form-label small fw-semibold text-muted mb-1">Tanggal Mulai</label>
            <input
                type="date"
                id="filter-date-from"
                name="date_from"
                value="{{ $filters['date_from'] }}"
                class="form-control"
            >
        </div>

        <div class="col-12 col-sm-6 col-md-3">
            <label for="filter-date-to" class="form-label small fw-semibold text-muted mb-1">Tanggal Selesai</label>
            <input
                type="date"
                id="filter-date-to"
                name="date_to"
                value="{{ $filters['date_to'] }}"
                class="form-control"
            >
        </div>

        <div class="col-12 col-sm-6 col-md-2">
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

        <div class="col-12 col-sm-6 col-md-2">
            <label for="filter-status" class="form-label small fw-semibold text-muted mb-1">Status Booking</label>
            <select id="filter-status" name="status" class="form-select">
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn bf-btn-dark flex-grow-1">Terapkan</button>
            @if ($hasActiveFilter)
                <a href="{{ route('staff.reports.bookings') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>
</section>

{{-- Kartu Ringkasan Utama --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Total Booking</div>
            <div class="fs-3 fw-bold" style="color: var(--bf-green-dark);">
                {{ number_format($report['total_bookings'], 0, ',', '.') }}
            </div>
            <div class="small text-muted">Sesuai filter yang dipilih</div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Total Durasi Jadwal</div>
            <div class="fs-3 fw-bold" style="color: var(--bf-green-dark);">
                {{ number_format($report['total_hours'], 0, ',', '.') }} Jam
            </div>
            <div class="small text-muted">Akumulasi jam booking pada filter</div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="bf-stat-box shadow-sm">
            <div class="small text-muted mb-1">Nilai Total Pesanan (Bukan Pendapatan)</div>
            <div class="fs-4 fw-bold" style="color: var(--bf-green-dark);">
                Rp {{ number_format($report['total_booking_value'], 0, ',', '.') }}
            </div>
            <div class="small text-muted">Gunakan Laporan Pendapatan untuk uang diterima</div>
        </div>
    </div>
</div>

{{-- Ringkasan Berdasarkan Status, Lapangan, dan Tanggal --}}
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-4">
        <section class="bf-card shadow-sm h-100 p-4" aria-labelledby="booking-per-status-heading">
            <h2 id="booking-per-status-heading" class="h6 fw-bold mb-3" style="color: var(--bf-green-dark);">
                Booking Berdasarkan Status
            </h2>
            <div class="d-flex flex-column gap-2">
                @foreach ($report['by_status'] as $item)
                    <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                        <span class="badge {{ $item['badge_class'] }}">{{ $item['label'] }}</span>
                        <span class="fw-bold" style="color: var(--bf-green-dark);">{{ number_format($item['count'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="col-12 col-lg-4">
        <section class="bf-card shadow-sm h-100 p-4" aria-labelledby="booking-per-lapangan-heading">
            <h2 id="booking-per-lapangan-heading" class="h6 fw-bold mb-3" style="color: var(--bf-green-dark);">
                Booking Berdasarkan Lapangan
            </h2>
            @if ($report['by_court']->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-sm bf-table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Lapangan</th>
                                <th class="text-end">Booking</th>
                                <th class="text-end">Jam</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['by_court'] as $courtRow)
                                <tr>
                                    <td class="fw-semibold">{{ $courtRow['court_name'] }}</td>
                                    <td class="text-end fw-bold">{{ number_format($courtRow['count'], 0, ',', '.') }}</td>
                                    <td class="text-end text-muted">{{ number_format($courtRow['hours'], 0, ',', '.') }} jam</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="small text-muted mb-0">Belum ada data booking untuk ditampilkan per lapangan.</p>
            @endif
        </section>
    </div>

    <div class="col-12 col-lg-4">
        <section class="bf-card shadow-sm h-100 p-4" aria-labelledby="booking-per-tanggal-heading">
            <h2 id="booking-per-tanggal-heading" class="h6 fw-bold mb-3" style="color: var(--bf-green-dark);">
                Booking Berdasarkan Tanggal
            </h2>
            @if ($report['by_date']->isNotEmpty())
                <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                    <table class="table table-sm bf-table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal Main</th>
                                <th class="text-end">Booking</th>
                                <th class="text-end">Jam</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['by_date'] as $dateRow)
                                <tr>
                                    <td class="fw-medium">{{ $dateRow['date_label'] }}</td>
                                    <td class="text-end fw-bold">{{ number_format($dateRow['count'], 0, ',', '.') }}</td>
                                    <td class="text-end text-muted">{{ number_format($dateRow['hours'], 0, ',', '.') }} jam</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="small text-muted mb-0">Belum ada data booking pada rentang tanggal ini.</p>
            @endif
        </section>
    </div>
</div>

{{-- Daftar Booking Sesuai Filter --}}
<section class="bf-card shadow-sm overflow-hidden" aria-labelledby="daftar-laporan-booking-heading">
    <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 id="daftar-laporan-booking-heading" class="h6 fw-bold mb-0" style="color: var(--bf-green-dark);">
            Daftar Booking Sesuai Filter
        </h2>
        <span class="badge text-bg-light border">
            {{ number_format($report['bookings']->total(), 0, ',', '.') }} booking
        </span>
    </div>

    @if ($report['bookings']->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-hover bf-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Kode Booking</th>
                        <th>Pelanggan</th>
                        <th>Lapangan</th>
                        <th>Jadwal Bermain</th>
                        <th>Durasi</th>
                        <th>Total Harga</th>
                        <th>Terbayar</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['bookings'] as $booking)
                        @php
                            $startAt = $booking->start_at?->copy()->timezone($tz);
                            $endAt = $booking->end_at?->copy()->timezone($tz);
                        @endphp
                        <tr>
                            <td class="ps-4 fw-bold" style="color: var(--bf-green-dark);">{{ $booking->booking_code }}</td>
                            <td>
                                <div class="fw-semibold">{{ $booking->user?->name ?? '-' }}</div>
                                @if ($booking->user?->phone)
                                    <div class="small text-muted">{{ $booking->user->phone }}</div>
                                @endif
                            </td>
                            <td>{{ $booking->court?->name ?? '-' }}</td>
                            <td>
                                @if ($startAt && $endAt)
                                    <div>{{ $startAt->format('d/m/Y') }}</div>
                                    <div class="small text-muted">{{ $startAt->format('H:i') }}&ndash;{{ $endAt->format('H:i') }} WIB</div>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $booking->duration }} jam</td>
                            <td class="fw-semibold">Rp {{ number_format((int) $booking->total_price, 0, ',', '.') }}</td>
                            <td class="text-success fw-semibold">Rp {{ number_format((int) $booking->paid_amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $booking->statusBadgeClass() }}">{{ $booking->statusLabel() }}</span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('staff.bookings.show', $booking) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($report['bookings']->hasPages())
            <div class="p-3 p-md-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $report['bookings']->firstItem() }}&ndash;{{ $report['bookings']->lastItem() }} dari {{ $report['bookings']->total() }} booking
                </div>
                <div>{{ $report['bookings']->links('pagination::bootstrap-5') }}</div>
            </div>
        @endif
    @else
        <div class="p-5 text-center text-muted small">
            {{ $hasActiveFilter ? 'Tidak ada data booking yang sesuai dengan filter.' : 'Belum ada data booking di sistem.' }}
        </div>
    @endif
</section>
@endsection
