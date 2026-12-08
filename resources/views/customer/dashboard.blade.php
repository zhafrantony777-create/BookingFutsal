@extends('layouts.customer')

@section('title', 'Beranda Pelanggan - BookingFutsal')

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
        font-weight: 600;
    }

    .bf-btn-lime {
        background-color: var(--bf-lime);
        border-color: var(--bf-lime);
        color: var(--bf-green-dark);
        font-weight: 700;
        border-radius: 0.55rem;
        padding: 0.65rem 1.25rem;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .bf-btn-lime:hover,
    .bf-btn-lime:focus {
        background-color: var(--bf-lime-hover);
        border-color: var(--bf-lime-hover);
        color: var(--bf-green-dark);
    }

    .bf-btn-dark-outline {
        border: 1px solid var(--bf-green-dark);
        color: var(--bf-green-dark);
        background-color: transparent;
        font-weight: 600;
        border-radius: 0.5rem;
        padding: 0.45rem 0.9rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .bf-btn-dark-outline:hover,
    .bf-btn-dark-outline:focus {
        background-color: var(--bf-green-dark);
        color: var(--bf-surface);
    }

    .bf-stat-card {
        background-color: var(--bf-surface);
        border: 1px solid var(--bf-border);
        border-radius: 0.75rem;
        height: 100%;
    }

    .bf-stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 0.55rem;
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

    .bf-section-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--bf-green-dark);
    }

    .bf-empty-state {
        padding: 2.25rem 1.25rem;
        text-align: center;
    }

    .bf-empty-icon {
        width: 52px;
        height: 52px;
        border-radius: 0.75rem;
        background-color: var(--bf-bg-light);
        color: var(--bf-green-dark);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.875rem;
    }

    .bf-court-thumb {
        height: 170px;
        background-color: #E7ECE5;
        object-fit: cover;
        width: 100%;
    }

    .bf-court-placeholder {
        height: 170px;
        background: linear-gradient(135deg, #1A3A2E 0%, #142D24 100%);
        color: var(--bf-lime);
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>
@endpush

@section('content')
{{-- 1. Hero Banner --}}
<section class="bf-hero p-4 p-md-5 mb-4 shadow-sm">
    <div class="bf-hero-accent" aria-hidden="true"></div>
    <div class="row align-items-center g-4 position-relative">
        <div class="col-12 col-lg-8">
            <span class="bf-hero-eyebrow mb-3">
                <span>Halo, {{ $user->name }}</span>
            </span>

            <h1 class="h2 fw-bold mb-2 text-white">
                Siap Bertanding di Lapangan Favoritmu?
            </h1>

            <p class="text-white-50 mb-4" style="max-width: 56ch;">
                Kelola jadwal main futsal, pantau status pembayaran, dan temukan lapangan terbaik dengan cepat dalam satu beranda.
            </p>

            <a href="{{ $courtsUrl }}" class="btn bf-btn-lime d-inline-flex align-items-center gap-2">
                <span>Cari Lapangan</span>
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8"/>
                </svg>
            </a>
        </div>

        <div class="col-12 col-lg-4">
            <div class="rounded-3 p-3" style="background-color: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.12);">
                <div class="small text-white-50 mb-1">Akun Pelanggan</div>
                <div class="fw-bold text-white fs-6 mb-2">{{ $user->name }}</div>
                <div class="small text-white-50 d-flex align-items-center justify-content-between pt-2 border-top border-white border-opacity-10">
                    <span>No. Telepon</span>
                    <span class="text-white fw-semibold">{{ $user->phone ?? '-' }}</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 2. Ringkasan Aktivitas --}}
<section class="mb-4" aria-labelledby="ringkasan-aktivitas-heading">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 id="ringkasan-aktivitas-heading" class="bf-section-title mb-0">Ringkasan Aktivitas</h2>
        @if (! $hasBookingsDataSource)
            <span class="small text-muted">Data diperbarui otomatis saat pemesanan tersedia</span>
        @endif
    </div>

    <div class="row g-3">
        <div class="col-6 col-lg-3">
            <div class="bf-stat-card p-3 p-md-4 shadow-sm">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <span class="small fw-semibold text-muted">Pesanan Aktif</span>
                    <span class="bf-stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/>
                        </svg>
                    </span>
                </div>
                <div class="bf-stat-value">{{ $summary['active_orders'] }}</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="bf-stat-card p-3 p-md-4 shadow-sm">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <span class="small fw-semibold text-muted">Menunggu Pembayaran</span>
                    <span class="bf-stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M0 3a2 2 0 0 1 2-2h13.5a.5.5 0 0 1 0 1H15v2a1 1 0 0 1 1 1v8.5a1.5 1.5 0 0 1-1.5 1.5h-12A2.5 2.5 0 0 1 0 12.5zm1 1.732V12.5A1.5 1.5 0 0 0 2.5 14h12a.5.5 0 0 0 .5-.5V5H2a2 2 0 0 1-1-.268M1 3a1 1 0 0 0 1 1h12V2H2a1 1 0 0 0-1 1"/>
                        </svg>
                    </span>
                </div>
                <div class="bf-stat-value">{{ $summary['pending_payment'] }}</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="bf-stat-card p-3 p-md-4 shadow-sm">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <span class="small fw-semibold text-muted">Menunggu Konfirmasi</span>
                    <span class="bf-stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z"/>
                            <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0"/>
                        </svg>
                    </span>
                </div>
                <div class="bf-stat-value">{{ $summary['pending_confirmation'] }}</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="bf-stat-card p-3 p-md-4 shadow-sm">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <span class="small fw-semibold text-muted">Total Pemesanan</span>
                    <span class="bf-stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M5 10.5a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5m0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5"/>
                            <path d="M3 0h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2v-1h1v1a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v1H1V2a2 2 0 0 1 2-2"/>
                        </svg>
                    </span>
                </div>
                <div class="bf-stat-value">{{ $summary['total_orders'] }}</div>
            </div>
        </div>
    </div>
