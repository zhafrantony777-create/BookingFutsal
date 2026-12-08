@extends('layouts.staff')

@section('title', 'Jadwal Lapangan - BookingFutsal')
@section('page-title', 'Jadwal Lapangan')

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
    $todayDate = \Illuminate\Support\Carbon::now($tz)->toDateString();
@endphp

<section class="bf-page-header p-4 mb-4 shadow-sm">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1 text-white">Jadwal Lapangan</h1>
            <p class="text-white-50 small mb-0">
                Jadwal seluruh lapangan pada tanggal <strong>{{ $selectedDateLabel }}</strong> (WIB) &bull; {{ $totalBookingsOnDate }} booking.
            </p>
        </div>
        <a href="{{ route('staff.bookings.index') }}" class="btn bf-btn-lime btn-sm px-3 py-2">
            Semua Booking
        </a>
    </div>
</section>

{{-- Pilih Tanggal --}}
<section class="bf-card p-3 p-md-4 shadow-sm mb-4" aria-labelledby="pilih-tanggal-heading">
    <h2 id="pilih-tanggal-heading" class="visually-hidden">Pilih Tanggal Jadwal</h2>

    <form method="GET" action="{{ route('staff.bookings.schedule') }}" class="row g-3 align-items-end">
        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
            <label for="schedule-date" class="form-label small fw-semibold text-muted mb-1">Tanggal Jadwal</label>
            <input
                type="date"
                id="schedule-date"
                name="date"
                value="{{ $selectedDate }}"
                class="form-control"
            >
        </div>

        <div class="col-12 col-sm-6 col-md-5 col-lg-4 d-flex gap-2">
            <button type="submit" class="btn bf-btn-dark">
                Tampilkan Jadwal
            </button>
            @if ($selectedDate !== $todayDate)
                <a href="{{ route('staff.bookings.schedule') }}" class="btn btn-outline-secondary">
                    Hari Ini
                </a>
            @endif
        </div>
    </form>
</section>

{{-- Jadwal Dikelompokkan per Lapangan --}}
@if ($courts->isEmpty())
    <div class="bf-card p-5 text-center shadow-sm">
        <div class="fw-bold mb-1" style="color: var(--bf-green-dark);">Belum ada data lapangan</div>
        <p class="small text-muted mb-0">
            Data jadwal akan tampil setelah lapangan futsal ditambahkan ke sistem.
        </p>
    </div>
@else
    <div class="d-flex flex-column gap-4">
        @foreach ($courts as $court)
            @php
                $courtBookings = $bookingsByCourt->get($court->id, collect());
                $courtStatusLabel = match ($court->status) {
                    \App\Models\Court::STATUS_ACTIVE => 'Aktif',
                    \App\Models\Court::STATUS_MAINTENANCE => 'Perawatan',
                    default => 'Tidak Aktif',
                };
                $courtStatusBadge = match ($court->status) {
                    \App\Models\Court::STATUS_ACTIVE => 'text-bg-success',
                    \App\Models\Court::STATUS_MAINTENANCE => 'text-bg-warning',
                    default => 'text-bg-secondary',
                };
            @endphp

            <section class="bf-card shadow-sm overflow-hidden" aria-labelledby="court-schedule-{{ $court->id }}">
                <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h2 id="court-schedule-{{ $court->id }}" class="h6 fw-bold mb-0" style="color: var(--bf-green-dark);">
                                {{ $court->name }}
                            </h2>
                            <span class="badge {{ $courtStatusBadge }}">{{ $courtStatusLabel }}</span>
                        </div>
                        <div class="small text-muted mt-1">
                            Tarif: Rp {{ number_format((int) $court->price_per_hour, 0, ',', '.') }} / jam
                        </div>
                    </div>

                    <span class="badge text-bg-light border">
                        {{ $courtBookings->count() }} Jadwal
                    </span>
                </div>

                @if ($courtBookings->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-hover bf-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Waktu</th>
                                    <th>Durasi</th>
                                    <th>Kode Booking</th>
                                    <th>Pelanggan</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($courtBookings as $booking)
                                    @php
                                        $startAt = $booking->start_at?->copy()->timezone($tz);
                                        $endAt = $booking->end_at?->copy()->timezone($tz);
                                    @endphp
                                    <tr>
                                        <td class="ps-4 fw-semibold">
                                            {{ $startAt?->format('H:i') ?? '-' }} &ndash; {{ $endAt?->format('H:i') ?? '-' }} WIB
                                        </td>
                                        <td>{{ $booking->duration }} jam</td>
                                        <td class="fw-bold" style="color: var(--bf-green-dark);">
                                            {{ $booking->booking_code }}
                                        </td>
                                        <td>
                                            <div class="fw-medium">{{ $booking->user?->name ?? '-' }}</div>
                                            @if ($booking->user?->phone)
                                                <div class="small text-muted">{{ $booking->user->phone }}</div>
                                            @endif
                                        </td>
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
                @else
                    <div class="p-4 text-center text-muted small">
                        Belum ada booking pada {{ $court->name }} untuk tanggal {{ $selectedDateLabel }}.
                    </div>
                @endif
            </section>
        @endforeach
    </div>
@endif
@endsection
