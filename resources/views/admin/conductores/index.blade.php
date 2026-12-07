@extends('admin.layout')

@section('title', 'Solicitudes de conductores')

@push('styles')
<style>
    .drivers-page{--ej-green:#087443;--ej-green-dark:#075b36;--ej-ink:#17231d;--ej-muted:#718078;--ej-line:#e7ede9;--ej-bg:#f7faf8;color:var(--ej-ink)}
    .drivers-page *{box-sizing:border-box}
    .drivers-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin:4px 0 24px}
    .drivers-eyebrow{display:flex;align-items:center;gap:8px;color:var(--ej-green);font-size:11px;font-weight:800;letter-spacing:.13em;text-transform:uppercase;margin-bottom:8px}
    .drivers-eyebrow:before{content:"";width:22px;height:2px;background:#e5b91e;border-radius:2px}
    .drivers-heading h1{font-size:clamp(25px,3vw,32px);line-height:1.15;letter-spacing:-.04em;margin:0;font-weight:800;color:var(--ej-ink)}
    .drivers-heading p{margin:8px 0 0;color:var(--ej-muted);font-size:14px}
    .drivers-mark{display:flex;align-items:center;gap:12px;padding:12px 15px;border:1px solid var(--ej-line);background:#fff;border-radius:14px}
    .drivers-mark img{width:48px;height:42px;object-fit:contain}
    .drivers-mark strong{display:block;font-size:13px}
    .drivers-mark span{display:block;font-size:11px;color:var(--ej-muted);margin-top:2px}
    .drivers-flash{display:flex;align-items:center;gap:10px;padding:13px 16px;border-radius:12px;margin-bottom:16px;font-size:13px;font-weight:650}
    .drivers-flash svg{width:19px;height:19px;flex:none}
    .drivers-flash.success{background:#eaf7ef;color:#17633b;border:1px solid #cfe9d8}
    .drivers-flash.error{background:#fff0f0;color:#a52d32;border:1px solid #f2d2d3}
    .drivers-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin-bottom:20px}
    .drivers-stat{display:flex;align-items:center;gap:13px;min-width:0;padding:17px;background:#fff;border:1px solid var(--ej-line);border-radius:15px}
    .drivers-stat-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:12px;background:#f0f5f2;color:var(--ej-green);flex:none}
    .drivers-stat-icon svg{width:20px;height:20px}
    .drivers-stat strong{display:block;font-size:25px;line-height:1.05;letter-spacing:-.04em}
    .drivers-stat span{display:block;color:var(--ej-muted);font-size:12px;margin-top:5px}
    .drivers-stat.pending .drivers-stat-icon{background:#fff7df;color:#946900}
    .drivers-stat.approved .drivers-stat-icon{background:#eaf7ef;color:#187044}
    .drivers-stat.rejected .drivers-stat-icon{background:#fff0f0;color:#b33b40}
    .drivers-toolbar{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:17px 19px;border-bottom:1px solid var(--ej-line);background:#fff}
    .drivers-toolbar-title h2{margin:0;font-size:16px;font-weight:800;letter-spacing:-.02em}
    .drivers-toolbar-title p{margin:4px 0 0;color:var(--ej-muted);font-size:12px}
    .drivers-tools{display:flex;align-items:center;justify-content:flex-end;gap:10px;flex-wrap:wrap}
    .drivers-search{position:relative;width:min(310px,100%)}
    .drivers-search svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:17px;height:17px;color:#8b9991;pointer-events:none}
    .drivers-search input{width:100%;height:40px;padding:0 13px 0 38px;border:1px solid var(--ej-line);border-radius:10px;background:#fbfdfb;color:var(--ej-ink);font:inherit;font-size:13px;outline:none}
    .drivers-search input:focus{border-color:#8bbba1;box-shadow:0 0 0 3px rgba(8,116,67,.09)}
    .drivers-filters{display:flex;gap:5px;padding:4px;background:#f3f6f4;border-radius:11px}
    .drivers-filter{border:0;border-radius:8px;background:transparent;color:#69766f;padding:8px 11px;font:inherit;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap}
    .drivers-filter:hover{color:var(--ej-green)}
    .drivers-filter.active{background:#fff;color:var(--ej-green);box-shadow:0 1px 4px rgba(20,40,28,.09)}
    .drivers-table-card{overflow:hidden;background:#fff;border:1px solid var(--ej-line);border-radius:17px;box-shadow:0 5px 20px rgba(20,45,30,.035)}
    .drivers-table-wrap{overflow-x:auto}
    .drivers-table{width:100%;min-width:850px;border-collapse:separate;border-spacing:0}
    .drivers-table thead th{padding:12px 17px;text-align:left;background:#f8faf9;color:#849188;border-bottom:1px solid var(--ej-line);font-size:10px;font-weight:800;letter-spacing:.09em;text-transform:uppercase;white-space:nowrap}
    .drivers-table tbody td{padding:15px 17px;border-bottom:1px solid #edf1ee;vertical-align:middle;font-size:13px}
    .drivers-table tbody tr:last-child td{border-bottom:0}
    .drivers-table tbody tr{transition:background .15s}
    .drivers-table tbody tr:hover{background:#fbfdfb}
    .driver-person{display:flex;align-items:center;gap:11px;min-width:190px}
    .driver-avatar{width:39px;height:39px;display:grid;place-items:center;border-radius:12px;background:#eaf3ed;color:var(--ej-green);font-size:12px;font-weight:850;flex:none}
    .driver-name{font-size:13px;font-weight:800;color:#202c25;line-height:1.3}
    .driver-id{font-size:11px;color:#8a968f;margin-top:4px}
    .driver-city{font-weight:650;color:#35443b}
    .driver-docs{min-width:145px}
    .driver-docs-line{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:11px;color:#65736a;margin-bottom:7px}
    .driver-docs-line strong{color:#34443a;font-size:11px}
    .driver-progress{height:6px;background:#edf2ee;border-radius:99px;overflow:hidden}
    .driver-progress span{display:block;height:100%;border-radius:99px;background:#20a464}
    .driver-progress.incomplete span{background:#e2ad26}
    .driver-status{display:inline-flex;align-items:center;gap:7px;padding:6px 10px;border-radius:99px;font-size:11px;font-weight:800;white-space:nowrap}
    .driver-status:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
    .driver-status.wait{background:#fff7df;color:#896600}
    .driver-status.ok{background:#eaf7ef;color:#17683e}
    .driver-status.bad{background:#fff0f0;color:#ad3439}
    .driver-status.review{background:#eef3ff;color:#435f9b}
    .driver-status.missing{background:#f1f3f2;color:#6d7972}
    .driver-actions{display:flex;align-items:center;justify-content:flex-end;gap:7px;white-space:nowrap}
    .driver-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:34px;padding:7px 11px;border-radius:9px;text-decoration:none;font-size:11px;font-weight:800;border:1px solid transparent;cursor:pointer;transition:background .15s,border-color .15s,transform .15s}
    .driver-btn svg{width:14px;height:14px}
    .driver-btn.review-btn{background:#fff;border-color:#dfe7e1;color:#34443a}
    .driver-btn.review-btn:hover{background:#f5f8f6;border-color:#bdcec2}
    .driver-btn.approve-btn{background:var(--ej-green);color:#fff;box-shadow:0 2px 5px rgba(8,116,67,.15)}
    .driver-btn.approve-btn:hover{background:var(--ej-green-dark);transform:translateY(-1px)}
    .driver-btn:focus-visible,.drivers-filter:focus-visible{outline:3px solid rgba(8,116,67,.2);outline-offset:2px}
    .driver-enabled{display:inline-flex;align-items:center;gap:5px;color:#187044;font-size:11px;font-weight:800}
    .driver-enabled svg{width:15px;height:15px}
    .drivers-empty{padding:48px 20px;text-align:center;color:#7c8981}
    .drivers-empty svg{width:35px;height:35px;color:#9aa89f;margin-bottom:10px}
    .drivers-empty strong{display:block;color:#26342b;font-size:14px;margin-bottom:5px}
    .drivers-empty span{font-size:12px}
    .drivers-footer{display:flex;justify-content:space-between;gap:12px;padding:12px 18px;border-top:1px solid var(--ej-line);color:#87938b;font-size:11px;background:#fff}
    [hidden]{display:none!important}
    @media(max-width:900px){.drivers-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.drivers-toolbar{align-items:flex-start;flex-direction:column}.drivers-tools{width:100%;justify-content:space-between}.drivers-search{flex:1}}
    @media(max-width:600px){.drivers-heading{align-items:flex-start;flex-direction:column}.drivers-mark{display:none}.drivers-stats{gap:9px}.drivers-stat{padding:13px;gap:10px}.drivers-stat-icon{width:36px;height:36px}.drivers-stat strong{font-size:22px}.drivers-stat span{font-size:11px}.drivers-tools{align-items:stretch;flex-direction:column}.drivers-search{width:100%}.drivers-filters{width:100%;overflow-x:auto}.drivers-filter{flex:1;padding:8px 9px}.drivers-footer{flex-direction:column}}
    @media(prefers-reduced-motion:reduce){.drivers-page *{scroll-behavior:auto!important;transition:none!important}}
</style>
@endpush

@section('content')
@php
    $normalizarEstado = fn($valor) => mb_strtolower(trim((string) ($valor ?? 'pendiente')));

    $total = $solicitudes->count();
    $totalRechazados = $solicitudes->filter(fn($s) => in_array($normalizarEstado($s->estado_verificacion), ['rechazado', 'rechazada']))->count();
    $totalAprobados = 0;
    $totalPendientes = 0;
    $totalDocumentos = 0;
    $totalDocumentosAprobados = 0;

    foreach ($solicitudes as $item) {
        $docsItem = $item->usuario?->documentosConductor ?? collect();
        $totalDocumentos += $docsItem->count();
        $totalDocumentosAprobados += $docsItem->filter(fn($d) => $normalizarEstado($d->estado_verificacion) === 'aprobado')->count();

        $vehiculosItem = ($vehiculosPorUsuario ?? collect())->get($item->usuario_id, collect());
        $vehiculosVerificadosItem = $vehiculosItem->isNotEmpty()
            && $vehiculosItem->every(fn($v) => (int) ($v->verificado ?? 0) === 1);

        $perfilAprobadoItem = in_array($normalizarEstado($item->estado_verificacion), ['aprobado', 'aprobada', 'verificado']);
        if ($perfilAprobadoItem && $vehiculosVerificadosItem) {
            $totalAprobados++;
        } else {
            $totalPendientes++;
        }
    }
@endphp

<div class="drivers-page">
    @if(session('success'))
        <div class="drivers-flash success" role="status">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4 10-10"/><circle cx="12" cy="12" r="10"/></svg>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="drivers-flash error" role="alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v5m0 4h.01"/></svg>
            {{ session('error') }}
        </div>
    @endif

    <header class="drivers-heading">
        <div>
            <div class="drivers-eyebrow">Panel de administración · EJEGO</div>
            <h1>Solicitudes de conductores</h1>
            <p>Revisa los registros, valida documentos y gestiona la habilitación de conductores.</p>
        </div>
        <div class="drivers-mark">
            <img src="{{ asset('images/logodrive.png') }}" alt="EJEGO">
            <div><strong>Gestión de conductores</strong><span>Control de registros y validaciones</span></div>
        </div>
    </header>

    <section class="drivers-stats" aria-label="Resumen de solicitudes">
        <article class="drivers-stat">
            <div class="drivers-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
            <div><strong>{{ $total }}</strong><span>Total de solicitudes</span></div>
        </article>
        <article class="drivers-stat pending">
            <div class="drivers-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
            <div><strong>{{ $totalPendientes }}</strong><span>Pendientes de habilitación</span></div>
        </article>
        <article class="drivers-stat approved">
            <div class="drivers-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg></div>
            <div><strong>{{ $totalAprobados }}</strong><span>Conductores habilitados</span></div>
        </article>
        <article class="drivers-stat rejected">
            <div class="drivers-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg></div>
            <div><strong>{{ $totalRechazados }}</strong><span>Solicitudes rechazadas</span></div>
        </article>
    </section>

    <section class="drivers-table-card">
        <div class="drivers-toolbar">
            <div class="drivers-toolbar-title">
                <h2>Directorio de conductores</h2>
                <p>Consulta el avance de documentos y el estado de cada registro.</p>
            </div>
            <div class="drivers-tools">
                <label class="drivers-search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" id="driversSearch" placeholder="Buscar conductor, ciudad o ID..." autocomplete="off" aria-label="Buscar conductores">
                </label>
                <div class="drivers-filters" id="driversFilters" aria-label="Filtrar solicitudes">
                    <button type="button" class="drivers-filter active" data-filter="all">Todos</button>
                    <button type="button" class="drivers-filter" data-filter="pending">Pendientes</button>
                    <button type="button" class="drivers-filter" data-filter="approved">Habilitados</button>
                    <button type="button" class="drivers-filter" data-filter="rejected">Rechazados</button>
                </div>
            </div>
        </div>

        <div class="drivers-table-wrap">
            <table class="drivers-table">
                <thead>
                    <tr>
                        <th>Conductor</th>
                        <th>Ciudad de servicio</th>
                        <th>Documentación</th>
                        <th>Estado de habilitación</th>
                        <th style="text-align:right">Acciones</th>
                    </tr>
                </thead>
                <tbody id="driversTableBody">
                @forelse($solicitudes as $solicitud)
                    @php
                        $usuario = $solicitud->usuario;
                        $nombre = trim(($usuario->nombres ?? '') . ' ' . ($usuario->apellidos ?? ''));
                        $nombre = $nombre !== '' ? $nombre : 'Sin nombre registrado';
                        $iniciales = mb_strtoupper(mb_substr($usuario->nombres ?? '', 0, 1) . mb_substr($usuario->apellidos ?? '', 0, 1));
                        $iniciales = $iniciales !== '' ? $iniciales : '?';

                        $documentos = $usuario?->documentosConductor ?? collect();
                        $docsTotal = $documentos->count();
                        $docsAprobados = $documentos->filter(fn($d) => $normalizarEstado($d->estado_verificacion) === 'aprobado')->count();
                        $docsRechazados = $documentos->filter(fn($d) => in_array($normalizarEstado($d->estado_verificacion), ['rechazado', 'rechazada']))->count();
                        $porcentajeDocs = $docsTotal > 0 ? (int) round(($docsAprobados / $docsTotal) * 100) : 0;
                        $todosDocsAprobados = $docsTotal > 0 && $docsAprobados === $docsTotal;

                        $estadoPerfil = $normalizarEstado($solicitud->estado_verificacion);
                        $perfilRechazado = in_array($estadoPerfil, ['rechazado', 'rechazada']);
                        $perfilAprobado = in_array($estadoPerfil, ['aprobado', 'aprobada', 'verificado']);

                        $vehiculos = ($vehiculosPorUsuario ?? collect())->get($solicitud->usuario_id, collect());
                        $tieneVehiculos = $vehiculos->isNotEmpty();
                        $vehiculosVerificados = $tieneVehiculos && $vehiculos->every(fn($v) => (int) ($v->verificado ?? 0) === 1);
                        $habilitado = $perfilAprobado && $vehiculosVerificados;

                        if ($perfilRechazado) {
                            $filtroEstado = 'rejected';
                            $estadoTexto = 'Rechazado';
                            $estadoClase = 'bad';
                        } elseif ($habilitado) {
                            $filtroEstado = 'approved';
                            $estadoTexto = 'Habilitado';
                            $estadoClase = 'ok';
                        } elseif (!$tieneVehiculos && $perfilAprobado) {
                            $filtroEstado = 'pending';
                            $estadoTexto = 'Sin vehículo';
                            $estadoClase = 'missing';
                        } elseif ($perfilAprobado && !$vehiculosVerificados) {
                            $filtroEstado = 'pending';
                            $estadoTexto = 'Vehículos pendientes';
                            $estadoClase = 'review';
                        } elseif ($docsRechazados > 0) {
                            $filtroEstado = 'pending';
                            $estadoTexto = 'Documentos rechazados';
                            $estadoClase = 'bad';
                        } elseif ($todosDocsAprobados) {
                            $filtroEstado = 'pending';
                            $estadoTexto = 'Listo para aprobar';
                            $estadoClase = 'wait';
                        } else {
                            $filtroEstado = 'pending';
                            $estadoTexto = 'En revisión';
                            $estadoClase = 'wait';
                        }

                        $textoBuscar = mb_strtolower($nombre . ' ' . ($solicitud->ciudad_servicio ?? '') . ' ' . $solicitud->usuario_id);
                    @endphp

                    <tr data-status="{{ $filtroEstado }}" data-search="{{ $textoBuscar }}">
                        <td>
                            <div class="driver-person">
                                <span class="driver-avatar">{{ $iniciales }}</span>
                                <div>
                                    <div class="driver-name">{{ $nombre }}</div>
                                    <div class="driver-id">Código #{{ $solicitud->usuario_id }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="driver-city">{{ $solicitud->ciudad_servicio ?: 'No especificada' }}</span></td>
                        <td>
                            <div class="driver-docs">
                                <div class="driver-docs-line">
                                    <span>{{ $docsTotal }} {{ $docsTotal === 1 ? 'documento' : 'documentos' }}</span>
                                    <strong>{{ $docsAprobados }}/{{ $docsTotal }} aprobados</strong>
                                </div>
                                <div class="driver-progress {{ $todosDocsAprobados ? '' : 'incomplete' }}">
                                    <span style="width:{{ $porcentajeDocs }}%"></span>
                                </div>
                            </div>
                        </td>
                        <td><span class="driver-status {{ $estadoClase }}">{{ $estadoTexto }}</span></td>
                        <td>
                            <div class="driver-actions">
                                <a class="driver-btn review-btn" href="{{ route('admin.conductores.show', $solicitud->id) }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    Revisar
                                </a>

                                @if(!$perfilRechazado && !$habilitado && $todosDocsAprobados)
                                    <form method="POST" action="{{ route('admin.conductores.aprobar', $solicitud->usuario_id) }}" onsubmit="return confirm('¿Aprobar y habilitar a {{ addslashes($nombre) }}?');">
                                        @csrf
                                        <button type="submit" class="driver-btn approve-btn">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4 10-10"/></svg>
                                            Aprobar
                                        </button>
                                    </form>
                                @elseif($habilitado)
                                    <span class="driver-enabled">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4 10-10"/></svg>
                                        Activo
                                    </span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="drivers-empty">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                                <strong>Aún no hay conductores registrados</strong>
                                <span>Las nuevas solicitudes aparecerán aquí.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="drivers-empty" id="driversNoResults" hidden>
            <strong>No encontramos coincidencias</strong>
            <span>Prueba con otro nombre, ciudad o número de identificación.</span>
        </div>

        <footer class="drivers-footer">
            <span>Mostrando <strong id="driversVisible">{{ $total }}</strong> de {{ $total }} conductores</span>
            <span>Los estados se calculan con la información registrada en el sistema.</span>
        </footer>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const search = document.getElementById('driversSearch');
    const body = document.getElementById('driversTableBody');
    const rows = body ? Array.from(body.querySelectorAll('tr[data-status]')) : [];
    const filters = Array.from(document.querySelectorAll('#driversFilters [data-filter]'));
    const noResults = document.getElementById('driversNoResults');
    const visibleCount = document.getElementById('driversVisible');
    let activeFilter = 'all';

    function updateRows() {
        const query = (search?.value || '').trim().toLocaleLowerCase();
        let visible = 0;

        rows.forEach(row => {
            const matchesText = (row.dataset.search || '').includes(query);
            const matchesFilter = activeFilter === 'all' || row.dataset.status === activeFilter;
            const show = matchesText && matchesFilter;
            row.hidden = !show;
            if (show) visible++;
        });

        if (noResults) noResults.hidden = rows.length === 0 || visible > 0;
        if (visibleCount) visibleCount.textContent = visible;
    }

    search?.addEventListener('input', updateRows);

    filters.forEach(button => {
        button.addEventListener('click', () => {
            activeFilter = button.dataset.filter;
            filters.forEach(item => {
                const selected = item === button;
                item.classList.toggle('active', selected);
                item.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });
            updateRows();
        });
    });

    filters.forEach(button => button.setAttribute('aria-pressed', button.classList.contains('active') ? 'true' : 'false'));
    updateRows();
})();
</script>
@endpush
