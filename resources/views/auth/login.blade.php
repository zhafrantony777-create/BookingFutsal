@extends('layouts.app')

@section('title', 'Login - BookingFutsal')

@section('content')
@php
    $activeTab = ($errors->staff->any() || old('auth_tab') === 'staff' || session('auth_tab') === 'staff')
        ? 'staff'
        : 'customer';
@endphp

<style>
    .bf-auth-card {
        border: 1px solid #E1E7DF;
        border-radius: 0.875rem;
        overflow: hidden;
        background-color: #FFFFFF;
    }

    .bf-auth-header {
        background: linear-gradient(135deg, #142D24 0%, #1D3E32 100%);
        border-bottom: 3px solid #8BCF45;
        color: #FFFFFF;
    }

    .bf-auth-tabs {
        background-color: #F4F6F3;
        border: 1px solid #E1E7DF;
        border-radius: 0.65rem;
        padding: 0.3rem;
        gap: 0.3rem;
    }

    .bf-auth-tabs .nav-link {
        color: #252B29;
        font-weight: 600;
        font-size: 0.94rem;
        border-radius: 0.5rem;
        padding: 0.65rem 0.75rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .bf-auth-tabs .nav-link:hover {
        color: #142D24;
        background-color: rgba(20, 45, 36, 0.06);
    }

    .bf-auth-tabs .nav-link.active#customer-login-tab {
        background-color: #142D24;
        color: #FFFFFF;
    }

    .bf-auth-tabs .nav-link.active#staff-login-tab {
        background-color: #8BCF45;
        color: #142D24;
        font-weight: 700;
    }

    .bf-role-banner-customer {
        background-color: #F4F6F3;
        border: 1px solid #E1E7DF;
        border-left: 4px solid #142D24;
        border-radius: 0.55rem;
    }

    .bf-role-banner-staff {
        background-color: rgba(139, 207, 69, 0.14);
        border: 1px solid rgba(20, 45, 36, 0.18);
        border-left: 4px solid #8BCF45;
        border-radius: 0.55rem;
    }

    .bf-badge-customer {
        background-color: #142D24;
        color: #FFFFFF;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.25rem 0.55rem;
        border-radius: 0.4rem;
    }

    .bf-badge-staff {
        background-color: #8BCF45;
        color: #142D24;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.25rem 0.55rem;
        border-radius: 0.4rem;
    }

    .bf-btn-primary {
        background-color: #142D24;
        border-color: #142D24;
        color: #FFFFFF;
        font-weight: 600;
        padding: 0.625rem 1rem;
        border-radius: 0.55rem;
    }

    .bf-btn-primary:hover,
    .bf-btn-primary:focus {
        background-color: #1D3E32;
        border-color: #1D3E32;
        color: #FFFFFF;
    }

    .bf-btn-lime {
        background-color: #8BCF45;
        border-color: #8BCF45;
        color: #142D24;
        font-weight: 700;
        padding: 0.625rem 1rem;
        border-radius: 0.55rem;
    }

    .bf-btn-lime:hover,
    .bf-btn-lime:focus {
        background-color: #7AB839;
        border-color: #7AB839;
        color: #142D24;
    }
</style>

