@extends('layouts.staff')

@section('title', 'Dashboard BookingFutsal')
@section('page-title', 'Dashboard BookingFutsal')

@push('styles')
<style>
    .bf-hero {
        background: linear-gradient(135deg, var(--bf-green-dark) 0%, #1D3E32 100%);
        border-radius: 0.875rem;
        color: var(--bf-surface);
        position: relative;
        overflow: hidden;
    }

    .bf-hero-accent {
        position: absolute;
        top: -40px;
        right: -40px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(139, 207, 69, 0.22) 0%, rgba(139, 207, 69, 0) 70%);
        pointer-events: none;
    }

    .bf-hero-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background-color: rgba(139, 207, 69, 0.16);
        color: var(--bf-lime);
        border: 1px solid rgba(139, 207, 69, 0.35);
        border-radius: 0.5rem;
        padding: 0.3rem 0.75rem;
        font-size: 0.825rem;
        font-weight: 700;
    }

    .bf-stat-card {
        background-color: var(--bf-surface);
        border: 1px solid var(--bf-border);
        border-radius: 0.75rem;
        height: 100%;
    }

    .bf-stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 0.6rem;
        background-color: rgba(139, 207, 69, 0.18);
        color: var(--bf-green-dark);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .bf-stat-value {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--bf-green-dark);
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }

    .bf-stat-value-revenue {
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--bf-green-dark);
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }

    .bf-section-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--bf-green-dark);
    }

    .bf-live-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background-color: rgba(139, 207, 69, 0.2);
        color: var(--bf-green-dark);
        border: 1px solid rgba(20, 45, 36, 0.16);
        border-radius: 0.45rem;
        padding: 0.25rem 0.6rem;
        font-size: 0.78rem;
        font-weight: 700;
    }

    .bf-live-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #198754;
        display: inline-block;
    }

    .bf-table th {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--bf-text-muted);
        font-weight: 700;
        white-space: nowrap;
    }

    .bf-table td {
        font-size: 0.9rem;
        vertical-align: middle;
    }

    .bf-empty-state {
        padding: 2rem 1.25rem;
        text-align: center;
    }
</style>
@endpush

@section('content')
@php
    $tz = \App\Models\Booking::TIMEZONE;
@endphp

{{-- Header Dashboard --}}
<section class="bf-hero p-4 p-lg-5 mb-4 shadow-sm">
    <div class="bf-hero-accent" aria-hidden="true"></div>
    <div class="row align-items-center g-4 position-relative">
        <div class="col-12 col-xl-8">
            <span class="bf-hero-eyebrow mb-3">
                <span>{{ $todayLabel }}</span>
                <span>&bull;</span>
                <span>{{ $now->format('H:i') }} WIB</span>
            </span>

            <h1 class="h2 fw-bold mb-2 text-white">
                Dashboard BookingFutsal
            </h1>

            <p class="text-white-50 mb-0" style="max-width: 62ch;">
                Ringkasan operasional harian lapangan futsal, jadwal pemakaian hari ini, dan aktivitas transaksi terbaru.
            </p>
        </div>

        <div class="col-12 col-xl-4">
            <div class="rounded-3 p-3" style="background-color: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.14);">
                <div class="small text-white-50 mb-1">Pengguna Aktif</div>
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <span class="fw-bold text-white fs-6 text-truncate">{{ $user->name }}</span>
                    <span class="badge" style="background-color: var(--bf-lime); color: var(--bf-green-dark);">
                        {{ $roleLabel }}
                    </span>
                </div>
                <div class="pt-2 border-top border-white border-opacity-10 d-flex align-items-center justify-content-between small">
                    <span class="text-white-50">Hak Akses</span>
                    <span class="text-white fw-semibold">
                        {{ $user->isAdmin() ? 'Administrator Penuh' : 'Operasional Kasir' }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 4 Kartu Ringkasan --}}
