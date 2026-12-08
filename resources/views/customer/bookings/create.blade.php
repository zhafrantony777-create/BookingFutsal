@extends('layouts.customer')

@section('title', 'Pesan Lapangan - BookingFutsal')

@push('styles')
<style>
    .bf-booking-hero {
        background: linear-gradient(135deg, #142D24 0%, #1B3B2F 100%);
        border-radius: 16px;
        color: #FFFFFF;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 28px rgba(20, 45, 36, 0.12);
    }

    .bf-booking-hero-glow {
        position: absolute;
        top: -55px;
        right: -55px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(139, 207, 69, 0.22) 0%, rgba(139, 207, 69, 0) 70%);
        pointer-events: none;
    }

    .bf-court-pill {
        background-color: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 12px;
        padding: 0.75rem 1rem;
    }

    .bf-stepper {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.65rem;
    }

    .bf-step-item {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.65rem 0.85rem;
        border-radius: 12px;
        background-color: rgba(255, 255, 255, 0.07);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: rgba(255, 255, 255, 0.72);
        font-size: 0.86rem;
        font-weight: 600;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .bf-step-num {
        width: 24px;
        height: 24px;
        border-radius: 8px;
        background-color: rgba(255, 255, 255, 0.14);
        color: #FFFFFF;
        font-size: 0.78rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .bf-step-item.is-done {
        color: rgba(255, 255, 255, 0.9);
        border-color: rgba(139, 207, 69, 0.35);
    }

    .bf-step-item.is-done .bf-step-num {
        background-color: rgba(139, 207, 69, 0.25);
        color: #8BCF45;
    }

    .bf-step-item.is-active {
        background-color: #8BCF45;
        border-color: #8BCF45;
        color: #142D24;
        font-weight: 700;
    }

    .bf-step-item.is-active .bf-step-num {
        background-color: #142D24;
        color: #8BCF45;
    }

    .bf-surface-card {
        background-color: #FFFFFF;
        border: 1px solid #E1E7DF;
        border-radius: 14px;
        box-shadow: 0 6px 20px rgba(20, 45, 36, 0.05);
    }

    .bf-section-heading {
        color: #142D24;
        font-weight: 700;
        font-size: 1.08rem;
    }

    .bf-court-option {
        border: 1.5px solid #DFE5DD;
        border-radius: 12px;
        background-color: #FFFFFF;
        padding: 0.85rem 1rem;
        cursor: pointer;
        text-align: left;
        width: 100%;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .bf-court-option:hover {
        border-color: #142D24;
        background-color: #F4F6F3;
    }

    .bf-court-option.active {
        border-color: #8BCF45;
        background-color: rgba(139, 207, 69, 0.16);
        box-shadow: 0 0 0 1px #8BCF45;
    }

    .bf-calendar-nav-btn {
        border: 1px solid #D9DFD6;
        background-color: #FFFFFF;
        color: #142D24;
        border-radius: 10px;
        padding: 0.35rem 0.7rem;
        font-size: 0.84rem;
        font-weight: 600;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .bf-calendar-nav-btn:hover:not(:disabled) {
        background-color: #F4F6F3;
        border-color: #142D24;
    }

    .bf-calendar-nav-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .bf-calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 0.4rem;
    }

    .bf-calendar-weekday {
        text-align: center;
        font-size: 0.74rem;
        font-weight: 700;
        color: #67716D;
        padding: 0.35rem 0;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .bf-calendar-day {
        border: 1px solid #E2E7DF;
        border-radius: 12px;
        background-color: #FFFFFF;
        color: #252B29;
        min-height: 46px;
        font-weight: 600;
        font-size: 0.92rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0.25rem;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .bf-calendar-day:hover:not(:disabled):not(.is-selected) {
        border-color: #142D24;
        background-color: #F4F6F3;
    }

    .bf-calendar-day.is-today:not(.is-selected) {
        border: 1.5px solid #142D24;
        color: #142D24;
        font-weight: 700;
    }

    .bf-calendar-day.is-selected {
        background-color: #8BCF45;
        border-color: #77B936;
        color: #142D24;
        font-weight: 800;
        box-shadow: 0 3px 10px rgba(139, 207, 69, 0.35);
    }

    .bf-calendar-day:disabled {
        background-color: #F2F4F0;
        color: #A8B0AC;
        border-color: #E7EBE5;
        cursor: not-allowed;
    }

    .bf-today-dot {
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background-color: #8BCF45;
        margin-top: 2px;
    }

    .bf-calendar-day.is-selected .bf-today-dot {
        background-color: #142D24;
    }

    .bf-slots-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.65rem;
    }

    @media (min-width: 576px) {
        .bf-slots-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    .bf-slot-btn {
        border: 1.5px solid #D5DDD3;
        border-radius: 12px;
        background-color: #FFFFFF;
        color: #252B29;
        padding: 0.75rem 0.6rem;
        text-align: center;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    }

    .bf-slot-btn:hover:not(:disabled):not(.is-selected) {
        border-color: #142D24;
        background-color: #F4F6F3;
        transform: translateY(-1px);
    }

    .bf-slot-btn.is-selected {
        background-color: #8BCF45;
        border-color: #77B936;
        color: #142D24;
        box-shadow: 0 4px 12px rgba(139, 207, 69, 0.28);
    }

    .bf-slot-btn.is-selected .bf-slot-status {
        color: #142D24;
        font-weight: 700;
    }

    .bf-slot-btn:disabled {
        cursor: not-allowed;
    }

    .bf-slot-btn.is-booked:disabled {
        background-color: #E8ECE7;
        border-color: #D5DAD3;
        color: #7B837F;
    }

    .bf-slot-btn.is-past:disabled {
        background-color: #F4F6F3;
        border-color: #E6EAE4;
        color: #A4ACA8;
    }

    .bf-slot-time {
        font-weight: 700;
        font-size: 0.92rem;
        font-variant-numeric: tabular-nums;
    }

    .bf-slot-status {
        font-size: 0.76rem;
        font-weight: 600;
        margin-top: 0.15rem;
    }

    .bf-summary-empty {
        background-color: #F4F6F3;
        border: 1px dashed #CFD7CD;
        border-radius: 12px;
        padding: 1.35rem 1rem;
        text-align: center;
        color: #5E6864;
        font-size: 0.9rem;
    }

    .bf-summary-total-box {
        background-color: #F4F6F3;
        border: 1px solid #E1E7DF;
        border-radius: 12px;
    }

    .bf-btn-lime {
        background-color: #8BCF45;
        border-color: #8BCF45;
        color: #142D24;
        font-weight: 700;
        border-radius: 12px;
        padding: 0.75rem 1.25rem;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .bf-btn-lime:hover,
    .bf-btn-lime:focus {
        background-color: #7BBF36;
        border-color: #7BBF36;
        color: #142D24;
    }

    .bf-btn-lime:disabled {
        background-color: #D6E0CF;
        border-color: #D6E0CF;
        color: #727D78;
    }

    .bf-btn-dark-outline {
        border: 1.5px solid #142D24;
        color: #142D24;
        background-color: transparent;
        font-weight: 600;
        border-radius: 12px;
        padding: 0.7rem 1.25rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .bf-btn-dark-outline:hover,
    .bf-btn-dark-outline:focus {
        background-color: #142D24;
        color: #FFFFFF;
    }

    .bf-legend-dot {
        width: 12px;
        height: 12px;
        border-radius: 4px;
        display: inline-block;
        flex-shrink: 0;
    }

    @media (max-width: 767.98px) {
        .bf-stepper {
            grid-template-columns: 1fr;
            gap: 0.45rem;
        }

        .bf-calendar-day {
            min-height: 40px;
            font-size: 0.85rem;
            border-radius: 10px;
        }
    }
</style>
@endpush

@section('content')
{{-- A. Header Pemesanan --}}
<section class="bf-booking-hero p-4 p-md-5 mb-4">
    <div class="bf-booking-hero-glow" aria-hidden="true"></div>
    <div class="position-relative">
        <div class="row align-items-center g-3 mb-4">
            <div class="col-12 col-lg-7">
                <span class="badge rounded-2 mb-2 px-3 py-2" style="background-color: rgba(139, 207, 69, 0.16); color: #8BCF45; border: 1px solid rgba(139, 207, 69, 0.35);">
                    BookingFutsal
                </span>
                <h1 class="h2 fw-bold text-white mb-1">Pesan Lapangan</h1>
                <p class="text-white-50 mb-0">Pilih tanggal dan waktu bermainmu</p>
            </div>

            @if ($selectedCourt)
                <div class="col-12 col-lg-5">
                    <div class="bf-court-pill d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <div class="small text-white-50">Lapangan Dipilih</div>
                            <div class="fw-bold text-white" id="headerCourtName">{{ $selectedCourt->name }}</div>
                        </div>
                        <div class="text-lg-end">
                            <div class="small text-white-50">Harga per Jam</div>
                            <div class="fw-bold" style="color: #8BCF45;" id="headerCourtPrice">
                                Rp {{ number_format($selectedCourt->price_per_hour, 0, ',', '.') }} / jam
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="bf-stepper" aria-label="Tahap pemesanan">
            <div class="bf-step-item is-done" id="stepItem1">
                <span class="bf-step-num">1</span>
                <span>Pilih Lapangan</span>
            </div>
            <div class="bf-step-item is-active" id="stepItem2" aria-current="step">
                <span class="bf-step-num">2</span>
                <span>Pilih Jadwal</span>
            </div>
            <div class="bf-step-item" id="stepItem3">
                <span class="bf-step-num">3</span>
                <span>Konfirmasi Pesanan</span>
            </div>
        </div>
    </div>
</section>

@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4 rounded-3" role="alert">
        <div class="fw-bold mb-1">Pemesanan tidak dapat diproses:</div>
        <ul class="mb-0 ps-3 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($activeCourts->isEmpty() || ! $selectedCourt)
    <div class="bf-surface-card p-5 text-center">
        <h2 class="h5 fw-bold mb-2" style="color: #142D24;">Belum ada lapangan aktif yang dapat dipesan</h2>
        <p class="text-muted small mb-3">Silakan periksa kembali daftar lapangan atau hubungi pengelola arena.</p>
        <a href="{{ route('customer.courts.index') }}" class="btn bf-btn-dark-outline btn-sm">Lihat Daftar Lapangan</a>
    </div>
@else
    <form method="POST" action="{{ route('customer.bookings.store') }}" id="bookingForm">
        @csrf
        <input type="hidden" name="court_id" id="inputCourtId" value="{{ $selectedCourt->id }}">
        <input type="hidden" name="booking_date" id="inputBookingDate" value="{{ $initialDate }}">
        <div id="selectedSlotsInputs"></div>

        {{-- B. Area Pemilihan Jadwal --}}
        <div id="scheduleSelectionSection">
            @if ($activeCourts->count() > 1)
                <div class="bf-surface-card p-3 p-md-4 mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="bf-section-heading mb-0">Ganti Lapangan</h2>
                        <span class="small text-muted">Pilih lapangan aktif yang ingin dipesan</span>
                    </div>
                    <div class="row g-2 g-md-3" id="courtSelector">
                        @foreach ($activeCourts as $courtOption)
                            <div class="col-12 col-sm-6">
                                <button
                                    type="button"
                                    class="bf-court-option {{ $selectedCourt->id === $courtOption->id ? 'active' : '' }}"
                                    data-court-id="{{ $courtOption->id }}"
                                    data-court-name="{{ $courtOption->name }}"
                                    data-court-price="{{ $courtOption->price_per_hour }}"
                                >
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <span class="fw-bold" style="color: #142D24;">{{ $courtOption->name }}</span>
                                        <span class="small fw-semibold" style="color: #252B29;">
                                            Rp {{ number_format($courtOption->price_per_hour, 0, ',', '.') }}/jam
                                        </span>
                                    </div>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="row g-4 align-items-start">
                {{-- Kolom Kiri: Kalender & Slot Waktu --}}
                <div class="col-12 col-lg-7 col-xl-8">
                    {{-- Kalender --}}
                    <div class="bf-surface-card p-3 p-md-4 mb-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h2 class="bf-section-heading mb-0">Pilih Tanggal</h2>
                                <p class="small text-muted mb-0">Klik tanggal yang tersedia pada kalender</p>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="bf-calendar-nav-btn" id="prevMonthBtn" aria-label="Bulan sebelumnya">
                                    &lsaquo; Sebelumnya
                                </button>
                                <span class="fw-bold small px-1" id="calendarMonthLabel" style="min-width: 125px; text-align: center; color: #142D24;"></span>
                                <button type="button" class="bf-calendar-nav-btn" id="nextMonthBtn" aria-label="Bulan berikutnya">
                                    Berikutnya &rsaquo;
                                </button>
                            </div>
                        </div>

                        <div class="bf-calendar-grid mb-1">
                            <div class="bf-calendar-weekday">Sen</div>
                            <div class="bf-calendar-weekday">Sel</div>
                            <div class="bf-calendar-weekday">Rab</div>
                            <div class="bf-calendar-weekday">Kam</div>
                            <div class="bf-calendar-weekday">Jum</div>
                            <div class="bf-calendar-weekday">Sab</div>
                            <div class="bf-calendar-weekday">Min</div>
                        </div>

                        <div class="bf-calendar-grid" id="calendarDaysGrid"></div>

                        <div class="d-flex flex-wrap gap-3 small text-muted mt-3 pt-3 border-top">
                            <span class="d-inline-flex align-items-center gap-1">
                                <span class="bf-legend-dot" style="background-color: #8BCF45; border: 1px solid #77B936;"></span> Tanggal dipilih
                            </span>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span class="bf-legend-dot" style="background-color: #FFFFFF; border: 1.5px solid #142D24;"></span> Hari ini
                            </span>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span class="bf-legend-dot" style="background-color: #F2F4F0; border: 1px solid #E7EBE5;"></span> Tanggal lampau
                            </span>
                        </div>
                    </div>

                    {{-- Pilihan Slot Waktu --}}
                    <div class="bf-surface-card p-3 p-md-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h2 class="bf-section-heading mb-0">Pilih Jam Bermain</h2>
                                <div class="small text-muted" id="selectedDateSubtitle"></div>
                            </div>
                            <span class="badge bg-light text-dark border rounded-2 px-2 py-1">08.00 – 22.00 WIB</span>
                        </div>

                        <div id="slotWarningAlert" class="alert alert-warning small d-none mb-3 rounded-3" role="alert"></div>
                        <div id="slotLoadingState" class="small text-muted d-none mb-3">Memuat ketersediaan jadwal...</div>

                        <div class="bf-slots-grid" id="slotsGrid"></div>

                        <div class="d-flex flex-wrap gap-3 small text-muted mt-3 pt-3 border-top">
                            <span class="d-inline-flex align-items-center gap-1">
                                <span class="bf-legend-dot" style="background-color: #FFFFFF; border: 1px solid #D5DDD3;"></span> Tersedia
                            </span>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span class="bf-legend-dot" style="background-color: #8BCF45; border: 1px solid #77B936;"></span> Dipilih
                            </span>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span class="bf-legend-dot" style="background-color: #E8ECE7; border: 1px solid #D5DAD3;"></span> Terpesan
                            </span>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span class="bf-legend-dot" style="background-color: #F4F6F3; border: 1px solid #E6EAE4;"></span> Lewat
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan: Ringkasan Pesanan --}}
                <div class="col-12 col-lg-5 col-xl-4">
                    <div class="bf-surface-card p-4 position-sticky" style="top: 88px;">
                        <h2 class="bf-section-heading mb-3 pb-2 border-bottom">Ringkasan Pesanan</h2>

                        <dl class="row small mb-3">
                            <dt class="col-5 text-muted fw-normal mb-2">Nama Lapangan</dt>
                            <dd class="col-7 fw-bold text-end mb-2" id="liveCourtName">{{ $selectedCourt->name }}</dd>

                            <dt class="col-5 text-muted fw-normal mb-2">Tanggal Bermain</dt>
                            <dd class="col-7 fw-semibold text-end mb-2" id="liveDate">-</dd>

                            <dt class="col-5 text-muted fw-normal mb-0">Harga per Jam</dt>
                            <dd class="col-7 fw-semibold text-end mb-0" id="livePricePerHour">
                                Rp {{ number_format($selectedCourt->price_per_hour, 0, ',', '.') }}
                            </dd>
                        </dl>

                        <div id="summaryEmptyState" class="bf-summary-empty mb-3">
                            Belum ada jadwal yang dipilih.
                        </div>

                        <div id="summarySelectedDetails" class="d-none">
                            <dl class="row small mb-3 pt-2 border-top">
                                <dt class="col-5 text-muted fw-normal mb-2">Jam Mulai</dt>
                                <dd class="col-7 fw-semibold text-end mb-2" id="liveStartTime">-</dd>

                                <dt class="col-5 text-muted fw-normal mb-2">Jam Selesai</dt>
                                <dd class="col-7 fw-semibold text-end mb-2" id="liveEndTime">-</dd>

                                <dt class="col-5 text-muted fw-normal mb-0">Durasi</dt>
                                <dd class="col-7 fw-semibold text-end mb-0" id="liveDuration">0 jam</dd>
                            </dl>

                            <div class="bf-summary-total-box p-3 mb-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="small fw-semibold text-muted">Total Harga</span>
                                    <span class="fs-5 fw-bold" style="color: #142D24;" id="liveTotalPrice">Rp 0</span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notesInput" class="form-label small fw-semibold">Catatan (Opsional)</label>
                            <textarea
                                id="notesInput"
                                name="notes"
                                rows="2"
                                maxlength="500"
                                class="form-control form-control-sm rounded-3"
                                placeholder="Contoh: Catatan tambahan untuk pengelola"
                            >{{ old('notes') }}</textarea>
                        </div>

                        <button type="button" id="proceedReviewBtn" class="btn bf-btn-lime w-100" disabled>
                            Tinjau Ringkasan Pesanan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- C. Ringkasan Sebelum Kirim --}}
        <div id="reviewSummarySection" class="d-none">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-7">
                    <div class="bf-surface-card p-4 p-md-5">
                        <span class="badge rounded-2 mb-2 px-2 py-1" style="background-color: rgba(139, 207, 69, 0.25); color: #142D24; font-weight: 700;">
                            Langkah 3 dari 3
                        </span>
                        <h2 class="h4 fw-bold mb-1" style="color: #142D24;">Konfirmasi Ringkasan Pesanan</h2>
                        <p class="text-muted small mb-4">
                            Periksa kembali detail pesanan Anda sebelum mengirim. Pesanan akan disimpan dengan status <strong>Menunggu Pembayaran</strong>.
                        </p>

                        <div class="bf-summary-total-box p-4 mb-4">
                            <dl class="row mb-0">
                                <dt class="col-sm-5 text-muted fw-normal mb-3">Nama Lapangan</dt>
                                <dd class="col-sm-7 fw-bold mb-3" id="reviewCourtName">-</dd>

                                <dt class="col-sm-5 text-muted fw-normal mb-3">Tanggal Bermain</dt>
                                <dd class="col-sm-7 fw-semibold mb-3" id="reviewDate">-</dd>

                                <dt class="col-sm-5 text-muted fw-normal mb-3">Jam Mulai</dt>
                                <dd class="col-sm-7 fw-semibold mb-3" id="reviewStartTime">-</dd>

                                <dt class="col-sm-5 text-muted fw-normal mb-3">Jam Selesai</dt>
                                <dd class="col-sm-7 fw-semibold mb-3" id="reviewEndTime">-</dd>

                                <dt class="col-sm-5 text-muted fw-normal mb-3">Durasi</dt>
                                <dd class="col-sm-7 fw-semibold mb-3" id="reviewDuration">-</dd>

                                <dt class="col-sm-5 text-muted fw-normal mb-3">Harga per Jam</dt>
                                <dd class="col-sm-7 fw-semibold mb-3" id="reviewPricePerHour">-</dd>

                                <dt class="col-sm-5 text-muted fw-normal mb-3">Catatan</dt>
                                <dd class="col-sm-7 mb-3" id="reviewNotes">-</dd>

                                <dt class="col-sm-5 fw-bold border-top pt-3 mb-0" style="color: #142D24;">Total Harga</dt>
                                <dd class="col-sm-7 fw-bold fs-5 border-top pt-3 mb-0" style="color: #142D24;" id="reviewTotalPrice">-</dd>
                            </dl>
                        </div>

                        <div class="d-flex flex-column flex-sm-row gap-2 justify-content-between">
                            <button type="button" id="backToScheduleBtn" class="btn bf-btn-dark-outline">
                                Kembali Memilih Jadwal
                            </button>
                            <button type="submit" id="submitBookingBtn" class="btn bf-btn-lime">
                                Kirim Pesanan
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endif
@endsection

@push('scripts')
@if ($activeCourts->isNotEmpty() && $selectedCourt)
<script>
(() => {
    const availabilityUrl = @json(route('customer.bookings.availability'));
    const serverToday = @json($today);

    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    const weekdayNames = [
        'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'
    ];

    const state = {
        courtId: Number(@json($selectedCourt->id)),
        courtName: @json($selectedCourt->name),
        pricePerHour: Number(@json($selectedCourt->price_per_hour)),
        selectedDate: @json($initialDate),
        viewYear: Number(@json($currentYear)),
        viewMonth: Number(@json($currentMonth)),
        slots: @json($initialSlots),
        selectedSlots: [],
    };

    function slotHour(slotStart) {
        return Number(slotStart.slice(0, 2));
    }

    const oldSlots = @json($oldSlots);
    if (Array.isArray(oldSlots) && oldSlots.length > 0) {
        const availableSet = new Set(state.slots.filter(s => s.available).map(s => s.start));
        const restored = oldSlots.filter(s => availableSet.has(s)).sort();
        let isContiguous = restored.length > 0;
        for (let i = 1; i < restored.length; i++) {
            if (slotHour(restored[i]) !== slotHour(restored[i - 1]) + 1) {
                isContiguous = false;
                break;
            }
        }
        if (isContiguous) {
            state.selectedSlots = restored;
        }
    }

    const els = {
        headerCourtName: document.getElementById('headerCourtName'),
        headerCourtPrice: document.getElementById('headerCourtPrice'),
        stepItem2: document.getElementById('stepItem2'),
        stepItem3: document.getElementById('stepItem3'),
        inputCourtId: document.getElementById('inputCourtId'),
        inputBookingDate: document.getElementById('inputBookingDate'),
        selectedSlotsInputs: document.getElementById('selectedSlotsInputs'),
        courtButtons: document.querySelectorAll('.bf-court-option'),
        prevMonthBtn: document.getElementById('prevMonthBtn'),
        nextMonthBtn: document.getElementById('nextMonthBtn'),
        calendarMonthLabel: document.getElementById('calendarMonthLabel'),
        calendarDaysGrid: document.getElementById('calendarDaysGrid'),
        selectedDateSubtitle: document.getElementById('selectedDateSubtitle'),
        slotWarningAlert: document.getElementById('slotWarningAlert'),
        slotLoadingState: document.getElementById('slotLoadingState'),
        slotsGrid: document.getElementById('slotsGrid'),
        summaryEmptyState: document.getElementById('summaryEmptyState'),
        summarySelectedDetails: document.getElementById('summarySelectedDetails'),
        liveCourtName: document.getElementById('liveCourtName'),
        liveDate: document.getElementById('liveDate'),
        liveStartTime: document.getElementById('liveStartTime'),
        liveEndTime: document.getElementById('liveEndTime'),
        liveDuration: document.getElementById('liveDuration'),
        livePricePerHour: document.getElementById('livePricePerHour'),
        liveTotalPrice: document.getElementById('liveTotalPrice'),
        notesInput: document.getElementById('notesInput'),
        proceedReviewBtn: document.getElementById('proceedReviewBtn'),
        scheduleSelectionSection: document.getElementById('scheduleSelectionSection'),
        reviewSummarySection: document.getElementById('reviewSummarySection'),
        reviewCourtName: document.getElementById('reviewCourtName'),
        reviewDate: document.getElementById('reviewDate'),
        reviewStartTime: document.getElementById('reviewStartTime'),
        reviewEndTime: document.getElementById('reviewEndTime'),
        reviewDuration: document.getElementById('reviewDuration'),
        reviewPricePerHour: document.getElementById('reviewPricePerHour'),
        reviewNotes: document.getElementById('reviewNotes'),
        reviewTotalPrice: document.getElementById('reviewTotalPrice'),
        backToScheduleBtn: document.getElementById('backToScheduleBtn'),
        bookingForm: document.getElementById('bookingForm'),
        submitBookingBtn: document.getElementById('submitBookingBtn'),
    };

    function formatRupiah(amount) {
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    function formatDateIndo(dateStr) {
        const [y, m, d] = dateStr.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        return `${weekdayNames[dt.getDay()]}, ${d} ${monthNames[m - 1]} ${y}`;
    }

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function showWarning(message) {
        if (!message) {
            els.slotWarningAlert.classList.add('d-none');
            els.slotWarningAlert.textContent = '';
            return;
        }
        els.slotWarningAlert.textContent = message;
        els.slotWarningAlert.classList.remove('d-none');
    }

    function setActiveStep(stepNumber) {
        if (!els.stepItem2 || !els.stepItem3) return;
        if (stepNumber === 3) {
            els.stepItem2.classList.remove('is-active');
            els.stepItem2.classList.add('is-done');
            els.stepItem2.removeAttribute('aria-current');
            els.stepItem3.classList.add('is-active');
            els.stepItem3.setAttribute('aria-current', 'step');
        } else {
            els.stepItem3.classList.remove('is-active');
            els.stepItem3.removeAttribute('aria-current');
            els.stepItem2.classList.remove('is-done');
            els.stepItem2.classList.add('is-active');
            els.stepItem2.setAttribute('aria-current', 'step');
        }
    }

    function renderCalendar() {
        const [todayY, todayM] = serverToday.split('-').map(Number);
        const isCurrentMonth = state.viewYear === todayY && state.viewMonth === todayM;
        els.prevMonthBtn.disabled = isCurrentMonth;

        els.calendarMonthLabel.textContent = `${monthNames[state.viewMonth - 1]} ${state.viewYear}`;
        els.calendarDaysGrid.innerHTML = '';

        const firstDayOfMonth = new Date(state.viewYear, state.viewMonth - 1, 1);
        const daysInMonth = new Date(state.viewYear, state.viewMonth, 0).getDate();
        const leadingEmptyDays = (firstDayOfMonth.getDay() + 6) % 7;

        for (let i = 0; i < leadingEmptyDays; i++) {
            const emptyCell = document.createElement('div');
            els.calendarDaysGrid.appendChild(emptyCell);
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const dateStr = `${state.viewYear}-${pad2(state.viewMonth)}-${pad2(day)}`;
            const isPast = dateStr < serverToday;
            const isToday = dateStr === serverToday;
            const isSelected = dateStr === state.selectedDate;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'bf-calendar-day';
            if (isToday) btn.classList.add('is-today');
            if (isSelected) btn.classList.add('is-selected');
            btn.disabled = isPast;
            btn.dataset.date = dateStr;
            btn.setAttribute('aria-label', formatDateIndo(dateStr));

            const dayText = document.createElement('span');
            dayText.textContent = String(day);
            btn.appendChild(dayText);

            if (isToday) {
                const dot = document.createElement('span');
                dot.className = 'bf-today-dot';
                btn.appendChild(dot);
            }

            btn.addEventListener('click', () => {
                if (isPast || dateStr === state.selectedDate) return;
                state.selectedDate = dateStr;
                state.selectedSlots = [];
                showWarning('');
                renderCalendar();
                fetchAvailability();
            });

            els.calendarDaysGrid.appendChild(btn);
        }
    }

    function handleSlotClick(slot) {
        if (!slot.available) return;

        const targetStart = slot.start;
        const targetHour = slotHour(targetStart);
        const existingIndex = state.selectedSlots.indexOf(targetStart);

        if (existingIndex !== -1) {
            if (state.selectedSlots.length === 1) {
                state.selectedSlots = [];
                showWarning('');
            } else {
                const hours = state.selectedSlots.map(slotHour).sort((a, b) => a - b);
                const minHour = hours[0];
                const maxHour = hours[hours.length - 1];

                if (targetHour === minHour || targetHour === maxHour) {
                    state.selectedSlots = state.selectedSlots.filter(s => s !== targetStart);
                    showWarning('');
                } else {
                    showWarning('Batalkan pilihan dari slot paling awal atau paling akhir agar jadwal tetap berurutan tanpa jeda.');
                    return;
                }
            }
        } else {
            if (state.selectedSlots.length === 0) {
                state.selectedSlots = [targetStart];
                showWarning('');
            } else {
                const hours = state.selectedSlots.map(slotHour).sort((a, b) => a - b);
                const minHour = hours[0];
                const maxHour = hours[hours.length - 1];

                if (targetHour === minHour - 1 || targetHour === maxHour + 1) {
                    state.selectedSlots = [...state.selectedSlots, targetStart].sort();
                    showWarning('');
                } else {
                    showWarning('Slot waktu harus berurutan tanpa jeda (contoh: 08.00–09.00 dan 09.00–10.00).');
                    return;
                }
            }
        }

        renderSlots();
        renderSummary();
    }

    function renderSlots() {
        els.selectedDateSubtitle.textContent = formatDateIndo(state.selectedDate);
        els.slotsGrid.innerHTML = '';

        if (!state.slots.length) {
            els.slotsGrid.innerHTML = '<div class="text-muted small">Tidak ada slot waktu yang tersedia.</div>';
            return;
        }

        state.slots.forEach(slot => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'bf-slot-btn';

            const isSelected = state.selectedSlots.includes(slot.start);
            if (isSelected) {
                btn.classList.add('is-selected');
            } else if (!slot.available) {
                btn.classList.add(slot.reason === 'booked' ? 'is-booked' : 'is-past');
            }

            btn.disabled = !slot.available;

            const timeEl = document.createElement('div');
            timeEl.className = 'bf-slot-time';
            timeEl.textContent = slot.label;

            const statusEl = document.createElement('div');
            statusEl.className = 'bf-slot-status';
            if (isSelected) {
                statusEl.textContent = 'Dipilih';
            } else if (slot.available) {
                statusEl.textContent = 'Tersedia';
            } else if (slot.reason === 'booked') {
                statusEl.textContent = 'Terpesan';
            } else {
                statusEl.textContent = 'Lewat';
            }

            btn.appendChild(timeEl);
            btn.appendChild(statusEl);
            btn.addEventListener('click', () => handleSlotClick(slot));

            els.slotsGrid.appendChild(btn);
        });
    }

    function renderSummary() {
        els.inputCourtId.value = String(state.courtId);
        els.inputBookingDate.value = state.selectedDate;

        els.selectedSlotsInputs.innerHTML = '';
        state.selectedSlots.forEach(slotStart => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'slots[]';
            input.value = slotStart;
            els.selectedSlotsInputs.appendChild(input);
        });

        const formattedDate = formatDateIndo(state.selectedDate);
        const duration = state.selectedSlots.length;

        if (els.headerCourtName) els.headerCourtName.textContent = state.courtName;
        if (els.headerCourtPrice) els.headerCourtPrice.textContent = `${formatRupiah(state.pricePerHour)} / jam`;

        els.liveCourtName.textContent = state.courtName;
        els.liveDate.textContent = formattedDate;
        els.livePricePerHour.textContent = formatRupiah(state.pricePerHour);

        if (duration > 0) {
            const sorted = [...state.selectedSlots].sort();
            const firstHour = slotHour(sorted[0]);
            const endHour = slotHour(sorted[sorted.length - 1]) + 1;
            const startTimeLabel = `${pad2(firstHour)}.00 WIB`;
            const endTimeLabel = `${pad2(endHour)}.00 WIB`;
            const totalPrice = duration * state.pricePerHour;

            els.summaryEmptyState.classList.add('d-none');
            els.summarySelectedDetails.classList.remove('d-none');

            els.liveStartTime.textContent = startTimeLabel;
            els.liveEndTime.textContent = endTimeLabel;
            els.liveDuration.textContent = `${duration} jam`;
            els.liveTotalPrice.textContent = formatRupiah(totalPrice);
            els.proceedReviewBtn.disabled = false;

            els.reviewCourtName.textContent = state.courtName;
            els.reviewDate.textContent = formattedDate;
            els.reviewStartTime.textContent = startTimeLabel;
            els.reviewEndTime.textContent = endTimeLabel;
            els.reviewDuration.textContent = `${duration} jam`;
            els.reviewPricePerHour.textContent = formatRupiah(state.pricePerHour);
            els.reviewTotalPrice.textContent = formatRupiah(totalPrice);
            els.reviewNotes.textContent = els.notesInput.value.trim() || '-';
        } else {
            els.summaryEmptyState.classList.remove('d-none');
            els.summarySelectedDetails.classList.add('d-none');

            els.liveStartTime.textContent = '-';
            els.liveEndTime.textContent = '-';
            els.liveDuration.textContent = '0 jam';
            els.liveTotalPrice.textContent = 'Rp 0';
            els.proceedReviewBtn.disabled = true;
        }
    }

    async function fetchAvailability() {
        els.slotLoadingState.classList.remove('d-none');
        els.slotsGrid.innerHTML = '';

        try {
            const url = new URL(availabilityUrl, window.location.origin);
            url.searchParams.set('court_id', String(state.courtId));
            url.searchParams.set('date', state.selectedDate);

            const response = await fetch(url.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const payload = await response.json();

            if (!response.ok) {
                showWarning(payload.message || 'Gagal memuat ketersediaan jadwal.');
                state.slots = [];
            } else {
                state.slots = Array.isArray(payload.slots) ? payload.slots : [];
            }
        } catch (error) {
            showWarning('Terjadi kendala saat mengambil ketersediaan slot waktu.');
        } finally {
            els.slotLoadingState.classList.add('d-none');
            renderSlots();
            renderSummary();
        }
    }

    els.courtButtons.forEach(button => {
        button.addEventListener('click', () => {
            const nextCourtId = Number(button.dataset.courtId);
            if (nextCourtId === state.courtId) return;

            els.courtButtons.forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');

            state.courtId = nextCourtId;
            state.courtName = button.dataset.courtName;
            state.pricePerHour = Number(button.dataset.courtPrice);
            state.selectedSlots = [];
            showWarning('');

            renderSummary();
            fetchAvailability();
        });
    });

    els.prevMonthBtn.addEventListener('click', () => {
        const [todayY, todayM] = serverToday.split('-').map(Number);
        if (state.viewYear === todayY && state.viewMonth === todayM) return;

        if (state.viewMonth === 1) {
            state.viewMonth = 12;
            state.viewYear -= 1;
        } else {
            state.viewMonth -= 1;
        }
        renderCalendar();
    });

    els.nextMonthBtn.addEventListener('click', () => {
        if (state.viewMonth === 12) {
            state.viewMonth = 1;
            state.viewYear += 1;
        } else {
            state.viewMonth += 1;
        }
        renderCalendar();
    });

    els.proceedReviewBtn.addEventListener('click', () => {
        if (state.selectedSlots.length === 0) return;
        renderSummary();
        setActiveStep(3);
        els.scheduleSelectionSection.classList.add('d-none');
        els.reviewSummarySection.classList.remove('d-none');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    els.backToScheduleBtn.addEventListener('click', () => {
        setActiveStep(2);
        els.reviewSummarySection.classList.add('d-none');
        els.scheduleSelectionSection.classList.remove('d-none');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    els.bookingForm.addEventListener('submit', () => {
        els.submitBookingBtn.disabled = true;
        els.submitBookingBtn.textContent = 'Mengirim Pesanan...';
    });

    renderCalendar();
    renderSlots();
    renderSummary();
})();
</script>
@endif
@endpush
