@extends('layouts.staff')

@section('title', 'Pembayaran & Verifikasi - BookingFutsal')
@section('page-title', 'Pembayaran & Verifikasi')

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

    .bf-queue-tabs .nav-link {
        color: var(--bf-text-dark);
        background-color: var(--bf-surface);
        border: 1px solid var(--bf-border);
        border-radius: 0.55rem;
        font-weight: 600;
        font-size: 0.86rem;
        padding: 0.5rem 0.85rem;
    }

    .bf-queue-tabs .nav-link:hover {
        border-color: var(--bf-green-dark);
        color: var(--bf-green-dark);
    }

    .bf-queue-tabs .nav-link.active {
        background-color: var(--bf-green-dark);
        border-color: var(--bf-green-dark);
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
        || $filters['payment_method'] !== 'all'
        || $filters['payment_type'] !== 'all'
        || $filters['date_from'] !== ''
        || $filters['date_to'] !== '';
    $recordCashHasErrors = $errors->recordCashPayment->any();

    $cashBookingPayload = $cashEligibleBookings->mapWithKeys(function (array $item): array {
        /** @var \App\Models\Booking $booking */
        $booking = $item['booking'];

        return [
            (string) $booking->id => [
                'code' => $booking->booking_code,
                'customer' => $booking->user?->name ?? '-',
                'court' => $booking->court?->name ?? '-',
                'total' => (int) $booking->total_price,
                'paid' => (int) $booking->verifiedPaidAmount(),
                'remaining' => (int) $booking->computedRemainingAmount(),
                'options' => $item['eligibility']['options'],
            ],
        ];
    });
@endphp

<section class="bf-page-header p-4 mb-4 shadow-sm">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1 text-white">Pembayaran &amp; Verifikasi</h1>
            <p class="text-white-50 small mb-0">
                Kelola antrean verifikasi bukti transfer bank, konfirmasi bayar di tempat, dan pencatatan pembayaran tunai kasir.
            </p>
        </div>

        <button
            type="button"
            class="btn bf-btn-lime btn-sm px-3 py-2"
            data-bs-toggle="modal"
            data-bs-target="#recordCashModal"
        >
            + Catat Pembayaran Tunai
        </button>
    </div>
</section>

@if (session('success'))
    <div class="alert alert-success border-0 shadow-sm mb-4" role="alert">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any() || $recordCashHasErrors)
    <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
        <div class="fw-bold mb-1">Permintaan tidak dapat diproses:</div>
        <ul class="mb-0 ps-3 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
            @foreach ($errors->recordCashPayment->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Quick Filter Tabs --}}
<nav aria-label="Filter Antrean Status Pembayaran" class="mb-3">
    <ul class="nav bf-queue-tabs flex-wrap gap-2">
        @foreach ($statusTabs as $tabValue => $tabLabel)
            @php
                $isActiveTab = $filters['status'] === $tabValue;
                $tabUrl = route('staff.payments.index', array_filter([
                    'status' => $tabValue,
                    'search' => $filters['search'] !== '' ? $filters['search'] : null,
                    'payment_method' => $filters['payment_method'] !== 'all' ? $filters['payment_method'] : null,
                    'payment_type' => $filters['payment_type'] !== 'all' ? $filters['payment_type'] : null,
                    'date_from' => $filters['date_from'] !== '' ? $filters['date_from'] : null,
                    'date_to' => $filters['date_to'] !== '' ? $filters['date_to'] : null,
                ], fn ($val) => $val !== null));
                $count = $tabCounts[$tabValue] ?? 0;
            @endphp
            <li class="nav-item">
                <a
                    href="{{ $tabUrl }}"
                    class="nav-link d-inline-flex align-items-center gap-2 {{ $isActiveTab ? 'active' : '' }}"
                    @if ($isActiveTab) aria-current="page" @endif
                >
                    <span>{{ $tabLabel }}</span>
                    <span class="badge {{ $isActiveTab ? 'text-bg-light' : 'text-bg-secondary' }}">
                        {{ number_format($count, 0, ',', '.') }}
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>