<section class="mb-4" aria-labelledby="ringkasan-operasional-heading">
    <h2 id="ringkasan-operasional-heading" class="visually-hidden">Ringkasan Operasional Hari Ini</h2>

    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bf-stat-card p-3 p-md-4 shadow-sm">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <span class="small fw-semibold text-muted">Total Booking Hari Ini</span>
                    <span class="bf-stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/>
                        </svg>
                    </span>
                </div>
                <div class="bf-stat-value mb-1">{{ number_format($summary['today_bookings_count'], 0, ',', '.') }}</div>
                <div class="small text-muted">Jadwal mulai tanggal hari ini</div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bf-stat-card p-3 p-md-4 shadow-sm">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <span class="small fw-semibold text-muted">Booking Menunggu Konfirmasi</span>
                    <span class="bf-stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z"/>
                            <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0"/>
                        </svg>
                    </span>
                </div>
                <div class="bf-stat-value mb-1">{{ number_format($summary['pending_confirmation_count'], 0, ',', '.') }}</div>
                <div class="small text-muted">Menunggu keputusan Admin/Kasir</div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bf-stat-card p-3 p-md-4 shadow-sm">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <span class="small fw-semibold text-muted">Pembayaran Menunggu Verifikasi</span>
                    <span class="bf-stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M0 3a2 2 0 0 1 2-2h13.5a.5.5 0 0 1 0 1H15v2a1 1 0 0 1 1 1v8.5a1.5 1.5 0 0 1-1.5 1.5h-12A2.5 2.5 0 0 1 0 12.5zm1 1.732V12.5A1.5 1.5 0 0 0 2.5 14h12a.5.5 0 0 0 .5-.5V5H2a2 2 0 0 1-1-.268M1 3a1 1 0 0 0 1 1h12V2H2a1 1 0 0 0-1 1"/>
                        </svg>
                    </span>
                </div>
                <div class="bf-stat-value mb-1">{{ number_format($summary['pending_verification_payments_count'], 0, ',', '.') }}</div>
                <div class="small text-muted">Transfer bank menunggu verifikasi</div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="bf-stat-card p-3 p-md-4 shadow-sm">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <span class="small fw-semibold text-muted">Total Pendapatan Hari Ini</span>
                    <span class="bf-stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M4 10.781c.148 1.667 1.513 2.85 3.591 3.003V15h1.043v-1.216c2.27-.179 3.678-1.438 3.678-3.3 0-1.59-.947-2.51-2.956-3.028l-.722-.187V3.467c1.122.11 1.879.714 2.07 1.616h1.47c-.166-1.6-1.54-2.748-3.54-2.875V1H7.591v1.233c-1.939.23-3.27 1.472-3.27 3.156 0 1.454.966 2.483 2.661 2.917l.61.162v4.031c-1.149-.17-1.94-.8-2.131-1.718zm3.391-3.836c-1.043-.263-1.6-.825-1.6-1.616 0-.944.704-1.641 1.8-1.828v3.495l-.2-.05zm1.591 1.872c1.287.323 1.852.859 1.852 1.769 0 1.097-.826 1.828-2.2 1.939V8.73z"/>
                        </svg>
                    </span>
                </div>
                <div class="bf-stat-value-revenue mb-1">Rp {{ number_format($summary['today_revenue'], 0, ',', '.') }}</div>
                <div class="small text-muted">Pembayaran terverifikasi hari ini</div>
            </div>
        </div>
    </div>
</section>

