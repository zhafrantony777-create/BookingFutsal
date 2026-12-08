<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BookingFutsal')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <style>
        :root {
            --bf-green-dark: #142D24;
            --bf-green-dark-hover: #1D3E32;
            --bf-lime: #8BCF45;
            --bf-lime-hover: #7AB839;
            --bf-bg-light: #F4F6F3;
            --bf-surface: #FFFFFF;
            --bf-text-dark: #252B29;
            --bf-text-muted: #5E6864;
            --bf-border: #E1E7DF;
        }

        body.bf-body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--bf-bg-light);
            color: var(--bf-text-dark);
        }

        .bf-navbar {
            background-color: var(--bf-green-dark);
            border-bottom: 3px solid var(--bf-lime);
        }

        .bf-brand {
            letter-spacing: 0.04em;
            color: var(--bf-surface);
        }

        .bf-brand-dot {
            color: var(--bf-lime);
        }

        .bf-navbar .nav-link {
            color: rgba(255, 255, 255, 0.82);
            font-weight: 500;
            padding: 0.5rem 0.9rem;
            border-radius: 0.5rem;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .bf-navbar .nav-link:hover,
        .bf-navbar .nav-link:focus {
            color: var(--bf-surface);
            background-color: rgba(255, 255, 255, 0.08);
        }

        .bf-navbar .nav-link.active {
            color: var(--bf-green-dark);
            background-color: var(--bf-lime);
            font-weight: 700;
        }

        .bf-account-btn {
            background-color: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: var(--bf-surface);
            border-radius: 0.5rem;
            padding: 0.4rem 0.75rem;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .bf-account-btn:hover,
        .bf-account-btn:focus,
        .bf-account-btn.show {
            background-color: var(--bf-green-dark-hover);
            border-color: var(--bf-lime);
            color: var(--bf-surface);
        }

        .bf-avatar-badge {
            width: 28px;
            height: 28px;
            border-radius: 0.4rem;
            background-color: var(--bf-lime);
            color: var(--bf-green-dark);
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .bf-dropdown-menu {
            border: 1px solid var(--bf-border);
            border-radius: 0.625rem;
            box-shadow: 0 10px 25px rgba(20, 45, 36, 0.12);
            padding: 0.5rem;
            min-width: 210px;
        }

        .bf-dropdown-menu .dropdown-item {
            border-radius: 0.4rem;
            padding: 0.5rem 0.75rem;
            color: var(--bf-text-dark);
            font-weight: 500;
        }

        .bf-dropdown-menu .dropdown-item:hover,
        .bf-dropdown-menu .dropdown-item:focus {
            background-color: var(--bf-bg-light);
            color: var(--bf-green-dark);
        }

        .bf-dropdown-menu .dropdown-item.active {
            background-color: rgba(139, 207, 69, 0.22);
            color: var(--bf-green-dark);
            font-weight: 600;
        }

        .bf-card {
            background-color: var(--bf-surface);
            border: 1px solid var(--bf-border);
            border-radius: 0.75rem;
        }

        .bf-footer {
            background-color: var(--bf-green-dark);
            color: rgba(255, 255, 255, 0.8);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        @media (max-width: 991.98px) {
            .bf-navbar .navbar-nav {
                padding-top: 0.75rem;
                padding-bottom: 0.5rem;
                gap: 0.25rem;
            }

            .bf-account-wrapper {
                padding-top: 0.75rem;
                margin-top: 0.25rem;
                border-top: 1px solid rgba(255, 255, 255, 0.14);
                width: 100%;
            }

            .bf-account-wrapper .dropdown,
            .bf-account-wrapper .bf-account-btn {
                width: 100%;
            }
        }
    </style>

    @stack('styles')
</head>
<body class="bf-body d-flex flex-column min-vh-100">
    @include('customer.partials.navbar')

    <main class="flex-grow-1 py-4 py-md-5">
        <div class="container">
            @yield('content')
        </div>
    </main>

    @include('customer.partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    @stack('scripts')
</body>
</html>
