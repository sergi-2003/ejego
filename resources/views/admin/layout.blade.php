<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Panel') | EJEGO</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy-950: #060f33;
            --navy-900: #0a1a57;
            --navy-800: #11287a;
            --blue-600: #1e4fe0;
            --blue-500: #3b66f5;
            --blue-100: #e4ecff;
            --yellow: #ffcb05;
            --yellow-soft: #fff4c2;
            --red: #e23b4e;
            --red-100: #ffe1e5;
            --red-700: #b3122f;
            --mint: #14b87a;
            --ok-bg: #d9f6ea;
            --ok-ink: #0b6b47;
            --bg: #f3f6fd;
            --card: #ffffff;
            --ink: #0e1a4a;
            --muted: #62709b;
            --line: #e0e7f7;
            --shadow: 0 1px 2px rgba(10,26,87,.05), 0 10px 28px -6px rgba(10,26,87,.10);
        }

        * { box-sizing: border-box; }
        [hidden] { display: none !important; }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: 'DM Sans', system-ui, -apple-system, 'Segoe UI', Arial, sans-serif;
            line-height: 1.5;
        }

        h1, h2, h3 {
            font-family: 'Bricolage Grotesque', 'DM Sans', system-ui, sans-serif;
            letter-spacing: -0.02em;
            margin: 0;
        }

        a { color: inherit; }
        :focus-visible { outline: 3px solid var(--yellow); outline-offset: 2px; }

        /* Estructura */
        .shell { display: grid; grid-template-columns: 248px 1fr; min-height: 100vh; }

        .sidebar {
            background: var(--navy-900);
            color: #fff;
            padding: 24px 16px;
            display: flex;
            flex-direction: column;
            gap: 28px;
            position: sticky;
            top: 0;
            height: 100vh;
        }

        /* Identidad visual EJEGO en la navegación */
        .brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 13px;
            padding: 17px 12px 20px;
            text-decoration: none;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 18px;
            background:
                radial-gradient(circle at 50% 0%, rgba(255,203,5,.17), transparent 58%),
                linear-gradient(145deg, rgba(0,0,0,.22), rgba(255,255,255,.035));
            box-shadow: 0 12px 28px rgba(0,0,0,.16);
            overflow: hidden;
            position: relative;
            isolation: isolate;
        }

        .brand::after {
            content: "";
            position: absolute;
            z-index: -1;
            width: 145px;
            height: 145px;
            right: -75px;
            bottom: -100px;
            border: 1px solid rgba(255,203,5,.22);
            border-radius: 50%;
            box-shadow: 0 0 0 18px rgba(255,255,255,.025),
                        0 0 0 38px rgba(255,255,255,.018);
        }

        .brand-logo-wrap {
            width: 100%;
            min-height: 105px;
            display: grid;
            place-items: center;
            padding: 5px;
            animation: ejegoLogoEntry .8s cubic-bezier(.2,.8,.2,1) both,
                       ejegoLogoFloat 4.5s ease-in-out 1s infinite;
        }

        .brand-logo {
            display: block;
            width: 100%;
            max-width: 205px;
            max-height: 122px;
            object-fit: contain;
            filter: drop-shadow(0 7px 12px rgba(0,0,0,.32));
        }

        .brand-copy { text-align: center; }
        .brand-name {
            display: block;
            font-family: 'Bricolage Grotesque', sans-serif;
            font-weight: 800;
            font-size: 20px;
            line-height: 1.1;
            letter-spacing: .04em;
            color: #fff;
        }
        .brand-sub {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            color: #c3d2f7;
            letter-spacing: .13em;
            text-transform: uppercase;
        }

        @keyframes ejegoLogoEntry {
            from { opacity: 0; transform: translateY(12px) scale(.94); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes ejegoLogoFloat {
            0%, 100% { translate: 0 0; }
            50% { translate: 0 -4px; }
        }

        .nav { display: flex; flex-direction: column; gap: 4px; }
        .nav a {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 12px;
            border-radius: 10px;
            color: #b8c4ee;
            text-decoration: none;
            font-weight: 500;
            transition: background .15s, color .15s, transform .15s;
        }
        .nav a:hover { background: rgba(255,255,255,.06); color: #fff; }
        .nav a.active { background: rgba(255,203,5,.16); color: var(--yellow); }
        .nav svg, .icon { width: 20px; height: 20px; flex: none; }

        .userbox {
            margin-top: auto;
            border-top: 1px solid rgba(255,255,255,.1);
            padding: 16px 8px 0;
            display: flex; flex-direction: column; gap: 14px;
        }
        .user { display: flex; align-items: center; gap: 12px; }
        .avatar-sm {
            width: 38px; height: 38px; border-radius: 50%;
            background: var(--blue-600); color: #fff;
            display: grid; place-items: center; font-weight: 700;
        }
        .user-name { font-weight: 700; font-size: 14px; line-height: 1.2; }
        .user-role { font-size: 12px; color: #9fb0e0; }

        .logout {
            width: 100%;
            background: transparent;
            border: 1px solid rgba(255,255,255,.22);
            color: #fff;
            padding: 10px 14px;
            border-radius: 10px;
            font: inherit; font-weight: 500;
            cursor: pointer;
            transition: background .15s;
        }
        .logout:hover { background: rgba(255,255,255,.08); }

        .main { padding: 36px clamp(18px, 4vw, 52px) 56px; max-width: 1240px; width: 100%; }

        /* Componentes comunes */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            border: 0; border-radius: 10px;
            padding: 12px 20px;
            font: inherit; font-weight: 700;
            text-decoration: none; cursor: pointer;
            background: var(--yellow); color: var(--navy-900);
            transition: filter .15s, transform .1s;
        }
        .btn:hover { filter: brightness(.96); }
        .btn:active { transform: scale(.98); }
        .btn-dark { background: var(--blue-600); color: #fff; }
        .btn-sm { padding: 8px 14px; font-size: 14px; }

        .panel {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 26px;
        }
        .muted { color: var(--muted); }

        @media (max-width: 860px) {
            .shell { display: block; }
            .sidebar {
                position: static; height: auto;
                flex-direction: row; align-items: center; flex-wrap: wrap;
                gap: 12px 18px; padding: 14px 16px;
            }
            .brand {
                flex-direction: row;
                align-items: center;
                justify-content: flex-start;
                gap: 10px;
                padding: 7px 10px;
                min-width: 0;
                width: auto;
                border-radius: 13px;
            }
            .brand-logo-wrap {
                width: 94px;
                min-height: 54px;
                padding: 0;
                flex: 0 0 94px;
            }
            .brand-logo { max-height: 58px; }
            .brand-copy { text-align: left; }
            .brand-name { font-size: 17px; }
            .brand-sub { display: block; font-size: 9px; }
            .nav { flex-direction: row; gap: 4px; }
            .nav a { padding: 9px 12px; }
            .userbox {
                margin: 0 0 0 auto;
                border: 0;
                padding: 0;
                flex-direction: row;
                align-items: center;
            }
            .user { gap: 0; }
            .logout { width: auto; padding: 8px 12px; }
            .main { padding-top: 24px; }
        }

        /* Movimiento y color */
        body::before {
            content: ''; position: fixed; inset: 0 0 auto 0; height: 4px; z-index: 60;
            background: linear-gradient(90deg, var(--yellow), var(--blue-600), var(--red), var(--yellow));
            background-size: 300% 100%;
            animation: stripe 9s linear infinite;
        }
        @keyframes stripe { to { background-position: 300% 0; } }
        @keyframes rise { from { opacity: 0; transform: translateY(18px); } }
        @keyframes grow-x { from { transform: scaleX(0); } }

        .sidebar {
            background:
                radial-gradient(120% 55% at 0% 100%, rgba(59,102,245,.55), transparent 60%),
                radial-gradient(90% 40% at 100% 0%, rgba(226,59,78,.22), transparent 60%),
                var(--navy-900);
        }

        .nav a { position: relative; }
        .nav a:hover { transform: translateX(3px); }
        .nav a.active::before {
            content: ''; position: absolute; left: -16px; top: 10px; bottom: 10px; width: 4px;
            border-radius: 0 4px 4px 0; background: var(--yellow);
        }

        .main > * { animation: rise .65s cubic-bezier(.2,.7,.2,1) both; }
        .main > *:nth-child(2) { animation-delay: .1s; }
        .main > *:nth-child(3) { animation-delay: .2s; }

        .btn {
            position: relative; overflow: hidden;
            box-shadow: 0 8px 18px -8px rgba(10,26,87,.55);
            transition: transform .15s, box-shadow .15s;
        }
        .btn::after {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(110deg, transparent 30%, rgba(255,255,255,.5) 50%, transparent 70%);
            transform: translateX(-120%);
        }
        .btn:hover { filter: none; transform: translateY(-2px); box-shadow: 0 12px 24px -8px rgba(10,26,87,.6); }
        .btn:hover::after { transform: translateX(120%); transition: transform .7s; }
        .btn:active { transform: scale(.98); }
        .btn-dark { background: linear-gradient(135deg, var(--blue-600), var(--blue-500)); }

        .panel { box-shadow: var(--shadow); border-color: transparent; border-radius: 18px; }

        @media (max-width: 860px) {
            .nav a.active::before { display: none; }
            .nav a:hover { transform: none; }
        }

        @media (max-width: 520px) {
            .sidebar { align-items: stretch; }
            .brand { flex: 1 1 100%; }
            .brand-logo-wrap { width: 86px; flex-basis: 86px; }
            .nav { width: 100%; }
            .nav a { flex: 1; justify-content: center; font-size: 13px; }
            .userbox { margin-left: auto; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
@php
    $nombreAdmin = isset($admin) ? ($admin->nombres ?? 'Administrador') : 'Administrador';
    $inicialAdmin = mb_strtoupper(mb_substr($nombreAdmin, 0, 1));
    $urlPanel = \Illuminate\Support\Facades\Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin');
@endphp

<div class="shell">
    <aside class="sidebar">
        <a href="{{ $urlPanel }}" class="brand" aria-label="EJEGO - Ir al panel administrativo">
            <span class="brand-logo-wrap">
                <img
                    src="{{ asset('images/logodrive.png') }}"
                    alt="Logo oficial de EJEGO"
                    class="brand-logo"
                    fetchpriority="high"
                >
            </span>
            <span class="brand-copy">
                <span class="brand-name">EJEGO</span>
                <span class="brand-sub">Administración</span>
            </span>
        </a>

        <nav class="nav" aria-label="Principal">
            <a href="{{ $urlPanel }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                Panel
            </a>
            <a href="{{ route('admin.conductores.index') }}" class="{{ request()->routeIs('admin.conductores.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 17h14l-1.4-5.6A2 2 0 0 0 15.7 10H8.3a2 2 0 0 0-1.9 1.4L5 17Z"/><path d="M3 17h18v2a1 1 0 0 1-1 1h-2v-2M3 17v2a1 1 0 0 0 1 1h2v-2"/><circle cx="8" cy="14" r=".6"/><circle cx="16" cy="14" r=".6"/></svg>
                Conductores
            </a>

            <a href="{{ route('admin.sanciones.index') }}" class="{{ request()->routeIs('admin.sanciones.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3 4.5 6v5.5c0 4.6 3.2 7.8 7.5 9.5 4.3-1.7 7.5-4.9 7.5-9.5V6L12 3Z"/>
                    <path d="M12 8v5"/>
                    <path d="M12 16h.01"/>
                </svg>
                Sanciones
            </a>
        </nav>

        <div class="userbox">
            <div class="user">
                <span class="avatar-sm">{{ $inicialAdmin }}</span>
                <span>
                    <span class="user-name">{{ $nombreAdmin }}</span><br>
                    <span class="user-role">Administrador</span>
                </span>
            </div>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="logout">Cerrar sesión</button>
            </form>
        </div>
    </aside>

    <div class="main">
        @yield('content')
    </div>
</div>

@stack('scripts')
</body>
</html>