{{-- Lapangan Sedang Digunakan + Jadwal Lapangan Hari Ini --}}
<div class="row g-4 mb-4">
    <div class="col-12 col-xl-4">
        <section class="bf-card shadow-sm h-100 d-flex flex-column" aria-labelledby="lapangan-digunakan-heading">
            <div class="p-3 p-md-4 border-bottom d-flex align-items-center justify-content-between gap-2">
                <div>
                    <h2 id="lapangan-digunakan-heading" class="bf-section-title mb-1">Lapangan Sedang Digunakan</h2>
                    <div class="small text-muted">
                        {{ $activeCourtsCount }} dari {{ $totalActiveCourtsCount }} lapangan aktif
                    </div>
                </div>
                <span class="bf-live-pill">
                    <span class="bf-live-dot" aria-hidden="true"></span>
                    <span>{{ $activeCourtsCount }} Aktif</span>
                </span>
            </div>

            <div class="p-3 p-md-4 flex-grow-1">
                @if ($activeCourtBookings->isNotEmpty())
                    <div class="d-flex flex-column gap-3">
                        @foreach ($activeCourtBookings as $activeBooking)
                            @php
                                $activeStart = $activeBooking->start_at?->copy()->timezone($tz);
                                $activeEnd = $activeBooking->end_at?->copy()->timezone($tz);
                            @endphp
                            <div class="p-3 rounded-3 border" style="background-color: var(--bf-bg-light); border-color: var(--bf-border);">
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                                    <div class="fw-bold" style="color: var(--bf-green-dark);">
                                        {{ $activeBooking->court?->name ?? 'Lapangan #'.$activeBooking->court_id }}
                                    </div>
                                    <span class="badge {{ $activeBooking->statusBadgeClass() }}">
                                        {{ $activeBooking->statusLabel() }}
                                    </span>
                                </div>
                                <div class="small fw-semibold mb-1">
                                    {{ $activeStart?->format('H:i') }} &ndash; {{ $activeEnd?->format('H:i') }} WIB
                                </div>
                                <div class="small text-muted d-flex flex-wrap justify-content-between gap-2">
                                    <span>{{ $activeBooking->booking_code }}</span>
                                    <span>{{ $activeBooking->user?->name ?? '-' }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="bf-empty-state">
                        <div class="fw-semibold mb-1" style="color: var(--bf-green-dark);">Tidak ada lapangan digunakan saat ini</div>
                        <p class="small text-muted mb-0">
                            Lapangan dengan booking sah yang sedang berlangsung pada jam {{ $now->format('H:i') }} WIB akan tampil di sini.
                        </p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-8">
        <section class="bf-card shadow-sm h-100 d-flex flex-column overflow-hidden" aria-labelledby="jadwal-hari-ini-heading">
            <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h2 id="jadwal-hari-ini-heading" class="bf-section-title mb-1">Jadwal Lapangan Hari Ini</h2>
                    <div class="small text-muted">Diurutkan berdasarkan waktu mulai ({{ $todayLabel }})</div>
                </div>
                <span class="badge text-bg-light border">
                    {{ $todaySchedule->count() }} Jadwal
                </span>
            </div>

            @if ($todaySchedule->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-hover bf-table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Lapangan</th>
                                <th>Kode Booking</th>
                                <th>Pelanggan</th>
                                <th>Mulai</th>
                                <th>Selesai</th>
                                <th>Durasi</th>
                                <th class="pe-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($todaySchedule as $scheduleBooking)
                                @php
                                    $scheduleStart = $scheduleBooking->start_at?->copy()->timezone($tz);
                                    $scheduleEnd = $scheduleBooking->end_at?->copy()->timezone($tz);
                                @endphp
                                <tr>
                                    <td class="ps-4 fw-semibold">{{ $scheduleBooking->court?->name ?? '-' }}</td>
                                    <td class="fw-medium">{{ $scheduleBooking->booking_code }}</td>
                                    <td>{{ $scheduleBooking->user?->name ?? '-' }}</td>
                                    <td>{{ $scheduleStart?->format('H:i') ?? '-' }}</td>
                                    <td>{{ $scheduleEnd?->format('H:i') ?? '-' }}</td>
                                    <td>{{ $scheduleBooking->duration }} jam</td>
                                    <td class="pe-4">
                                        <span class="badge {{ $scheduleBooking->statusBadgeClass() }}">
                                            {{ $scheduleBooking->statusLabel() }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="bf-empty-state my-auto">
                    <div class="fw-semibold mb-1" style="color: var(--bf-green-dark);">Belum ada jadwal lapangan hari ini</div>
                    <p class="small text-muted mb-0">
                        Belum terdapat booking yang dijadwalkan mulai pada tanggal {{ $todayLabel }}.
                    </p>
                </div>
            @endif
        </section>
    </div>
</div>

{{-- Booking Terbaru --}}
<section class="bf-card shadow-sm overflow-hidden mb-4" aria-labelledby="booking-terbaru-heading">
    <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 id="booking-terbaru-heading" class="bf-section-title mb-1">Booking Terbaru</h2>
            <div class="small text-muted">Maksimal 5 booking terbaru yang masuk ke sistem</div>
        </div>
        <span class="badge text-bg-light border">5 Terbaru</span>
    </div>

    @if ($recentBookings->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-hover bf-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Kode Booking</th>
                        <th>Pelanggan</th>
                        <th>Lapangan</th>
                        <th>Tanggal &amp; Waktu</th>
                        <th>Total Harga</th>
                        <th class="{{ $hasStaffBookingDetailRoute ? '' : 'pe-4' }}">Status Booking</th>
                        @if ($hasStaffBookingDetailRoute)
                            <th class="text-end pe-4">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentBookings as $booking)
                        @php
                            $bookingStart = $booking->start_at?->copy()->timezone($tz);
                            $bookingEnd = $booking->end_at?->copy()->timezone($tz);
                        @endphp
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $booking->booking_code }}</td>
                            <td>{{ $booking->user?->name ?? '-' }}</td>
                            <td>{{ $booking->court?->name ?? '-' }}</td>
                            <td>
                                @if ($bookingStart && $bookingEnd)
                                    <div>{{ $bookingStart->format('d/m/Y') }}</div>
                                    <div class="small text-muted">{{ $bookingStart->format('H:i') }} &ndash; {{ $bookingEnd->format('H:i') }} WIB</div>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="fw-semibold">Rp {{ number_format((int) $booking->total_price, 0, ',', '.') }}</td>
                            <td class="{{ $hasStaffBookingDetailRoute ? '' : 'pe-4' }}">
                                <span class="badge {{ $booking->statusBadgeClass() }}">
                                    {{ $booking->statusLabel() }}
                                </span>
                            </td>
                            @if ($hasStaffBookingDetailRoute)
                                <td class="text-end pe-4">
                                    <a href="{{ route('staff.bookings.show', $booking) }}" class="btn btn-sm btn-outline-secondary">
                                        Detail
                                    </a>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="bf-empty-state">
            <div class="fw-semibold mb-1" style="color: var(--bf-green-dark);">Belum ada data booking</div>
            <p class="small text-muted mb-0">
                Daftar booking terbaru akan tampil di sini setelah pelanggan membuat pesanan.
            </p>
        </div>
    @endif
</section>

{{-- Transaksi Terbaru --}}
<section class="bf-card shadow-sm overflow-hidden" aria-labelledby="transaksi-terbaru-heading">
    <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 id="transaksi-terbaru-heading" class="bf-section-title mb-1">Transaksi Terbaru</h2>
            <div class="small text-muted">Maksimal 5 transaksi pembayaran terbaru</div>
        </div>
        <span class="badge text-bg-light border">5 Terbaru</span>
    </div>

    @if ($recentPayments->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-hover bf-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Kode Pembayaran</th>
                        <th>Kode Booking</th>
                        <th>Pelanggan</th>
                        <th>Jenis Pembayaran</th>
                        <th>Metode</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th class="pe-4">Waktu Transaksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentPayments as $payment)
                        @php
                            $transactionTime = ($payment->verified_at ?? $payment->paid_at ?? $payment->created_at)
                                ?->copy()
                                ->timezone($tz);
                        @endphp
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $payment->payment_code }}</td>
                            <td>{{ $payment->booking?->booking_code ?? '-' }}</td>
                            <td>{{ $payment->user?->name ?? '-' }}</td>
                            <td>{{ $payment->typeLabel() }}</td>
                            <td>{{ $payment->methodLabel() }}</td>
                            <td class="fw-semibold">Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $payment->statusBadgeClass() }}">
                                    {{ $payment->statusLabel() }}
                                </span>
                            </td>
                            <td class="pe-4">
                                @if ($transactionTime)
                                    <div>{{ $transactionTime->format('d/m/Y') }}</div>
                                    <div class="small text-muted">{{ $transactionTime->format('H:i') }} WIB</div>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="bf-empty-state">
            <div class="fw-semibold mb-1" style="color: var(--bf-green-dark);">Belum ada transaksi pembayaran</div>
            <p class="small text-muted mb-0">
                Data pembayaran transfer maupun bayar di tempat terbaru akan tampil di sini.
            </p>
        </div>
    @endif
</section>
@endsection