<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
        <div class="bf-auth-card shadow-sm">
            <div class="bf-auth-header p-4">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                    <span class="fw-bold small text-uppercase" style="letter-spacing: 0.06em; color: #8BCF45;">
                        BookingFutsal
                    </span>
                    <span class="badge bg-white bg-opacity-10 text-white fw-normal">Portal Masuk</span>
                </div>
                <h1 class="h4 fw-bold mb-1">Masuk ke Akun Anda</h1>
                <p class="text-white-50 small mb-0">
                    Pilih jenis akun untuk melanjutkan sebagai Pelanggan atau Admin/Kasir.
                </p>
            </div>

            <div class="p-4">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show small" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                <ul class="nav nav-pills nav-fill bf-auth-tabs mb-4" id="loginTypeTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link {{ $activeTab === 'customer' ? 'active' : '' }}"
                            id="customer-login-tab"
                            data-bs-toggle="pill"
                            data-bs-target="#customer-login-pane"
                            type="button"
                            role="tab"
                            aria-controls="customer-login-pane"
                            aria-selected="{{ $activeTab === 'customer' ? 'true' : 'false' }}"
                        >
                            Pelanggan
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link {{ $activeTab === 'staff' ? 'active' : '' }}"
                            id="staff-login-tab"
                            data-bs-toggle="pill"
                            data-bs-target="#staff-login-pane"
                            type="button"
                            role="tab"
                            aria-controls="staff-login-pane"
                            aria-selected="{{ $activeTab === 'staff' ? 'true' : 'false' }}"
                        >
                            Admin/Kasir
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="loginTypeTabContent">
                    {{-- Tab Login Pelanggan --}}
                    <div
                        class="tab-pane fade {{ $activeTab === 'customer' ? 'show active' : '' }}"
                        id="customer-login-pane"
                        role="tabpanel"
                        aria-labelledby="customer-login-tab"
                        tabindex="0"
                    >
                        <div class="bf-role-banner-customer p-3 mb-4">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <h2 class="h6 fw-bold mb-0" style="color: #142D24;">Login Pelanggan</h2>
                                <span class="bf-badge-customer">Pelanggan</span>
                            </div>
                            <p class="text-muted small mb-0">
                                Masuk menggunakan username dan password pelanggan untuk memesan lapangan futsal.
                            </p>
                        </div>

                        <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="customer-name" class="form-label fw-medium">Username</label>
                                <input
                                    type="text"
                                    id="customer-name"
                                    name="name"
                                    value="{{ $activeTab === 'customer' ? old('name') : '' }}"
                                    class="form-control @error('name') is-invalid @enderror"
                                    placeholder="Masukkan username pelanggan"
                                    autocomplete="username"
                                    required
                                    @if ($activeTab === 'customer') autofocus @endif
                                >
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label for="customer-password" class="form-label fw-medium">Password</label>
                                <input
                                    type="password"
                                    id="customer-password"
                                    name="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    placeholder="Masukkan password"
                                    autocomplete="current-password"
                                    required
                                >
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn bf-btn-primary w-100">
                                Login Pelanggan
                            </button>
                        </form>

                        <hr class="my-4">
                        <p class="text-center small mb-0">
                            Belum punya akun?
                            <a href="{{ route('register') }}" class="fw-semibold text-decoration-none" style="color: #142D24;">
                                Daftar di sini
                            </a>
                        </p>
                    </div>

                    {{-- Tab Login Admin/Kasir --}}
                    <div
                        class="tab-pane fade {{ $activeTab === 'staff' ? 'show active' : '' }}"
                        id="staff-login-pane"
                        role="tabpanel"
                        aria-labelledby="staff-login-tab"
                        tabindex="0"
                    >
                        <div class="bf-role-banner-staff p-3 mb-4">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <h2 class="h6 fw-bold mb-0" style="color: #142D24;">Login Admin / Kasir</h2>
                                <span class="bf-badge-staff">Portal Staf</span>
                            </div>
                            <p class="small mb-0" style="color: #252B29;">
                                Form ini digunakan oleh <strong>Admin</strong> dan <strong>Kasir</strong> BookingFutsal untuk mengakses dashboard staf.
                            </p>
                        </div>

                        <form method="POST" action="{{ route('staff.login.attempt') }}" novalidate>
                            @csrf
                            <input type="hidden" name="auth_tab" value="staff">

                            <div class="mb-3">
                                <label for="staff-name" class="form-label fw-medium">Username</label>
                                <input
                                    type="text"
                                    id="staff-name"
                                    name="name"
                                    value="{{ $activeTab === 'staff' ? old('name') : '' }}"
                                    class="form-control @error('name', 'staff') is-invalid @enderror"
                                    placeholder="Masukkan username Admin atau Kasir"
                                    autocomplete="username"
                                    required
                                    @if ($activeTab === 'staff') autofocus @endif
                                >
                                @error('name', 'staff')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label for="staff-password" class="form-label fw-medium">Password</label>
                                <input
                                    type="password"
                                    id="staff-password"
                                    name="password"
                                    class="form-control @error('password', 'staff') is-invalid @enderror"
                                    placeholder="Masukkan password"
                                    autocomplete="current-password"
                                    required
                                >
                                @error('password', 'staff')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn bf-btn-lime w-100">
                                Login Admin / Kasir
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.bootstrap !== 'undefined') {
            return;
        }

        const tabButtons = document.querySelectorAll('#loginTypeTabs [data-bs-toggle="pill"]');
        const tabPanes = document.querySelectorAll('#loginTypeTabContent .tab-pane');

        tabButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                const targetSelector = button.getAttribute('data-bs-target');
                const targetPane = targetSelector ? document.querySelector(targetSelector) : null;

                if (!targetPane) {
                    return;
                }

                tabButtons.forEach(function (btn) {
                    btn.classList.remove('active');
                    btn.setAttribute('aria-selected', 'false');
                });

                tabPanes.forEach(function (pane) {
                    pane.classList.remove('show', 'active');
                });

                button.classList.add('active');
                button.setAttribute('aria-selected', 'true');
                targetPane.classList.add('show', 'active');
            });
        });
    });
</script>
@endsection
