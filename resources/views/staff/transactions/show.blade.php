@extends('layouts.staff')

@section('title', 'Detail Transaksi ' . ($transaction->payment_code ?? '') . ' - BookingFutsal')
@section('page-title', 'Detail Transaksi')

@push('styles')
<style>
    .bf-stat-box {
        background-color: var(--bf-bg-light);
        border: 1px solid var(--bf-border);
        border-radius: 0.65rem;
        padding: 0.95rem 1rem;
        height: 100%;
    }

    .bf-proof-image {
        max-height: 460px;
        border-radius: 0.65rem;
        border: 1px solid var(--bf-border);
        background-color: #FFFFFF;
        object-fit: contain;
    }
</style>
@endpush

@section('content')
@php
    $tz = \App\Models\Booking::TIMEZONE;
    $booking = $transaction->booking;
    $createdAt = $transaction->created_at?->copy()->timezone($tz);
    $paidAt = $transaction->paid_at?->copy()->timezone($tz);
    $verifiedAt = $transaction->verified_at?->copy()->timezone($tz);
    $rejectedAt = $transaction->rejected_at?->copy()->timezone($tz);
    $startAt = $booking?->start_at?->copy()->timezone($tz);
    $endAt = $booking?->end_at?->copy()->timezone($tz);
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <a href="{{ route('staff.transactions.index') }}" class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1" style="color: var(--bf-green-dark);">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
            <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8"/>
        </svg>
        <span>Kembali ke Riwayat Transaksi</span>
    </a>

    @if ($booking)
        <a href="{{ route('staff.bookings.show', $booking) }}" class="btn btn-sm btn-outline-secondary">
            Buka Detail Booking {{ $booking->booking_code }}
        </a>
    @endif
</div>

