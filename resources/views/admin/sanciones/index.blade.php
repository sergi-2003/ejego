
@extends('admin.layout')

@section('title', 'Sanciones de conductores')

@section('content')
<style>
    .san-page { max-width: 1200px; margin: auto; }
    .san-header {
        display:flex; justify-content:space-between; align-items:center;
        flex-wrap:wrap; gap:15px; margin-bottom:24px;
    }
    .san-header h1 { font-size:30px; font-weight:800; color:#142451; }
    .san-header p { color:#71809e; margin-top:5px; }
    .san-panel {
        background:#fff; border:1px solid #e5eaf3; border-radius:16px;
        padding:22px; margin-bottom:22px;
        box-shadow:0 5px 18px rgba(20,36,81,.04);
    }
    .san-panel h2 { font-size:19px; font-weight:800; color:#182957; margin-bottom:18px; }
    .san-form-grid {
        display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:15px;
    }
    .san-field { display:flex; flex-direction:column; gap:7px; }
    .san-field.full { grid-column:1/-1; }
    .san-field label { font-size:13px; font-weight:700; color:#405174; }
    .san-field input,.san-field select,.san-field textarea {
        width:100%; padding:11px 12px; border:1px solid #dce3ef;
        border-radius:10px; background:#fbfcff; font:inherit; color:#182957;
    }
    .san-field textarea { min-height:85px; resize:vertical; }
    .san-btn {
        border:0; border-radius:10px; padding:11px 17px;
        background:#2452d6; color:white; font-weight:700; cursor:pointer;
    }
    .san-btn:hover { filter:brightness(.94); }
    .san-btn-danger { background:#c62828; padding:8px 12px; }
    .san-table-wrap { overflow-x:auto; }
    .san-table { width:100%; border-collapse:collapse; min-width:780px; }
    .san-table th {
        background:#f5f7fc; color:#61708f; text-align:left;
        padding:12px; font-size:12px; text-transform:uppercase;
    }
    .san-table td {
        padding:13px 12px; border-bottom:1px solid #edf0f6;
        color:#29395e; font-size:13px; vertical-align:middle;
    }
    .san-table tr:last-child td { border-bottom:0; }
    .san-pill {
        display:inline-block; padding:5px 10px; border-radius:30px;
        font-size:11px; font-weight:800; white-space:nowrap;
    }
    .pill-warning { background:#fff4d6; color:#876000; }
    .pill-danger { background:#fde8e8; color:#a51f1f; }
    .pill-dark { background:#e9edfa; color:#34446e; }
    .pill-success { background:#e4f6eb; color:#187343; }
    .pill-muted { background:#edf0f5; color:#59677f; }
    .san-alert { padding:12px 15px; border-radius:10px; margin-bottom:16px; }
    .san-success { background:#e8f7ed; color:#176b3a; }
    .san-error { background:#fdeaea; color:#a52222; }
    .san-muted { color:#7a879e; }
    .san-actions form { display:inline; }
    .san-help { font-size:12px; color:#77849c; margin-top:3px; }
    @media(max-width:650px) {
        .san-form-grid { grid-template-columns:1fr; }
        .san-field.full { grid-column:auto; }
        .san-panel { padding:16px; }
        .san-header h1 { font-size:25px; }
    }
</style>

<div class="san-page">

    <div class="san-header">
        <div>
            <h1>Sanciones de conductores</h1>
            <p>Administra advertencias, suspensiones e inactivaciones.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="san-alert san-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="san-alert san-error">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- REGISTRAR SANCION --}}
    <section class="san-panel">
        <h2>Registrar una sanción</h2>

        <form method="POST" action="{{ route('admin.sanciones.store') }}">
            @csrf

            <div class="san-form-grid">

                <div class="san-field">
                    <label for="usuario_id">Conductor</label>
                    <select name="usuario_id" id="usuario_id" required>
                        <option value="">Seleccionar conductor</option>
                        @foreach($conductores as $perfil)
                            @if($perfil->usuario)
                                <option value="{{ $perfil->usuario_id }}"
                                    @selected(old('usuario_id') == $perfil->usuario_id)>
                                    {{ $perfil->usuario->nombres }}
                                    {{ $perfil->usuario->apellidos }}
                                    — ID {{ $perfil->usuario_id }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="san-field">
                    <label for="tipo">Tipo de sanción</label>
                    <select name="tipo" id="tipo" required>
                        <option value="">Seleccionar tipo</option>
                        <option value="advertencia" @selected(old('tipo') === 'advertencia')>
                            Advertencia
                        </option>
                        <option value="suspension" @selected(old('tipo') === 'suspension')>
                            Suspensión temporal
                        </option>
                        <option value="inactivacion" @selected(old('tipo') === 'inactivacion')>
                            Inactivación
                        </option>
                    </select>
                </div>

                <div class="san-field" id="campoFechaFin" style="display:none;">
                    <label for="fecha_fin">Fecha y hora de finalización</label>
                    <input
                        type="datetime-local"
                        name="fecha_fin"
                        id="fecha_fin"
                        value="{{ old('fecha_fin') }}"
                    >
                    <span class="san-help">Obligatoria para una suspensión temporal.</span>
                </div>

                <div class="san-field full">
                    <label for="motivo">Motivo de la sanción</label>
                    <textarea name="motivo" id="motivo" maxlength="500"
                        required placeholder="Describe claramente la infracción...">{{ old('motivo') }}</textarea>
                </div>

                <div class="san-field full">
                    <label for="observaciones">Observaciones adicionales (opcional)</label>
                    <textarea name="observaciones" id="observaciones"
                        maxlength="1000" placeholder="Información adicional...">{{ old('observaciones') }}</textarea>
                </div>

                <div class="san-field full">
                    <div>
                        <button type="submit" class="san-btn"
                            onclick="return confirm('¿Confirmas que deseas registrar esta sanción?');">
                            Registrar sanción
                        </button>
                    </div>
                </div>

            </div>
        </form>
    </section>

    {{-- HISTORIAL --}}
    <section class="san-panel">
        <h2>Historial de sanciones</h2>

        <div class="san-table-wrap">
            <table class="san-table">
                <thead>
                    <tr>
                        <th>Conductor</th>
                        <th>Tipo</th>
                        <th>Motivo</th>
                        <th>Inicio</th>
                        <th>Finalización</th>
                        <th>Estado</th>
                        <th>Administrador</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($sanciones as $sancion)
                        <tr>
                            <td>
                                <strong>
                                    {{ $sancion->conductor->nombres ?? 'Usuario eliminado' }}
                                    {{ $sancion->conductor->apellidos ?? '' }}
                                </strong>
                                <div class="san-muted">
                                    ID: {{ $sancion->usuario_id }}
                                </div>
                            </td>

                            <td>
                                @if($sancion->tipo === 'advertencia')
                                    <span class="san-pill pill-warning">Advertencia</span>
                                @elseif($sancion->tipo === 'suspension')
                                    <span class="san-pill pill-danger">Suspensión</span>
                                @else
                                    <span class="san-pill pill-dark">Inactivación</span>
                                @endif
                            </td>

                            <td>{{ $sancion->motivo }}</td>

                            <td>{{ $sancion->fecha_inicio?->format('d/m/Y H:i') }}</td>

                            <td>
                                {{ $sancion->fecha_fin?->format('d/m/Y H:i') ?? 'Indefinida' }}
                            </td>

                            <td>
                                @if($sancion->estado === 'activa')
                                    <span class="san-pill pill-danger">Activa</span>
                                @elseif($sancion->estado === 'cumplida')
                                    <span class="san-pill pill-success">Cumplida</span>
                                @else
                                    <span class="san-pill pill-muted">Revocada</span>
                                @endif
                            </td>

                            <td>
                                {{ $sancion->administrador->nombres ?? 'Administrador' }}
                                {{ $sancion->administrador->apellidos ?? '' }}
                            </td>

                            <td class="san-actions">
                                @if($sancion->estado === 'activa')
                                    <form method="POST"
                                        action="{{ route('admin.sanciones.revocar', $sancion->id) }}"
                                        onsubmit="return confirm('¿Deseas revocar esta sanción?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="san-btn san-btn-danger">
                                            Revocar
                                        </button>
                                    </form>
                                @else
                                    <span class="san-muted">Sin acciones</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:30px;">
                                Todavía no hay sanciones registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:18px;">
            {{ $sanciones->links() }}
        </div>
    </section>
</div>

<script>
    (function () {
        const tipo = document.getElementById('tipo');
        const campo = document.getElementById('campoFechaFin');
        const fecha = document.getElementById('fecha_fin');

        function actualizarFecha() {
            const esSuspension = tipo.value === 'suspension';
            campo.style.display = esSuspension ? 'flex' : 'none';
            fecha.required = esSuspension;
        }

        tipo.addEventListener('change', actualizarFecha);
        actualizarFecha();
    })();
</script>
@endsection