{{-- Filter & Pencarian Lanjutan --}}
<section class="bf-card p-3 p-md-4 shadow-sm mb-4" aria-labelledby="filter-payment-heading">
    <h2 id="filter-payment-heading" class="visually-hidden">Filter Daftar Pembayaran</h2>

    <form method="GET" action="{{ route('staff.payments.index') }}" class="row g-3 align-items-end">
        <input type="hidden" name="status" value="{{ $filters['status'] }}">

        <div class="col-12 col-md-6 col-xl-3">
            <label for="filter-search" class="form-label small fw-semibold text-muted mb-1">Cari Kode Pembayaran / Booking</label>
            <input
                type="text"
                id="filter-search"
                name="search"
                value="{{ $filters['search'] }}"
                class="form-control"
                placeholder="PAY-..., BF-..., atau nama"
            >
        </div>

        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
            <label for="filter-method" class="form-label small fw-semibold text-muted mb-1">Metode</label>
            <select id="filter-method" name="payment_method" class="form-select">
                @foreach ($methodOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['payment_method'] === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
            <label for="filter-type" class="form-label small fw-semibold text-muted mb-1">Jenis</label>
            <select id="filter-type" name="payment_type" class="form-select">
                @foreach ($typeOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['payment_type'] === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <label for="filter-date-from" class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
            <input
                type="date"
                id="filter-date-from"
                name="date_from"
                value="{{ $filters['date_from'] }}"
                class="form-control"
            >
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <label for="filter-date-to" class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
            <input
                type="date"
                id="filter-date-to"
                name="date_to"
                value="{{ $filters['date_to'] }}"
                class="form-control"
            >
        </div>

        <div class="col-12 col-md-6 col-xl-1 d-flex gap-2">
            <button type="submit" class="btn bf-btn-dark flex-grow-1">
                Filter
            </button>
            @if ($hasActiveFilter)
                <a href="{{ route('staff.payments.index', ['status' => $filters['status']]) }}" class="btn btn-outline-secondary">
                    Reset
                </a>
            @endif
        </div>
    </form>
</section>

{{-- Tabel Daftar Pembayaran --}}
<section class="bf-card shadow-sm overflow-hidden" aria-labelledby="tabel-payment-heading">
    <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 id="tabel-payment-heading" class="h6 fw-bold mb-0" style="color: var(--bf-green-dark);">
                {{ $statusTabs[$filters['status']] ?? 'Daftar Pembayaran' }}
            </h2>
            @if ($filters['status'] === \App\Models\Payment::STATUS_PENDING_VERIFICATION)
                <div class="small text-muted mt-1">
                    Menampilkan khusus pengajuan Transfer Bank yang menunggu verifikasi bukti transfer.
                </div>
            @elseif ($filters['status'] === \App\Models\Payment::STATUS_AWAITING_CASH)
                <div class="small text-muted mt-1">
                    Menampilkan pesanan yang memilih Bayar di Tempat dan menunggu konfirmasi penerimaan tunai di kasir.
                </div>
            @endif
        </div>
        <span class="badge text-bg-light border">
            Total: {{ number_format($payments->total(), 0, ',', '.') }} transaksi
        </span>
    </div>

    @if ($payments->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-hover bf-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Kode Pembayaran</th>
                        <th>Kode Booking</th>
                        <th>Pelanggan</th>
                        <th>Lapangan &amp; Jadwal</th>
                        <th>Jenis &amp; Metode</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Waktu</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        @php
                            $booking = $payment->booking;
                            $startAt = $booking?->start_at?->copy()->timezone($tz);
                            $endAt = $booking?->end_at?->copy()->timezone($tz);
                            $displayTime = ($payment->verified_at ?? $payment->rejected_at ?? $payment->paid_at ?? $payment->created_at)?->copy()->timezone($tz);
                        @endphp
                        <tr>
                            <td class="ps-4 fw-bold" style="color: var(--bf-green-dark);">
                                {{ $payment->payment_code }}
                            </td>
                            <td>
                                @if ($booking)
                                    <a href="{{ route('staff.bookings.show', $booking) }}" class="fw-semibold text-decoration-none" style="color: var(--bf-green-dark);">
                                        {{ $booking->booking_code }}
                                    </a>
                                    <div class="small text-muted">{{ $booking->statusLabel() }}</div>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $payment->user?->name ?? '-' }}</div>
                                @if ($payment->user?->phone)
                                    <div class="small text-muted">{{ $payment->user->phone }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-medium">{{ $booking?->court?->name ?? '-' }}</div>
                                @if ($startAt && $endAt)
                                    <div class="small text-muted">{{ $startAt->format('d/m/Y H:i') }}&ndash;{{ $endAt->format('H:i') }} WIB</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-medium">{{ $payment->typeLabel() }}</div>
                                <div class="small text-muted">{{ $payment->methodLabel() }}</div>
                            </td>
                            <td class="fw-bold" style="color: var(--bf-green-dark);">
                                Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}
                            </td>
                            <td>
                                <span class="badge {{ $payment->statusBadgeClass() }}">
                                    {{ $payment->statusLabel() }}
                                </span>
                                @if ($payment->verifiedBy)
                                    <div class="small text-muted mt-1">{{ $payment->verifiedBy->name }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $displayTime?->format('d/m/Y') ?? '-' }}</div>
                                <div class="small text-muted">{{ $displayTime?->format('H:i') ?? '-' }} WIB</div>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('staff.payments.show', $payment) }}" class="btn btn-sm bf-btn-dark">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="p-3 p-md-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $payments->firstItem() }}&ndash;{{ $payments->lastItem() }} dari {{ $payments->total() }} pembayaran
                </div>
                <div>
                    {{ $payments->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @endif
    @else
        <div class="p-5 text-center">
            <div class="fw-bold mb-1" style="color: var(--bf-green-dark);">
                {{ $hasActiveFilter ? 'Tidak ada pembayaran yang sesuai filter' : 'Belum ada data pembayaran pada kategori ini' }}
            </div>
            <p class="small text-muted mb-3">
                {{ $hasActiveFilter
                    ? 'Coba ubah kata kunci pencarian, metode, jenis pembayaran, atau rentang tanggal.'
                    : 'Pengajuan transfer atau pembayaran tunai pelanggan akan tampil di daftar ini.' }}
            </p>
            @if ($hasActiveFilter)
                <a href="{{ route('staff.payments.index', ['status' => $filters['status']]) }}" class="btn btn-sm btn-outline-secondary">
                    Reset Filter
                </a>
            @endif
        </div>
    @endif
</section>

{{-- Modal Pencatatan Pembayaran Tunai Kasir --}}
<div class="modal fade" id="recordCashModal" tabindex="-1" aria-labelledby="recordCashModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('staff.payments.cash.store') }}">
                @csrf
                <div class="modal-header">
                    <h3 class="modal-title h5 fw-bold" id="recordCashModalLabel">Catat Pembayaran Tunai (Kasir)</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    @if ($cashEligibleBookings->isEmpty())
                        <div class="alert alert-info small mb-0" role="alert">
                            Saat ini tidak ada booking berstatus <strong>Menunggu Pembayaran</strong> atau <strong>DP Terbayar</strong> tanpa pengajuan aktif yang membutuhkan pencatatan tunai langsung.
                            <div class="mt-2">
                                Jika pelanggan sudah memilih Bayar di Tempat, buka tab <strong>Menunggu Bayar Tunai</strong> untuk mengonfirmasi pengajuan tersebut.
                            </div>
                        </div>
                    @else
                        <p class="small text-muted">
                            Nominal pembayaran dihitung otomatis oleh sistem dari tagihan booking (tidak dapat diubah manual).
                        </p>

                        <div class="mb-3">
                            <label for="cashBookingSelect" class="form-label fw-semibold">Pilih Booking <span class="text-danger">*</span></label>
                            <select
                                id="cashBookingSelect"
                                name="booking_id"
                                required
                                class="form-select @error('booking_id', 'recordCashPayment') is-invalid @enderror"
                            >
                                <option value="">-- Pilih Booking --</option>
                                @foreach ($cashEligibleBookings as $item)
                                    @php
                                        /** @var \App\Models\Booking $eligibleBooking */
                                        $eligibleBooking = $item['booking'];
                                    @endphp
                                    <option
                                        value="{{ $eligibleBooking->id }}"
                                        @selected((string) old('booking_id') === (string) $eligibleBooking->id)
                                    >
                                        {{ $eligibleBooking->booking_code }} &mdash; {{ $eligibleBooking->user?->name ?? '-' }} ({{ $eligibleBooking->court?->name ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                            @error('booking_id', 'recordCashPayment')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="cashPaymentTypeSelect" class="form-label fw-semibold">Jenis Pembayaran <span class="text-danger">*</span></label>
                            <select
                                id="cashPaymentTypeSelect"
                                name="payment_type"
                                required
                                class="form-select @error('payment_type', 'recordCashPayment') is-invalid @enderror"
                            >
                                <option value="">-- Pilih Booking Terlebih Dahulu --</option>
                            </select>
                            @error('payment_type', 'recordCashPayment')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="rounded-3 p-3 border mb-3" style="background-color: var(--bf-bg-light); border-color: var(--bf-border);">
                            <div class="small text-muted mb-1">Nominal Tagihan yang Dicatat (Otomatis dari Sistem)</div>
                            <div id="cashAmountPreview" class="fs-5 fw-bold" style="color: var(--bf-green-dark);">Rp 0</div>
                            <div id="cashBookingSummary" class="small text-muted mt-1">Pilih booking dan jenis pembayaran untuk melihat ringkasan nominal.</div>
                        </div>

                        <div class="mb-0">
                            <label for="cashPaymentNotes" class="form-label fw-semibold">Catatan Kasir (Opsional)</label>
                            <textarea
                                id="cashPaymentNotes"
                                name="notes"
                                rows="2"
                                maxlength="500"
                                class="form-control @error('notes', 'recordCashPayment') is-invalid @enderror"
                                placeholder="Catatan tambahan transaksi tunai jika diperlukan..."
                            >{{ old('notes') }}</textarea>
                            @error('notes', 'recordCashPayment')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    @if ($cashEligibleBookings->isNotEmpty())
                        <button type="submit" class="btn bf-btn-lime">Simpan &amp; Verifikasi Tunai</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const bookingPayload = @json($cashBookingPayload);
        const bookingSelect = document.getElementById('cashBookingSelect');
        const typeSelect = document.getElementById('cashPaymentTypeSelect');
        const amountPreview = document.getElementById('cashAmountPreview');
        const summaryPreview = document.getElementById('cashBookingSummary');
        const oldType = @json(old('payment_type'));

        function formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        }

        function refreshTypeOptions() {
            if (!bookingSelect || !typeSelect) {
                return;
            }

            const selectedId = bookingSelect.value;
            const info = bookingPayload[selectedId] || null;
            typeSelect.innerHTML = '';

            if (!info || !info.options) {
                const emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = '-- Pilih Booking Terlebih Dahulu --';
                typeSelect.appendChild(emptyOpt);
                amountPreview.textContent = 'Rp 0';
                summaryPreview.textContent = 'Pilih booking dan jenis pembayaran untuk melihat ringkasan nominal.';
                return;
            }

            Object.entries(info.options).forEach(function ([typeKey, meta]) {
                const option = document.createElement('option');
                option.value = typeKey;
                option.textContent = meta.label + ' — ' + formatRupiah(meta.amount);
                if (oldType && oldType === typeKey) {
                    option.selected = true;
                }
                typeSelect.appendChild(option);
            });

            refreshAmountPreview();
        }

        function refreshAmountPreview() {
            if (!bookingSelect || !typeSelect) {
                return;
            }

            const info = bookingPayload[bookingSelect.value] || null;
            const typeKey = typeSelect.value;

            if (!info || !info.options || !info.options[typeKey]) {
                amountPreview.textContent = 'Rp 0';
                return;
            }

            const selectedMeta = info.options[typeKey];
            amountPreview.textContent = formatRupiah(selectedMeta.amount);
            summaryPreview.textContent =
                info.code + ' • Total ' + formatRupiah(info.total) +
                ' • Terverifikasi ' + formatRupiah(info.paid) +
                ' • Sisa ' + formatRupiah(info.remaining);
        }

        if (bookingSelect && typeSelect) {
            bookingSelect.addEventListener('change', refreshTypeOptions);
            typeSelect.addEventListener('change', refreshAmountPreview);
            refreshTypeOptions();
        }

        @if ($recordCashHasErrors)
            if (typeof window.bootstrap !== 'undefined') {
                const cashModalEl = document.getElementById('recordCashModal');
                if (cashModalEl) {
                    new window.bootstrap.Modal(cashModalEl).show();
                }
            }
        @endif
    });
</script>
@endpush
