@extends('layouts.customer')

@section('title', 'Pesanan Saya - BookingFutsal')

@push('styles')
<style>
    .bf-orders-hero {
        background: linear-gradient(135deg, var(--bf-green-dark) 0%, #1D3E32 100%);
        border-radius: 16px;
        color: #FFFFFF;
        position: relative;
        overflow: hidden;
    }

    .bf-orders-hero-glow {
        position: absolute;
        top: -50px;
        right: -50px;
        width: 210px;
        height: 210px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(139, 207, 69, 0.22) 0%, rgba(139, 207, 69, 0) 70%);
        pointer-events: none;
    }

    .bf-btn-lime {
        background-color: var(--bf-lime);
        border-color: var(--bf-lime);
        color: var(--bf-green-dark);
        font-weight: 700;
        border-radius: 10px;
        padding: 0.6rem 1.15rem;
    }

    .bf-btn-lime:hover,
    .bf-btn-lime:focus {
        background-color: var(--bf-lime-hover);
        border-color: var(--bf-lime-hover);
        color: var(--bf-green-dark);
    }

    .bf-btn-dark-outline {
        border: 1.5px solid var(--bf-green-dark);
        color: var(--bf-green-dark);
        background-color: transparent;
        font-weight: 600;
        border-radius: 10px;
        padding: 0.5rem 1rem;
    }

    .bf-btn-dark-outline:hover,
    .bf-btn-dark-outline:focus {
        background-color: var(--bf-green-dark);
        color: #FFFFFF;
    }

    .bf-filter-btn {
        border: 1px solid var(--bf-border);
        background-color: #FFFFFF;
        color: var(--bf-text-dark);
        border-radius: 10px;
        padding: 0.48rem 0.85rem;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .bf-filter-btn:hover {
        border-color: var(--bf-green-dark);
        background-color: var(--bf-bg-light);
        color: var(--bf-green-dark);
    }

    .bf-filter-btn.is-active {
        background-color: var(--bf-green-dark);
        border-color: var(--bf-green-dark);
        color: #FFFFFF;
    }

    .bf-filter-count {
        background-color: var(--bf-bg-light);
        color: var(--bf-green-dark);
        border-radius: 6px;
        padding: 0.1rem 0.45rem;
        font-size: 0.75rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .bf-filter-btn.is-active .bf-filter-count {
        background-color: var(--bf-lime);
        color: var(--bf-green-dark);
    }

    .bf-order-card {
        background-color: #FFFFFF;
        border: 1px solid var(--bf-border);
        border-radius: 14px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .bf-order-card:hover {
        border-color: #C7D4C3;
        box-shadow: 0 10px 24px rgba(20, 45, 36, 0.06);
    }

    .bf-metric-box {
        background-color: var(--bf-bg-light);
        border: 1px solid var(--bf-border);
        border-radius: 10px;
        padding: 0.65rem 0.8rem;
        height: 100%;
    }

    .bf-metric-label {
        font-size: 0.75rem;
        color: var(--bf-text-muted);
        margin-bottom: 0.15rem;
    }

    .bf-metric-value {
        font-weight: 700;
        color: var(--bf-green-dark);
        font-size: 0.94rem;
        font-variant-numeric: tabular-nums;
    }
</style>
@endpush

@section('content')
<section class="bf-orders-hero p-4 p-md-5 mb-4 shadow-sm">
    <div class="bf-orders-hero-glow" aria-hidden="true"></div>
    <div class="row align-items-center g-3 position-relative">
        <div class="col-12 col-lg-8">
            <h1 class="h3 fw-bold text-white mb-2">Pesanan Saya</h1>
            <p class="text-white-50 mb-0" style="max-width: 58ch;">
                Pantau seluruh pesanan lapangan futsal yang masih aktif atau memerlukan tindakan, termasuk status pembayaran terakhir, sisa tagihan, dan konfirmasi jadwal.
            </p>
        </div>
        <div class="col-12 col-lg-4 text-lg-end">
            <a href="{{ route('customer.courts.index') }}" class="btn bf-btn-lime">
                Pesan Lapangan Baru
            </a>
        </div>
    </div>
</section>

<section class="mb-4" aria-label="Filter Status Pesanan">
    <div class="d-flex flex-wrap gap-2">
        @foreach ($filterOptions as $filterKey => $filterLabel)
            <a
                href="{{ $filterKey === 'all' ? route('customer.bookings.index') : route('customer.bookings.index', ['status' => $filterKey]) }}"
                class="bf-filter-btn {{ $activeFilter === $filterKey ? 'is-active' : '' }}"
            >
                <span>{{ $filterLabel }}</span>
                <span class="bf-filter-count">{{ $filterCounts[$filterKey] ?? 0 }}</span>
            </a>
        @endforeach
    </div>
</section>

@if ($bookings->isNotEmpty())
    <div class="d-flex flex-column gap-3 mb-4">
        @foreach ($bookings as $booking)
            @php
                $startJakarta = $booking->start_at->copy()->timezone(\App\Models\Booking::TIMEZONE);
                $endJakarta = $booking->end_at->copy()->timezone(\App\Models\Booking::TIMEZONE);
                $expiresJakarta = $booking->payment_expires_at?->copy()->timezone(\App\Models\Booking::TIMEZONE);
                $latestPayment = $booking->payments->first();
                $verifiedPaidAmount = $booking->verifiedPaidAmount();
                $remainingAmount = $booking->computedRemainingAmount();
            @endphp

            <article class="bf-order-card p-3 p-md-4 shadow-sm">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 pb-3 mb-3 border-bottom">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="fw-bold fs-5" style="color: var(--bf-green-dark);">{{ $booking->booking_code }}</span>
                            <span class="badge {{ $booking->statusBadgeClass() }} px-2 py-1">
                                {{ $booking->statusLabel() }}
                            </span>
                        </div>
                        <div class="small text-muted">
                            Dibuat pada {{ $booking->created_at->copy()->timezone(\App\Models\Booking::TIMEZONE)->locale('id')->translatedFormat('d M Y, H.i') }} WIB
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="{{ route('customer.bookings.show', $booking) }}" class="btn btn-sm bf-btn-dark-outline">
                            Detail Pesanan
                        </a>
                    </div>
                </div>

                <div class="row g-3 align-items-stretch mb-3">
                    <div class="col-12 col-lg-5">
                        <div class="bf-metric-box">
                            <div class="bf-metric-label">Lapangan &amp; Jadwal Bermain</div>
                            <div class="fw-bold mb-1" style="color: var(--bf-green-dark);">
                                {{ $booking->court?->name ?? '-' }}
                            </div>
                            <div class="small text-dark fw-medium">
                                {{ $startJakarta->locale('id')->translatedFormat('l, d F Y') }}
                            </div>
                            <div class="small text-muted">
                                {{ $startJakarta->format('H.i') }} – {{ $endJakarta->format('H.i') }} WIB ({{ $booking->duration }} jam)
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-7">
                        <div class="row g-2 h-100">
                            <div class="col-6 col-sm-3">
                                <div class="bf-metric-box">
                                    <div class="bf-metric-label">Total Harga</div>
                                    <div class="bf-metric-value">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="bf-metric-box">
                                    <div class="bf-metric-label">Terbayar (Terverifikasi)</div>
                                    <div class="bf-metric-value">Rp {{ number_format($verifiedPaidAmount, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="bf-metric-box">
                                    <div class="bf-metric-label">Sisa Tagihan</div>
                                    <div class="bf-metric-value">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="bf-metric-box">
                                    <div class="bf-metric-label">Pembayaran Terakhir</div>
                                    @if ($latestPayment)
                                        <span class="badge {{ $latestPayment->statusBadgeClass() }} text-wrap text-start">
                                            {{ $latestPayment->statusLabel() }}
                                        </span>
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            {{ $latestPayment->methodLabel() }}
                                        </div>
                                    @else
                                        <div class="small fw-semibold text-muted">Belum ada pengajuan</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($booking->status === \App\Models\Booking::STATUS_PENDING_PAYMENT && $expiresJakarta)
                    <div class="small px-3 py-2 rounded-3" style="background-color: #FFF8E6; border: 1px solid #F3DFAA; color: #745100;">
                        Batas waktu pengajuan pembayaran hingga <strong>{{ $expiresJakarta->locale('id')->translatedFormat('d M Y, H.i') }} WIB</strong>.
                    </div>
                @elseif ($booking->status === \App\Models\Booking::STATUS_PENDING_CONFIRMATION)
                    <div class="small px-3 py-2 rounded-3" style="background-color: #E8F4FA; border: 1px solid #BDE0F0; color: #0C4A6E;">
                        @if ($latestPayment && $latestPayment->payment_method === \App\Models\Payment::METHOD_CASH)
                            Anda memilih <strong>Bayar di Tempat (Kasir)</strong>. Pembayaran belum dianggap diterima sebelum dicatat oleh Kasir saat uang diterima.
                        @else
                            Pengajuan pembayaran Anda sedang menunggu verifikasi manual oleh Admin atau Kasir.
                        @endif
                    </div>
                @elseif ($booking->status === \App\Models\Booking::STATUS_DP_PAID && $remainingAmount > 0)
                    <div class="small px-3 py-2 rounded-3" style="background-color: #EEF7E5; border: 1px solid #CFE3BA; color: #142D24;">
                        DP sudah terverifikasi. Sisa tagihan sebesar <strong>Rp {{ number_format($remainingAmount, 0, ',', '.') }}</strong> dapat dilunasi melalui halaman Detail Pesanan.
                    </div>
                @elseif ($booking->status === \App\Models\Booking::STATUS_CANCELLATION_REQUESTED)
                    <div class="small px-3 py-2 rounded-3" style="background-color: #FFF8E6; border: 1px solid #F3DFAA; color: #745100;">
                        Pengajuan pembatalan sedang menunggu konfirmasi Admin atau Kasir. Jadwal masih ditahan sampai keputusan staf diterbitkan.
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    @if ($bookings->hasPages())
        <div class="d-flex justify-content-center">
            {{ $bookings->links('pagination::bootstrap-5') }}
        </div>
    @endif
@else
    <div class="bf-card p-5 text-center shadow-sm">
        <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-3" style="width: 54px; height: 54px; background-color: var(--bf-bg-light); color: var(--bf-green-dark);">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                <path d="M4 .5a.5.5 0 0 0-1 0V1H2a2 2 0 0 0-2 2v1h16V3a2 2 0 0 0-2-2h-1V.5a.5.5 0 0 0-1 0V1H4zM16 14V5H0v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2"/>
            </svg>
        </div>
        <h2 class="h6 fw-bold mb-1" style="color: var(--bf-green-dark);">
            {{ $activeFilter === 'all' ? 'Belum ada pesanan aktif saat ini' : 'Tidak ada pesanan pada filter ini' }}
        </h2>
        <p class="small text-muted mb-3">
            {{ $activeFilter === 'all'
                ? 'Anda belum memiliki pesanan lapangan futsal yang aktif atau menunggu tindakan. Mulai pilih lapangan dan jadwal bermain Anda sekarang.'
                : 'Belum terdapat pesanan aktif dengan status yang dipilih. Coba tampilkan semua pesanan aktif.' }}
        </p>
        @if ($activeFilter !== 'all')
            <a href="{{ route('customer.bookings.index') }}" class="btn btn-sm bf-btn-dark-outline me-2">
                Tampilkan Semua
            </a>
        @endif
        <a href="{{ route('customer.courts.index') }}" class="btn btn-sm bf-btn-lime">
            Cari Lapangan
        </a>
    </div>
@endif
@endsection
