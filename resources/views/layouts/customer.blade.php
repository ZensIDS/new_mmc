<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4f46e5">
    <title>@yield('title', 'Akun Saya')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            /* Nama variabel lama dipertahankan agar halaman customer lain (mis. saldo) tetap bekerja. */
            --ink: #1e1b4b;
            --ink-soft: #6b7280;
            --paper: #f5f6fb;
            --surface: #ffffff;
            --line: #e6e8f0;
            --in: #059669;
            --out: #dc2626;
            --focus: #6366f1;
            /* Baru */
            --brand: #4f46e5;
            --brand-2: #7c3aed;
            --brand-soft: #eef2ff;
            --radius: 18px;
            --shadow: 0 10px 30px -14px rgba(49, 46, 129, .25);
        }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            background: var(--paper);
            color: var(--ink);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            font-size: 16px;
            line-height: 1.5;
            overflow-x: hidden;
            padding-bottom: env(safe-area-inset-bottom, 0px);
            -webkit-font-smoothing: antialiased;
        }

        /* ---------- Header ---------- */
        .topbar {
            position: sticky; top: 0; z-index: 20;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: calc(12px + env(safe-area-inset-top, 0px)) 16px 12px;
            background: rgba(255, 255, 255, .88);
            -webkit-backdrop-filter: saturate(180%) blur(14px);
            backdrop-filter: saturate(180%) blur(14px);
            border-bottom: 1px solid var(--line);
        }
        .topbar .me { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .avatar {
            flex: none; width: 42px; height: 42px; border-radius: 14px;
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 17px; color: #fff; text-transform: uppercase;
            background: linear-gradient(135deg, var(--brand), var(--brand-2));
            box-shadow: 0 8px 18px -8px rgba(79, 70, 229, .8);
        }
        .topbar .who { min-width: 0; line-height: 1.25; }
        .topbar .who small { display: block; font-size: 12.5px; color: var(--ink-soft); font-weight: 500; }
        .topbar .who strong { display: block; font-size: 16px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .topbar form { margin: 0; flex: none; }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 44px; padding: 0 16px;
            font: inherit; font-size: 15px; font-weight: 600;
            color: var(--ink); background: var(--surface);
            border: 1px solid var(--line); border-radius: 12px;
            cursor: pointer;
        }
        .btn:hover { background: #f8f9fd; }
        .btn:focus-visible, .chip:focus-visible { outline: 3px solid var(--focus); outline-offset: 2px; }
        .btn-logout svg { flex: none; }

        /* ---------- Menu ---------- */
        .tabs-wrap { padding: 14px 16px 0; max-width: 560px; margin: 0 auto; }
        .tabs {
            display: flex; gap: 4px; padding: 5px;
            background: #e9ebf5; border-radius: 16px;
            overflow-x: auto; scrollbar-width: none;
        }
        .tabs::-webkit-scrollbar { display: none; }
        .tabs a {
            flex: 1 1 0; display: flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 44px; padding: 0 14px; white-space: nowrap;
            color: var(--ink-soft); font-weight: 600; font-size: 15px; text-decoration: none;
            border-radius: 12px;
        }
        .tabs a[aria-current="page"] {
            color: var(--brand); background: #fff;
            box-shadow: 0 2px 8px rgba(30, 27, 75, .1);
        }
        .tabs a:focus-visible { outline: 3px solid var(--focus); outline-offset: 0; }

        .page { max-width: 560px; margin: 0 auto; padding: 18px 16px 32px; }

        /* Kartu saldo di halaman Saldo ikut tema baru tanpa mengubah saldo.blade.php */
        .page .balance {
            background: linear-gradient(135deg, #4338ca 0%, #6d28d9 100%);
            box-shadow: 0 18px 36px -18px rgba(79, 70, 229, .75);
            border-radius: 22px;
        }
        .page .sum > div { border-radius: 16px; box-shadow: var(--shadow); border-color: transparent; }
        .page .row { border-radius: 14px; }
        .chip[aria-pressed="true"] { background: var(--brand) !important; border-color: var(--brand) !important; }

        @media (prefers-reduced-motion: no-preference) {
            .btn, .chip, .tabs a { transition: background-color .15s, color .15s, box-shadow .15s; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <header class="topbar">
        <div class="me">
            <span class="avatar" aria-hidden="true">{{ mb_substr(trim(auth()->user()->name), 0, 1) }}</span>
            <div class="who">
                <small>Halo,</small>
                <strong>{{ auth()->user()->name }}</strong>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-logout">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                Keluar
            </button>
        </form>
    </header>

    <div class="tabs-wrap">
        <nav class="tabs" aria-label="Menu akun">
            @if (auth()->user()->canHaveWallet())
                <a href="{{ route('customer.saldo') }}" @if (request()->routeIs('customer.saldo')) aria-current="page" @endif>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12V8H6a2 2 0 0 1 0-4h12v4"/><path d="M4 6v12a2 2 0 0 0 2 2h14v-4"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/></svg>
                    Saldo
                </a>
            @endif
            <a href="{{ route('customer.password') }}" @if (request()->routeIs('customer.password')) aria-current="page" @endif>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                Ganti password
            </a>
        </nav>
    </div>

    <main class="page">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>