</section>

{{-- 3. Pesanan Terdekat --}}
<section class="mb-4" aria-labelledby="pesanan-terdekat-heading">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 id="pesanan-terdekat-heading" class="bf-section-title mb-0">Pesanan Terdekat</h2>
    </div>

    <div class="bf-card shadow-sm overflow-hidden">
        @if ($upcomingBookings->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Kode Booking</th>
                            <th>Lapangan</th>
                            <th>Tanggal</th>
                            <th>Jam</th>
                            <th>Total Harga</th>
                            <th>Status</th>
                            @if ($bookingDetailRouteName)
                                <th class="text-end pe-4">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($upcomingBookings as $booking)
                            <tr>
                                <td class="ps-4 fw-semibold">{{ $booking['booking_code'] }}</td>
                                <td>{{ $booking['court_name'] }}</td>
                                <td>{{ $booking['date_label'] }}</td>
                                <td>{{ $booking['time_label'] }}</td>
                                <td class="fw-semibold">
                                    @if ($booking['total_price'] !== null)
                                        Rp {{ number_format($booking['total_price'], 0, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $booking['status_badge_class'] }}">
                                        {{ $booking['status_label'] }}
                                    </span>
                                </td>
                                @if ($bookingDetailRouteName)
                                    <td class="text-end pe-4">
                                        <a href="{{ route($bookingDetailRouteName, $booking['id']) }}" class="btn btn-sm bf-btn-dark-outline">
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
                <div class="bf-empty-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M4 .5a.5.5 0 0 0-1 0V1H2a2 2 0 0 0-2 2v1h16V3a2 2 0 0 0-2-2h-1V.5a.5.5 0 0 0-1 0V1H4zM16 14V5H0v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2m-5.146-5.146-3 3a.5.5 0 0 1-.708 0l-1.5-1.5a.5.5 0 0 1 .708-.708L7.5 10.793l2.646-2.647a.5.5 0 0 1 .708.708"/>
                    </svg>
                </div>
                <h3 class="h6 fw-bold mb-1">Belum ada pesanan terdekat</h3>
                <p class="text-muted small mb-3">
                    Anda belum memiliki jadwal pertandingan yang akan datang. Mulai cari lapangan untuk memesan jadwal bermain.
                </p>
                <a href="{{ $courtsUrl }}" class="btn bf-btn-lime btn-sm">
                    Cari Lapangan
                </a>
            </div>
        @endif
    </div>
</section>

{{-- 4. Lapangan Tersedia --}}
<section id="lapangan-tersedia" aria-labelledby="lapangan-tersedia-heading">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 id="lapangan-tersedia-heading" class="bf-section-title mb-0">Lapangan Tersedia</h2>
        @if ($hasCourtsRoute)
            <a href="{{ $courtsUrl }}" class="btn btn-sm bf-btn-dark-outline">
                Lihat Semua Lapangan
            </a>
        @endif
    </div>

    @if ($availableCourts->isNotEmpty())
        <div class="row g-3">
            @foreach ($availableCourts as $court)
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="bf-card shadow-sm overflow-hidden h-100 d-flex flex-column">
                        @if ($court['photo_url'])
                            <img src="{{ $court['photo_url'] }}" alt="{{ $court['name'] }}" class="bf-court-thumb">
                        @else
                            <div class="bf-court-placeholder" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
                                    <path d="m8 4.43-2.61 1.9 1 3.07h3.22l1-3.07zm0-1.93 3.74 2.72L10.3 9.6H5.7L4.26 5.22z"/>
                                </svg>
                            </div>
                        @endif

                        <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                <h3 class="h6 fw-bold mb-0">{{ $court['name'] }}</h3>
                                <span class="badge text-bg-success">{{ $court['status_label'] }}</span>
                            </div>

                            <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between">
                                <span class="small text-muted">Harga / Jam</span>
                                <span class="fw-bold" style="color: var(--bf-green-dark);">
                                    @if ($court['price_per_hour'] !== null)
                                        Rp {{ number_format($court['price_per_hour'], 0, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="bf-card shadow-sm bf-empty-state">
            <div class="bf-empty-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
                    <path d="m8 4.43-2.61 1.9 1 3.07h3.22l1-3.07zm0-1.93 3.74 2.72L10.3 9.6H5.7L4.26 5.22z"/>
                </svg>
            </div>
            <h3 class="h6 fw-bold mb-1">Belum ada lapangan tersedia</h3>
            <p class="text-muted small mb-0">
                Daftar lapangan futsal aktif akan ditampilkan di sini setelah data lapangan ditambahkan.
            </p>
        </div>
    @endif
</section>
@endsection
