@extends('admin.layout')

@section('title', 'Panel')

@push('styles')
<style>
    .hero {
        position: relative;
        overflow: hidden;
        background: linear-gradient(125deg, #0a1a57 0%, #1634a8 45%, #2f5bf0 100%);
        background-size: 220% 220%;
        animation: rise .65s cubic-bezier(.2,.7,.2,1) both, drift 16s ease-in-out infinite alternate;
        color: #fff;
        border-radius: 22px;
        padding: clamp(26px, 4vw, 44px);
        min-height: 250px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 12px;
    }

    .hero-bg { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }

    .hero > *:not(.hero-bg):not(.blob):not(.road):not(.car) { position: relative; }

    .hero-hello { color: #9fb0e0; font-size: 15px; }

    .hero h1 {
        font-size: clamp(30px, 4.6vw, 52px);
        line-height: 1.04;
        font-weight: 800;
        max-width: 17ch;
    }

    .hero h1 .n { color: var(--yellow); }
    .hero p { margin: 0; color: #cbd6fa; max-width: 46ch; }
    .hero .btn { align-self: flex-start; margin-top: 8px; }

    .grid {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 18px;
        margin-top: 18px;
    }

    .panel h2 { font-size: 20px; font-weight: 700; margin-bottom: 6px; }

    .track {
        display: flex;
        height: 14px;
        border-radius: 99px;
        overflow: hidden;
        background: var(--line);
        margin: 22px 0 18px;
    }

    .track span {
        display: block;
        height: 100%;
        width: var(--w);
        animation: grow 1.2s .35s cubic-bezier(.2,.7,.2,1) both;
    }

    .seg-wait { background: var(--yellow); }
    .seg-ok { background: var(--mint); }

    .legend {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
    }

    .legend-item { display: flex; gap: 12px; align-items: flex-start; }
    .dot { width: 12px; height: 12px; border-radius: 50%; margin-top: 7px; flex: none; }
    .legend-num { font-family: 'Bricolage Grotesque', sans-serif; font-size: 34px; font-weight: 800; line-height: 1; }
    .legend-label { font-size: 14px; color: var(--muted); }
    .rate { margin: 20px 0 0; padding-top: 16px; border-top: 1px solid var(--line); font-size: 14px; color: var(--muted); }
    .rate strong { color: var(--ink); }

    .verify { display: flex; flex-direction: column; gap: 14px; }

    .verify .icon-wrap {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: var(--yellow-soft);
        color: #8a6500;
        display: grid;
        place-items: center;
    }

    .verify p { margin: 0; color: var(--muted); }
    .verify .btn { align-self: flex-start; margin-top: auto; }

    /* INDICADORES OPERATIVOS */
    .operations-title {
        margin: 30px 0 14px;
        font-size: 21px;
        font-weight: 800;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-top: 16px;
    }

    .stat-card {
        background: var(--surface, #fff);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 22px;
        min-width: 0;
    }

    .stat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        font-size: 21px;
        background: var(--yellow-soft);
    }

    .stat-value {
        font-size: 34px;
        font-weight: 800;
        margin-top: 18px;
        line-height: 1;
    }

    .stat-label {
        font-size: 14px;
        font-weight: 700;
        margin-top: 9px;
    }

    .stat-description {
        color: var(--muted);
        font-size: 12px;
        margin-top: 7px;
    }

    @media (max-width: 900px) {
        .grid { grid-template-columns: 1fr; }
        .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 480px) {
        .stats-grid { grid-template-columns: 1fr; }
        .legend { grid-template-columns: 1fr 1fr; }
    }

    .hero { padding-bottom: 84px; }

    @keyframes drift { to { background-position: 100% 100%; } }
    @keyframes grow { from { width: 0; } }
    @keyframes floaty { to { transform: translate(-30px, 24px) scale(1.15); } }
    @keyframes drive { from { left: -90px; } to { left: 100%; } }
    @keyframes road { to { background-position: -28px 0; } }
    @keyframes spin { to { transform: rotate(360deg); } }
    @keyframes draw { from { stroke-dashoffset: 14; } }
    @keyframes bob { 50% { transform: translateY(-4px); } }

    .blob {
        position: absolute;
        border-radius: 50%;
        filter: blur(42px);
        pointer-events: none;
    }

    .blob.b1 {
        width: 230px;
        height: 230px;
        right: -50px;
        top: -70px;
        background: var(--yellow);
        opacity: .33;
        animation: floaty 9s ease-in-out infinite alternate;
    }

    .blob.b2 {
        width: 190px;
        height: 190px;
        right: 24%;
        bottom: -90px;
        background: var(--red);
        opacity: .35;
        animation: floaty 11s ease-in-out infinite alternate-reverse;
    }

    .road {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 22px;
        height: 3px;
        background-image: linear-gradient(90deg, rgba(255,255,255,.55) 50%, transparent 50%);
        background-size: 28px 3px;
        animation: road 1s linear infinite;
    }

    .car {
        position: absolute;
        bottom: 24px;
        left: -90px;
        width: 74px;
        animation: drive 9s linear infinite;
    }

    .wheel { transform-box: fill-box; transform-origin: center; animation: spin .6s linear infinite; }

    .legend-item { animation: rise .6s both; }
    .legend-item:nth-child(1) { animation-delay: .5s; }
    .legend-item:nth-child(2) { animation-delay: .65s; }
    .verify .icon-wrap { animation: bob 3.4s ease-in-out infinite; }
    .check { stroke-dasharray: 14; animation: draw .7s .9s ease both; }
</style>
@endpush

@section('content')
@php
    $total = $pendientes + $aprobados;
    $pctPend = $total > 0 ? round($pendientes * 100 / $total) : 0;
    $pctOk = $total > 0 ? 100 - $pctPend : 0;
@endphp

<section class="hero">
    <svg class="hero-bg" viewBox="0 0 800 300" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
        <g fill="none" stroke="#ffffff" stroke-opacity=".07" stroke-width="1.5">
            <ellipse cx="690" cy="70" rx="40" ry="28"/>
            <ellipse cx="690" cy="70" rx="80" ry="56"/>
            <ellipse cx="690" cy="70" rx="120" ry="84"/>
            <ellipse cx="690" cy="70" rx="160" ry="112"/>
            <ellipse cx="690" cy="70" rx="200" ry="140"/>
            <ellipse cx="690" cy="70" rx="240" ry="168"/>
            <ellipse cx="690" cy="70" rx="280" ry="196"/>
            <ellipse cx="690" cy="70" rx="320" ry="224"/>
            <ellipse cx="560" cy="290" rx="40" ry="26"/>
            <ellipse cx="560" cy="290" rx="85" ry="55"/>
            <ellipse cx="560" cy="290" rx="130" ry="85"/>
            <ellipse cx="560" cy="290" rx="175" ry="115"/>
        </g>
        <circle cx="690" cy="70" r="90" fill="#ffc400" fill-opacity=".10"/>
    </svg>

    <span class="blob b1"></span>
    <span class="blob b2"></span>
    <span class="road"></span>

    <svg class="car" viewBox="0 0 74 34" aria-hidden="true">
        <ellipse cx="37" cy="31.5" rx="31" ry="2.4" fill="#000" opacity=".25"/>
        <path d="M3 24V19Q3 16 7 15L18 13L26 6Q28 4 32 4H46Q50 4 53 7L58 13L67 15Q71 16 71 20V24Z" fill="#ffcb05"/>
        <path d="M4 20.5H70" stroke="#e23b4e" stroke-width="1.6"/>
        <path d="M24 13L29 7Q30 6 32 6H37V13ZM40 6H46Q48 6 50 8L54 13H40Z" fill="#0a1a57" opacity=".88"/>
        <rect x="68" y="18" width="4" height="3" rx="1" fill="#fff7c2"/>
        <rect x="2" y="18" width="3" height="3" rx="1" fill="#e23b4e"/>
        <g class="wheel">
            <circle cx="20" cy="25" r="6" fill="#0a1a57"/>
            <circle cx="20" cy="25" r="3" fill="#cbd6fa"/>
            <path d="M20 22v6M17 25h6" stroke="#0a1a57" stroke-width="1.2"/>
        </g>
        <g class="wheel">
            <circle cx="54" cy="25" r="6" fill="#0a1a57"/>
            <circle cx="54" cy="25" r="3" fill="#cbd6fa"/>
            <path d="M54 22v6M51 25h6" stroke="#0a1a57" stroke-width="1.2"/>
        </g>
    </svg>

    <span class="hero-hello">Hola, {{ $admin->nombres }}</span>

    @if($pendientes > 0)
        <h1>
            <span class="n" data-count="{{ $pendientes }}">{{ $pendientes }}</span>
            {{ $pendientes == 1 ? 'solicitud espera' : 'solicitudes esperan' }} tu revisión
        </h1>
        <p>Abre cada solicitud, revisa los documentos del conductor y decide si queda habilitado.</p>
        <a href="{{ route('admin.conductores.index') }}" class="btn">Revisar solicitudes</a>
    @else
        <h1>No hay solicitudes pendientes</h1>
        <p>Todo está al día. Cuando un conductor se registre, aparecerá aquí para tu revisión.</p>
        <a href="{{ route('admin.conductores.index') }}" class="btn">Ver conductores</a>
    @endif
</section>

<div class="grid">
    <section class="panel">
        <h2>Estado de las solicitudes</h2>
        <p class="muted" style="margin:0">Así se reparten los conductores registrados.</p>

        <div class="track" role="img" aria-label="{{ $pendientes }} por revisar y {{ $aprobados }} aprobados">
            <span class="seg-wait" style="--w: {{ $pctPend }}%"></span>
            <span class="seg-ok" style="--w: {{ $pctOk }}%"></span>
        </div>

        <div class="legend">
            <div class="legend-item">
                <span class="dot seg-wait"></span>
                <div>
                    <div class="legend-num" data-count="{{ $pendientes }}">{{ $pendientes }}</div>
                    <div class="legend-label">Por revisar</div>
                </div>
            </div>

            <div class="legend-item">
                <span class="dot seg-ok"></span>
                <div>
                    <div class="legend-num" data-count="{{ $aprobados }}">{{ $aprobados }}</div>
                    <div class="legend-label">Conductores aprobados</div>
                </div>
            </div>
        </div>

        <p class="rate">
            @if($total > 0)
                De {{ $total }} {{ $total == 1 ? 'conductor registrado' : 'conductores registrados' }},
                <strong>{{ $pctOk }}%</strong> ya está aprobado.
            @else
                Aún no hay conductores registrados.
            @endif
        </p>
    </section>

    <section class="panel verify">
        <span class="icon-wrap">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 3 4 6v6c0 4.5 3.2 8.2 8 9 4.8-.8 8-4.5 8-9V6l-8-3Z"/>
                <path class="check" d="m9 12 2 2 4-4"/>
            </svg>
        </span>
        <h2>Verificación de conductores</h2>
        <p>Consulta las solicitudes y revisa los documentos antes de tomar una decisión.</p>
        <a href="{{ route('admin.conductores.index') }}" class="btn btn-dark">Ver solicitudes</a>
    </section>
</div>

{{-- CENTRO DE CONTROL OPERATIVO --}}
<h2 class="operations-title">Control operativo de EJEGO</h2>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon">🚗</div>
        </div>
        <div class="stat-value">{{ $vehiculosEnLinea ?? 0 }}</div>
        <div class="stat-label">Vehículos en línea</div>
        <div class="stat-description">
            Vehículos activos, verificados y con conductor disponible.
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon">👥</div>
        </div>
        <div class="stat-value">—</div>
        <div class="stat-label">Usuarios conectados</div>
        <div class="stat-description">
            Pendiente de implementar el registro de actividad.
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon">🚕</div>
        </div>
        <div class="stat-value">{{ $serviciosTomados ?? 0 }}</div>
        <div class="stat-label">Servicios tomados</div>
        <div class="stat-description">
            Viajes que tienen un conductor asignado.
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon">⏳</div>
        </div>
        <div class="stat-value">{{ $serviciosPendientes ?? 0 }}</div>
        <div class="stat-label">Servicios pendientes</div>
        <div class="stat-description">
            Solicitudes que buscan conductor.
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Los números suben desde cero una sola vez al cargar.
    (function () {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        document.querySelectorAll('[data-count]').forEach(function (el) {
            var target = parseInt(el.dataset.count, 10) || 0;
            if (target === 0) return;

            var start = null;
            var duration = 900;

            function step(ts) {
                if (!start) start = ts;

                var p = Math.min((ts - start) / duration, 1);
                el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));

                if (p < 1) requestAnimationFrame(step);
            }

            el.textContent = '0';
            requestAnimationFrame(step);
        });
    })();
</script>
@endpush
