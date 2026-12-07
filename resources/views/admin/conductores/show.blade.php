@extends('admin.layout')

@section('title', 'Revisión del conductor')

@push('styles')
<style>
    .review-page { max-width: 1440px; margin: 0 auto; color: #17233f; }
    .page-head {
        display:flex; align-items:center; justify-content:space-between;
        flex-wrap:wrap; gap:16px; margin:0 0 24px;
    }
    .page-head h1 { margin:0; font-size:clamp(25px,3vw,34px); font-weight:800; letter-spacing:-.8px; color:#14264b; }
    .page-head p { margin:7px 0 0; color:#64718a; font-size:14px; }
    .page-head .btn { border-radius:10px; font-weight:700; }
    .stack { display:grid; gap:20px; }
    .panel {
        background:#fff; border:1px solid #e5eaf2; border-radius:18px;
        padding:clamp(17px,2.5vw,26px); box-shadow:0 5px 20px rgba(20,38,75,.045);
    }
    .profile-top { display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
    .avatar-xl {
        width:64px; height:64px; flex:0 0 64px; border-radius:16px;
        display:grid; place-items:center; color:#fff; font-size:22px; font-weight:800;
        background:linear-gradient(135deg,#2457d6,#173b9b);
    }
    .profile-name { flex:1; min-width:180px; }
    .profile-name h2 { margin:0; color:#172b55; font-size:22px; font-weight:800; }
    .profile-name p { margin:5px 0 0; color:#6b7890; font-size:13px; }
    .badge {
        display:inline-flex; align-items:center; gap:6px; padding:6px 10px;
        border-radius:99px; font-size:11px; line-height:1.2; font-weight:800;
        white-space:nowrap; background:#fff4d6; color:#805900;
    }
    .badge::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; }
    .badge.wait { background:#fff4d6; color:#805900; }
    .badge.ok { background:#e7f7ed; color:#167344; }
    .badge.bad { background:#ffebeb; color:#b4232d; }
    .groups { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:13px; margin-top:22px; }
    .group { min-width:0; padding:17px; border:1px solid #e8edf5; border-radius:13px; background:#f8faff; }
    .group h3 { margin:0 0 14px; color:#2851b5; font-size:13px; font-weight:800; }
    .group dl { display:grid; gap:12px; margin:0; }
    .group dt { color:#77839a; font-size:11px; }
    .group dd { margin:3px 0 0; color:#1c2c4d; font-size:13px; font-weight:700; overflow-wrap:anywhere; }
    .docs-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
    .docs-head h2 { margin:0; color:#172b55; font-size:20px; font-weight:800; }
    .progress-label { padding:7px 11px; border-radius:9px; background:#eef3ff; color:#2851b5; font-size:12px; font-weight:800; }
    .progress-label span { color:#71809b; font-weight:500; }
    .track { height:8px; margin:15px 0 18px; overflow:hidden; border-radius:99px; background:#e9edf5; }
    .track span { display:block; height:100%; width:var(--w); border-radius:inherit; background:linear-gradient(90deg,#2855d9,#16a779); }
    .missing { display:flex; flex-wrap:wrap; align-items:center; gap:7px; margin:0 0 18px; }
    .missing small { color:#69768d; font-weight:700; }
    .chip { padding:5px 9px; border:1px solid #f0dfa8; border-radius:7px; background:#fff8e5; color:#795900; font-size:11px; font-weight:700; }
    .doc-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%,270px),1fr)); gap:14px; margin-top:16px; }
    .doc {
        display:flex; min-width:0; flex-direction:column; gap:11px; padding:14px;
        border:1px solid #e5eaf2; border-radius:14px; background:#fff;
        transition:border-color .18s,box-shadow .18s,transform .18s;
    }
    .doc:hover { transform:translateY(-2px); border-color:#cbd7f5; box-shadow:0 9px 22px rgba(28,55,110,.07); }
    .doc-top { display:flex; align-items:flex-start; justify-content:space-between; gap:9px; min-height:30px; }
    .doc-title { color:#20345e; font-size:13px; line-height:1.35; font-weight:800; }
    .thumb {
        position:relative; display:grid; width:100%; aspect-ratio:16/10; place-items:center;
        overflow:hidden; padding:0; border:1px solid #edf0f6; border-radius:10px;
        background:#f4f6fb; color:#52627e; cursor:zoom-in; font:inherit;
    }
    .thumb img { display:block; width:100%; height:100%; object-fit:contain; transition:transform .2s; }
    .thumb:hover img { transform:scale(1.025); }
    .thumb .zoom { position:absolute; right:9px; bottom:9px; padding:5px 9px; border-radius:7px; background:rgba(20,38,75,.88); color:white; font-size:11px; font-weight:700; }
    .thumb.pdf { align-content:center; gap:6px; background:#fff3f3; color:#b4232d; }
    .thumb.other { align-content:center; gap:6px; background:#f2f4f8; color:#69768d; cursor:default; }
    .thumb svg,.empty svg { width:38px; height:38px; }
    .doc-file { overflow:hidden; padding:7px 9px; border-radius:7px; background:#f6f8fb; color:#77839a; font-size:11px; text-overflow:ellipsis; white-space:nowrap; }
    .doc-actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:auto; }
    .doc-actions form { flex:1 1 100%; min-width:0; }
    .doc-actions .btn { width:100%; border-radius:8px; font-size:12px; font-weight:700; }
    .doc-actions textarea,.bulk-card textarea {
        width:100%; padding:9px 10px; border:1px solid #dce3ef; border-radius:8px;
        background:#fbfcfe; font:inherit; font-size:12px; resize:vertical;
    }
    .doc-actions textarea:focus,.bulk-card textarea:focus { outline:none; border-color:#829be8; box-shadow:0 0 0 3px rgba(45,87,220,.1); }
    .bulk-actions { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:13px; margin:18px 0 20px; }
    .bulk-card { display:flex; flex-direction:column; gap:9px; padding:16px; border:1px solid #e4eaf2; border-radius:13px; background:#fff; }
    .bulk-card h3 { margin:0; color:#20345e; font-size:14px; font-weight:800; }
    .bulk-card p { margin:0; color:#71809b; font-size:12px; line-height:1.5; }
    .bulk-card.approve { border-color:#cfe9d9; background:#f4fbf6; }
    .bulk-card.reject { border-color:#f0d5d5; background:#fff7f7; }
    .bulk-card .btn { width:100%; border-radius:8px; font-weight:700; }
    .aviso { margin:14px 0; padding:12px 14px; border:1px solid #f0dfa8; border-radius:10px; background:#fff8e5; color:#795900; font-size:12px; line-height:1.5; }
    .aviso code { padding:1px 4px; border-radius:4px; background:rgba(0,0,0,.06); }
    .empty { padding:38px 18px; border:1px dashed #d5deed; border-radius:13px; background:#f8faff; color:#71809b; text-align:center; }
    .empty svg { margin-bottom:9px; color:#9aa9c4; }
    .empty strong { display:block; margin-bottom:5px; color:#20345e; font-size:15px; }
    .visor { width:min(1000px,94vw); height:min(86vh,900px); padding:0; overflow:hidden; border:0; border-radius:16px; background:#fff; box-shadow:0 25px 70px rgba(0,0,0,.3); }
    .visor[open] { display:flex; flex-direction:column; }
    .visor::backdrop { background:rgba(12,25,55,.76); backdrop-filter:blur(3px); }
    .visor-bar { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding:12px 15px; border-bottom:1px solid #e5eaf2; }
    .visor-bar strong { color:#20345e; font-size:14px; }
    .visor-bar div { display:flex; gap:8px; }
    .visor-body { display:grid; flex:1; min-height:0; place-items:center; background:#101a32; }
    .visor-body img { max-width:100%; max-height:100%; object-fit:contain; }
    .visor-body iframe { width:100%; height:100%; border:0; background:white; }
    .visor-nota { max-width:560px; padding:24px; color:#fff; text-align:center; }
    .thumb.cargando { background:linear-gradient(100deg,#eef2f8 30%,#fafbfe 50%,#eef2f8 70%); background-size:200% 100%; animation:shimmer 1.2s linear infinite; }
    .thumb.fallo { cursor:default; background:#fff4f4; }
    .img-error { display:grid; gap:6px; padding:14px; color:#b4232d; text-align:center; font-size:12px; }
    .img-error small { color:#69768d; overflow-wrap:anywhere; }
    @keyframes shimmer { to { background-position:-200% 0; } }
    @media(max-width:850px) { .groups { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media(max-width:600px) {
        .page-head { align-items:flex-start; }
        .page-head .btn { width:100%; text-align:center; }
        .profile-top { gap:12px; }
        .avatar-xl { width:54px; height:54px; flex-basis:54px; border-radius:13px; font-size:19px; }
        .profile-name h2 { font-size:19px; }
        .groups,.bulk-actions { grid-template-columns:1fr; }
        .doc-grid { grid-template-columns:1fr; }
        .visor { width:96vw; height:88vh; }
        .visor-bar { align-items:flex-start; }
    }
</style>
@endpush

@section('content')
<div class="review-page">
@php
    $u = $solicitud->usuario;
    $docs = $u?->documentosConductor ?? collect();
    $bloqueoDocumentos = (bool) ($solicitud->documentos_aprobados_masivamente ?? false);

    $nombre = trim(($u->nombres ?? '') . ' ' . ($u->apellidos ?? ''));
    $iniciales = mb_strtoupper(mb_substr($u->nombres ?? '', 0, 1) . mb_substr($u->apellidos ?? '', 0, 1)) ?: '?';

    $claseEstado = function ($valor) {
        $valor = mb_strtolower((string) $valor);
        if (in_array($valor, ['aprobado', 'aprobada', 'verificado'])) return 'ok';
        if (in_array($valor, ['rechazado', 'rechazada'])) return 'bad';
        return 'wait';
    };

    $nombresDocumentos = [
        'identity_front' => 'Documento de identidad - Frontal',
        'identity_back' => 'Documento de identidad - Trasero',
        'license' => 'Licencia de conducción',
        'police' => 'Antecedentes policiales',
        'property' => 'Tarjeta de propiedad',
        'soat' => 'SOAT',
        'technical' => 'Revisión técnico-mecánica',
        'rental' => 'Contrato de alquiler',
        'selfie' => 'Selfie del conductor',
        'vehicle_photo' => 'Fotografía del vehículo',
    ];

    $tiposRecibidos = $docs->pluck('tipo_documento')->unique()->all();$todosAprobados = $docs->isNotEmpty() &&
    $docs->every(function ($documento) {
        return $documento->estado_verificacion === 'aprobado';
    });

    $sinEnviar = array_diff_key($nombresDocumentos, array_flip($tiposRecibidos));
    $totalTipos = count($nombresDocumentos);
    $recibidos = $totalTipos - count($sinEnviar);
    $pct = $totalTipos > 0 ? round($recibidos * 100 / $totalTipos) : 0;
@endphp

<div class="page-head">
    <div>
        <h1>Revisión del conductor</h1>
        <p>Verifica la información y los documentos antes de tomar una decisión.</p>
    </div>
    <a href="{{ route('admin.conductores.index') }}" class="btn btn-ghost">Volver a solicitudes</a>
</div>

<div class="stack">

    {{-- INFORMACIÓN DEL CONDUCTOR --}}
    <section class="panel">
        <div class="profile-top">
            <span class="avatar-xl">{{ $iniciales }}</span>
            <div class="profile-name">
                <h2>{{ $nombre !== '' ? $nombre : 'Sin nombre' }}</h2>
                <p>Solicita conducir en {{ $solicitud->ciudad_servicio }}</p>
            </div>
            <span class="badge {{ $claseEstado($solicitud->estado_verificacion) }}">
                {{ ucfirst($solicitud->estado_verificacion) }}
            </span>
        </div>

        <div class="groups">
            <div class="group">
                <h3>Cuenta</h3>
                <dl>
                    <div><dt>ID de usuario</dt><dd>{{ $solicitud->usuario_id }}</dd></div>
                    <div><dt>Correo electrónico</dt><dd>{{ $u->correo ?? 'No registrado' }}</dd></div>
                </dl>
            </div>

            <div class="group">
                <h3>Servicio y licencia</h3>
                <dl>
                    <div><dt>Ciudad de servicio</dt><dd>{{ $solicitud->ciudad_servicio }}</dd></div>
                    <div><dt>Categoría de licencia</dt><dd>{{ $solicitud->categoria_licencia }}</dd></div>
                    <div><dt>Número de licencia</dt><dd>{{ $solicitud->numero_licencia }}</dd></div>
                </dl>
            </div>

            <div class="group">
                <h3>Contacto de emergencia</h3>
                <dl>
                    <div><dt>Nombre</dt><dd>{{ $solicitud->contacto_emergencia }}</dd></div>
                    <div><dt>Celular</dt><dd>{{ $solicitud->celular_emergencia }}</dd></div>
                </dl>
            </div>
        </div>
    </section>

    {{-- DOCUMENTOS --}}
    <section class="panel">

        @if(session('success'))
            <div class="panel" style="background:#e8f7ed;color:#176b3a;margin-bottom:18px;">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="panel" style="background:#fdeaea;color:#a52222;margin-bottom:18px;">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="panel" style="background:#fdeaea;color:#a52222;margin-bottom:18px;">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="docs-head">
            <h2>Documentos enviados</h2>
            <div class="progress-label">{{ $docs->count() }} <span>{{ $docs->count() == 1 ? 'archivo recibido' : 'archivos recibidos' }}</span></div>
        </div>

        <div class="track" role="img" aria-label="{{ $recibidos }} de {{ $totalTipos }} tipos de documento recibidos">
            <span style="--w: {{ $pct }}%"></span>
        </div>

        @if($docs->isNotEmpty() && count($sinEnviar) > 0)
            <div class="missing">
                <small>Sin enviar:</small>
                @foreach($sinEnviar as $faltante)
                    <span class="chip">{{ $nombresDocumentos[$faltante] ?? $faltante }}</span>
                @endforeach
            </div>
        @endif

        @if($docs->isNotEmpty())
            @if($bloqueoDocumentos)
                <div class="panel" style="background:#e8f7ed;color:#176b3a;margin:18px 0;">
                    <strong>¡Todos los documentos han sido aprobados!</strong>
                    El bloqueo está activo. Ya no se pueden rechazar ni modificar los documentos.
                </div>
            @else
                {{-- ACCIONES MASIVAS: se aplican a todos los documentos enviados por este conductor --}}
                <div class="bulk-actions">
                <div class="bulk-card approve">
                    <h3>Aprobar todos los documentos</h3>
                    <p>Aprueba de una sola vez todos los documentos enviados por este conductor.</p>
                    <form
                        action="{{ route('admin.documentos.aprobarTodos', ['usuarioId' => $solicitud->usuario_id]) }}"
                        method="POST"
                        onsubmit="return confirm('¿Confirmas que deseas aprobar TODOS los documentos enviados por este conductor?');"
                    >
                        @csrf
                        <button type="submit" class="btn btn-sm"
                                style="background:#16834b;color:white;">
                            Aprobar todos
                        </button>
                    </form>
                </div>

                <div class="bulk-card reject">
                    <h3>Rechazar todos los documentos</h3>
                    <p>Rechaza de una sola vez todos los documentos enviados. Debes indicar el motivo.</p>
                    <form
                        action="{{ route('admin.documentos.denegarTodos', ['usuarioId' => $solicitud->usuario_id]) }}"
                        method="POST"
                        onsubmit="return confirm('¿Confirmas que deseas RECHAZAR TODOS los documentos enviados por este conductor?');"
                    >
                        @csrf
                        <textarea
                            name="observaciones"
                            rows="2"
                            maxlength="500"
                            required
                            placeholder="Motivo del rechazo general..."
                        ></textarea>
                        <button type="submit" class="btn btn-sm"
                                style="background:#c62828;color:white;">
                            Rechazar todos
                        </button>
                    </form>
                </div>
                </div>
            @endif
        @endif

        @if($docs->isEmpty())

            <div class="empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 14h6M9 17h4"/></svg>
                <strong>Este conductor todavía no ha enviado documentos</strong>
                Cuando los suba desde la app, aparecerán aquí para tu revisión.
            </div>

        @else

            <div class="doc-grid">
                @foreach($docs as $documento)
                    @php
                        // Los archivos se sirven desde una ruta protegida del panel (solo administradores),
                        // sin depender del enlace público /storage ni del disco donde se guardaron.
                        $urlArchivo = route('admin.documentos.ver', ['id' => $documento->id]);
                        $mime = $documento->tipo_mime ?? '';
                        $esImagen = str_starts_with($mime, 'image/');
                        $esPdf = $mime === 'application/pdf';
                        $titulo = $nombresDocumentos[$documento->tipo_documento] ?? $documento->tipo_documento;
                    @endphp

                    <article class="doc" style="--i: {{ $loop->index }}"@if($esImagen) data-imagen="{{ $urlArchivo }}" data-titulo="{{ $titulo }}"@endif>
                        <div class="doc-top">
                            <div class="doc-title">{{ $titulo }}</div>
                            <span class="badge {{ $claseEstado($documento->estado_verificacion) }}">
                                {{ ucfirst($documento->estado_verificacion) }}
                            </span>
                        </div>

                        @if($esImagen)
                            <button type="button" class="thumb cargando" data-visor
                                    data-src="{{ $urlArchivo }}" data-tipo="imagen" data-titulo="{{ $titulo }}">
                                <img alt="">
                                <span class="zoom">Ampliar</span>
                            </button>
                        @elseif($esPdf)
                            <button type="button" class="thumb pdf" data-visor
                                    data-src="{{ $urlArchivo }}" data-tipo="pdf" data-titulo="{{ $titulo }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M8.5 15.5h1.2a1.2 1.2 0 0 0 0-2.4H8.5v4M13 17.1v-4h1a2 2 0 0 1 0 4h-1Z"/></svg>
                                <strong>Documento PDF</strong>
                                <span>Toca para ver el contenido</span>
                            </button>
                        @else
                            <div class="thumb other">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5"/></svg>
                                <span>Tipo de archivo no reconocido</span>
                            </div>
                        @endif

                        <div class="doc-file" title="{{ $documento->nombre_archivo }}">{{ $documento->nombre_archivo }}</div>

                        <div class="doc-actions">

                            @if(!$bloqueoDocumentos && $documento->estado_verificacion === 'pendiente')

                                {{-- APROBAR DOCUMENTO --}}
                                <form
                                    action="{{ route('admin.documentos.aprobar', ['id' => $documento->id]) }}"
                                    method="POST"
                                    onsubmit="return confirm('¿Deseas aprobar este documento?');"
                                >
                                    @csrf
                                    <button type="submit" class="btn btn-sm"
                                            style="background:#16834b;color:white;width:100%;">
                                        Aprobar
                                    </button>
                                </form>

                                {{-- DENEGAR DOCUMENTO --}}
                                <form
                                    action="{{ route('admin.documentos.denegar', ['id' => $documento->id]) }}"
                                    method="POST"
                                    style="width:100%;"
                                >
                                    @csrf
                                    <textarea
                                        name="observaciones"
                                        rows="2"
                                        maxlength="500"
                                        required
                                        placeholder="Escribe el motivo de la denegación..."
                                        style="width:100%;padding:10px;border:1px solid var(--line);border-radius:10px;resize:vertical;font:inherit;font-size:13px;"
                                    ></textarea>
                                    <button type="submit" class="btn btn-sm"
                                            style="background:#c62828;color:white;width:100%;margin-top:8px;"
                                            onclick="return confirm('¿Confirmas que deseas denegar este documento?');">
                                        Denegar documento
                                    </button>
                                </form>

                            @elseif($documento->estado_verificacion === 'aprobado')
                                <span class="badge ok">Documento aprobado</span>

                            @elseif($documento->estado_verificacion === 'rechazado')
                                <span class="badge bad">Documento denegado</span>
                                @if($documento->observaciones)
                                    <div style="width:100%;background:#fff1f1;color:#a52222;padding:10px;border-radius:10px;font-size:13px;">
                                        <strong>Motivo:</strong>
                                        {{ $documento->observaciones }}
                                    </div>
                                @endif
                            @endif

                            @if($esImagen || $esPdf)
                                <button type="button" class="btn btn-dark btn-sm" data-visor
                                        data-src="{{ $urlArchivo }}" data-tipo="{{ $esPdf ? 'pdf' : 'imagen' }}" data-titulo="{{ $titulo }}">
                                    Ampliar
                                </button>
                            @endif
                            <a href="{{ $urlArchivo }}" data-abrir target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm">
                                Abrir en otra pestaña
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

        @endif
    </section>
</div>

{{-- VISOR A PANTALLA COMPLETA --}}
<dialog id="visor" class="visor" aria-label="Visor de documento">
    <div class="visor-bar">
        <strong id="visorTitulo"></strong>
        <div>
            <a id="visorAbrir" data-abrir class="btn btn-ghost btn-sm" href="#" target="_blank" rel="noopener noreferrer">Abrir en otra pestaña</a>
            <button type="button" class="btn btn-sm" id="visorCerrar">Cerrar</button>
        </div>
    </div>
    <div class="visor-body" id="visorCuerpo"></div>
</dialog>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var visor = document.getElementById('visor');
        if (!visor) return;
        var cuerpo = document.getElementById('visorCuerpo');
        var titulo = document.getElementById('visorTitulo');
        var abrir = document.getElementById('visorAbrir');

        function hex(bytes) {
            return Array.prototype.slice.call(bytes.subarray(0, 8)).map(function (b) {
                return ('0' + b.toString(16)).slice(-2);
            }).join(' ');
        }

        // Busca el inicio real de la imagen (JPG, PNG, GIF o WebP) en los primeros bytes
        function detectar(b) {
            var limite = Math.min(b.length - 12, 512);
            for (var i = 0; i <= limite; i++) {
                if (b[i] === 0xFF && b[i+1] === 0xD8 && b[i+2] === 0xFF) return { tipo: 'image/jpeg', desde: i };
                if (b[i] === 0x89 && b[i+1] === 0x50 && b[i+2] === 0x4E && b[i+3] === 0x47) return { tipo: 'image/png', desde: i };
                if (b[i] === 0x47 && b[i+1] === 0x49 && b[i+2] === 0x46) return { tipo: 'image/gif', desde: i };
                if (b[i] === 0x52 && b[i+1] === 0x49 && b[i+2] === 0x46 && b[i+3] === 0x46 &&
                    b[i+8] === 0x57 && b[i+9] === 0x45 && b[i+10] === 0x42 && b[i+11] === 0x50) return { tipo: 'image/webp', desde: i };
            }
            return null;
        }

        // Pide la imagen con la sesión actual, valida lo recibido y devuelve una URL local para mostrarla
        function cargar(url) {
            return fetch(url, { credentials: 'same-origin' }).then(function (r) {
                var tipo = r.headers.get('Content-Type') || '';
                if (!r.ok || tipo.indexOf('text/html') !== -1) {
                    return r.text().then(function (t) {
                        var resumen = t.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 140);
                        throw new Error('El servidor respondió HTTP ' + r.status + (resumen ? ': ' + resumen : ''));
                    });
                }
                return r.arrayBuffer();
            }).then(function (buf) {
                var bytes = new Uint8Array(buf);
                var f = detectar(bytes);
                if (!f) throw new Error('El archivo recibido no es una imagen válida (primeros bytes: ' + hex(bytes) + ')');
                return URL.createObjectURL(new Blob([bytes.subarray(f.desde)], { type: f.tipo }));
            });
        }

        // Miniaturas
        document.querySelectorAll('.doc[data-imagen]').forEach(function (doc) {
            var thumb = doc.querySelector('.thumb');
            var img = thumb.querySelector('img');
            cargar(doc.dataset.imagen).then(function (blobUrl) {
                doc.dataset.blob = blobUrl;
                img.src = blobUrl;
                img.alt = doc.dataset.titulo;
                thumb.classList.remove('cargando');
            }).catch(function (e) {
                thumb.classList.remove('cargando');
                thumb.classList.add('fallo');
                img.remove();
                var caja = document.createElement('span');
                caja.className = 'img-error';
                var t = document.createElement('strong');
                t.textContent = 'No se pudo cargar la imagen';
                var d = document.createElement('small');
                d.textContent = e.message;
                caja.appendChild(t);
                caja.appendChild(d);
                thumb.appendChild(caja);
            });
        });

        // Visor
        document.querySelectorAll('[data-visor]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var doc = btn.closest('.doc');
                titulo.textContent = btn.dataset.titulo;
                abrir.href = btn.dataset.src;
                abrir.dataset.blob = '';
                cuerpo.innerHTML = '';

                if (btn.dataset.tipo === 'pdf') {
                    var frame = document.createElement('iframe');
                    frame.src = btn.dataset.src;
                    frame.title = btn.dataset.titulo;
                    cuerpo.appendChild(frame);
                } else {
                    var nota = document.createElement('p');
                    nota.className = 'visor-nota';
                    nota.textContent = 'Cargando imagen…';
                    cuerpo.appendChild(nota);

                    var listo = (doc && doc.dataset.blob) ? Promise.resolve(doc.dataset.blob) : cargar(btn.dataset.src);
                    listo.then(function (u) {
                        abrir.dataset.blob = u;
                        var img = document.createElement('img');
                        img.src = u;
                        img.alt = btn.dataset.titulo;
                        cuerpo.innerHTML = '';
                        cuerpo.appendChild(img);
                    }).catch(function (e) {
                        nota.textContent = 'No se pudo cargar la imagen. ' + e.message;
                    });
                }
                visor.showModal();
            });
        });

        // "Abrir en otra pestaña" usa la imagen ya validada cuando existe
        document.addEventListener('click', function (e) {
            var a = e.target.closest ? e.target.closest('a[data-abrir]') : null;
            if (!a) return;
            var doc = a.closest('.doc');
            var blob = a.dataset.blob || (doc && doc.dataset.blob);
            if (blob) { e.preventDefault(); window.open(blob, '_blank'); }
        });

        document.getElementById('visorCerrar').addEventListener('click', function () { visor.close(); });
        visor.addEventListener('click', function (e) { if (e.target === visor) visor.close(); });
        visor.addEventListener('close', function () { cuerpo.innerHTML = ''; });
    })();
</script>
@endpush