<div class="bf-card shadow-sm p-4 mb-4">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 pb-3 mb-4 border-bottom">
        <div>
            <div class="small text-muted mb-1">Kode Pembayaran (Arsip Read-Only)</div>
            <h1 class="h3 fw-bold mb-1" style="color: var(--bf-green-dark);">{{ $transaction->payment_code }}</h1>
            <div class="small text-muted">
                Tercatat pada {{ $createdAt?->locale('id')->translatedFormat('d F Y, H.i') ?? '-' }} WIB
            </div>
        </div>

        <span class="badge {{ $transaction->statusBadgeClass() }} px-3 py-2 fs-6">
            {{ $transaction->statusLabel() }}
        </span>
    </div>

    <div class="row g-4 mb-4">
        {{-- Informasi Pembayaran --}}
        <div class="col-12 col-lg-6">
            <div class="bf-stat-box">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Informasi Pembayaran</h2>
                <dl class="row small mb-0">
                    <dt class="col-sm-5 text-muted fw-normal mb-2">Nominal Pembayaran</dt>
                    <dd class="col-sm-7 fw-bold fs-6 mb-2" style="color: var(--bf-green-dark);">
                        Rp {{ number_format((int) $transaction->amount, 0, ',', '.') }}
                    </dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Jenis Pembayaran</dt>
                    <dd class="col-sm-7 fw-semibold mb-2">{{ $transaction->typeLabel() }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Metode Pembayaran</dt>
                    <dd class="col-sm-7 fw-semibold mb-2">{{ $transaction->methodLabel() }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Status Pembayaran</dt>
                    <dd class="col-sm-7 mb-2">
                        <span class="badge {{ $transaction->statusBadgeClass() }}">{{ $transaction->statusLabel() }}</span>
                    </dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Waktu Pembayaran</dt>
                    <dd class="col-sm-7 mb-2">{{ $paidAt?->locale('id')->translatedFormat('d F Y, H.i') ?? '-' }} {{ $paidAt ? 'WIB' : '' }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Waktu Verifikasi</dt>
                    <dd class="col-sm-7 mb-2">{{ $verifiedAt?->locale('id')->translatedFormat('d F Y, H.i') ?? '-' }} {{ $verifiedAt ? 'WIB' : '' }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Waktu Ditolak</dt>
                    <dd class="col-sm-7 mb-2">{{ $rejectedAt?->locale('id')->translatedFormat('d F Y, H.i') ?? '-' }} {{ $rejectedAt ? 'WIB' : '' }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-0">Petugas Verifikasi</dt>
                    <dd class="col-sm-7 fw-semibold mb-0">
                        @if ($transaction->verifiedBy)
                            {{ $transaction->verifiedBy->name }}
                            <span class="badge text-bg-light border ms-1">
                                {{ $transaction->verifiedBy->isAdmin() ? 'Admin' : ($transaction->verifiedBy->isCashier() ? 'Kasir' : ucfirst($transaction->verifiedBy->role)) }}
                            </span>
                        @else
                            -
                        @endif
                    </dd>
                </dl>
            </div>
        </div>

        {{-- Informasi Booking, Pelanggan, Lapangan & Jadwal --}}
        <div class="col-12 col-lg-6">
            <div class="bf-stat-box">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Informasi Booking &amp; Pelanggan</h2>
                @if ($booking)
                    <dl class="row small mb-0">
                        <dt class="col-sm-5 text-muted fw-normal mb-2">Kode Booking</dt>
                        <dd class="col-sm-7 fw-bold mb-2">
                            <a href="{{ route('staff.bookings.show', $booking) }}" class="text-decoration-none" style="color: var(--bf-green-dark);">
                                {{ $booking->booking_code }}
                            </a>
                        </dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-2">Status Booking</dt>
                        <dd class="col-sm-7 mb-2">
                            <span class="badge {{ $booking->statusBadgeClass() }}">{{ $booking->statusLabel() }}</span>
                        </dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-2">Nama Pelanggan</dt>
                        <dd class="col-sm-7 fw-semibold mb-2">{{ $transaction->user?->name ?? $booking->user?->name ?? '-' }}</dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-2">Nomor HP</dt>
                        <dd class="col-sm-7 mb-2">{{ $transaction->user?->phone ?? $booking->user?->phone ?? '-' }}</dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-2">Email</dt>
                        <dd class="col-sm-7 mb-2">{{ $transaction->user?->email ?? $booking->user?->email ?? '-' }}</dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-2">Lapangan</dt>
                        <dd class="col-sm-7 fw-semibold mb-2">{{ $booking->court?->name ?? '-' }}</dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-0">Jadwal Bermain</dt>
                        <dd class="col-sm-7 mb-0">
                            @if ($startAt && $endAt)
                                {{ $startAt->locale('id')->translatedFormat('l, d F Y') }}<br>
                                <span class="text-muted">{{ $startAt->format('H:i') }} &ndash; {{ $endAt->format('H:i') }} WIB ({{ $booking->duration }} jam)</span>
                            @else
                                -
                            @endif
                        </dd>
                    </dl>
                @else
                    <div class="small text-muted">Data booking tidak ditemukan.</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Snapshot Rekening, Alasan Penolakan, dan Catatan --}}
    @if ($transaction->bank_name || $transaction->rejection_reason || $transaction->notes)
        <div class="row g-3 mb-4">
            @if ($transaction->bank_name)
                <div class="col-12 col-md-6">
                    <div class="rounded-3 p-3 border h-100" style="background-color: #FFFFFF; border-color: var(--bf-border);">
                        <div class="small fw-bold text-muted mb-1">Rekening Tujuan Transfer (Snapshot)</div>
                        <div class="fw-bold" style="color: var(--bf-green-dark);">{{ $transaction->bank_name }}</div>
                        <div class="small">{{ $transaction->account_number }} &bull; a.n. {{ $transaction->account_holder }}</div>
                    </div>
                </div>
            @endif

            @if ($transaction->rejection_reason || $transaction->notes)
                <div class="col-12 {{ $transaction->bank_name ? 'col-md-6' : '' }}">
                    <div class="rounded-3 p-3 border h-100" style="background-color: #FFFFFF; border-color: var(--bf-border);">
                        @if ($transaction->rejection_reason)
                            <div class="small fw-bold text-danger mb-1">Alasan Penolakan</div>
                            <div class="small text-danger mb-2">{{ $transaction->rejection_reason }}</div>
                        @endif

                        @if ($transaction->notes)
                            <div class="small fw-bold text-muted mb-1">Catatan</div>
                            <div class="small mb-0">{{ $transaction->notes }}</div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Bukti Transfer Privat --}}
    <div class="rounded-3 p-3 p-md-4 border" style="background-color: #FFFFFF; border-color: var(--bf-border);">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0" style="color: var(--bf-green-dark);">Bukti Transfer (Penyimpanan Privat)</h2>
            @if ($transaction->proof_path)
                <a href="{{ route('staff.payments.proof', $transaction) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">
                    Buka Gambar di Tab Baru
                </a>
            @endif
        </div>

        @if ($transaction->proof_path)
            <div class="text-center p-2 rounded-3" style="background-color: var(--bf-bg-light);">
                <img
                    src="{{ route('staff.payments.proof', $transaction) }}"
                    alt="Bukti Transfer {{ $transaction->payment_code }}"
                    class="bf-proof-image img-fluid"
                >
            </div>
        @elseif ($transaction->payment_method === \App\Models\Payment::METHOD_CASH)
            <div class="small text-muted">
                Transaksi ini menggunakan metode <strong>Bayar di Tempat (Kasir)</strong> sehingga tidak memiliki lampiran bukti transfer.
            </div>
        @else
            <div class="small text-muted">Tidak ada bukti transfer yang terlampir pada transaksi ini.</div>
        @endif
    </div>
</div>
@endsection
