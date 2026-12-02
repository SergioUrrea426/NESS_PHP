<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NESS SOFT - {{ $oportunidad ? 'Editar oportunidad' : 'Nueva oportunidad' }}</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body class="clients-page">
    @include('partials.commercial-sidebar', ['activePage' => 'oportunidades'])

    <main class="main-wrapper client-create-page">
        <header class="top-header client-create-header">
            <div class="header-title">
                <span class="eyebrow">Gestión comercial</span>
                <h1>{{ $oportunidad ? 'Editar oportunidad' : 'Crear nueva oportunidad' }}</h1>
                <p>{{ $oportunidad ? 'Actualiza los datos y la etapa de seguimiento comercial.' : 'Registra un negocio potencial y su seguimiento comercial.' }}</p>
            </div>
            <a href="{{ route('comercial.oportunidades.index') }}" class="btn-reset">Volver a oportunidades</a>
        </header>

        @if ($errors->any())
            <div class="clientes-alert error" role="alert">
                <strong>Revisa los datos:</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @php
            $etapaSeleccionada = old('etapa', $oportunidad?->etapa?->value ?? \App\Enums\Comercial\EtapaOportunidad::Prospeccion->value);
            $etapaFinal = in_array($etapaSeleccionada, [
                \App\Enums\Comercial\EtapaOportunidad::Ganada->value,
                \App\Enums\Comercial\EtapaOportunidad::Perdida->value,
            ], true);
            $oportunidadPerdida = $etapaSeleccionada === \App\Enums\Comercial\EtapaOportunidad::Perdida->value;
        @endphp

        <form
            id="form-nueva-oportunidad"
            class="client-form-card"
            method="POST"
            action="{{ $oportunidad ? route('comercial.oportunidades.update', $oportunidad) : route('comercial.oportunidades.store') }}"
        >
            @csrf
            @if ($oportunidad)
                @method('PUT')
            @endif
            <div class="client-form-grid">
                <div class="client-form-field">
                    <label for="id_cliente">Cliente *</label>
                    <select id="id_cliente" name="id_cliente" class="client-form-control" required>
                        <option value="">Seleccione un cliente</option>
                        @foreach ($clientes as $cliente)
                            <option value="{{ $cliente->id_cliente }}" @selected((string) old('id_cliente', $oportunidad?->id_cliente) === (string) $cliente->id_cliente)>
                                {{ $cliente->razon_social ?: trim(($cliente->nombres ?? '').' '.($cliente->apellidos ?? '')) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="client-form-field">
                    <label for="id_vendedor">Vendedor *</label>
                    <select id="id_vendedor" name="id_vendedor" class="client-form-control" required>
                        <option value="">Seleccione un vendedor</option>
                        @foreach ($vendedores as $vendedor)
                            <option value="{{ $vendedor->id_usuario }}" @selected((string) old('id_vendedor', $oportunidad?->id_vendedor) === (string) $vendedor->id_usuario)>
                                {{ $vendedor->nombres }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="client-form-field">
                    <label for="etapa">Etapa *</label>
                    <select id="etapa" name="etapa" class="client-form-control" required>
                        @foreach (\App\Enums\Comercial\EtapaOportunidad::cases() as $etapa)
                            <option value="{{ $etapa->value }}" @selected($etapaSeleccionada === $etapa->value)>
                                {{ ucfirst(strtolower(str_replace('_', ' ', $etapa->value))) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="client-form-field">
                    <label for="origen">Origen</label>
                    <input id="origen" name="origen" type="text" maxlength="20" class="client-form-control" value="{{ old('origen', $oportunidad?->origen) }}" placeholder="Ej. Referido">
                </div>
                <div class="client-form-field">
                    <label for="valor_estimado">Valor estimado *</label>
                    <input id="valor_estimado" name="valor_estimado" type="number" min="0.01" max="9999999999999.99" step="0.01" class="client-form-control" value="{{ old('valor_estimado', $oportunidad?->valor_estimado) }}" required>
                </div>
                <div class="client-form-field">
                    <label for="fecha_cierre_estimada">Fecha de cierre estimada</label>
                    <input id="fecha_cierre_estimada" name="fecha_cierre_estimada" type="date" @if (! $oportunidad) min="{{ now()->toDateString() }}" @endif class="client-form-control" value="{{ old('fecha_cierre_estimada', $oportunidad?->fecha_cierre_estimada?->format('Y-m-d')) }}">
                </div>
                <div id="campo-fecha-cierre" class="client-form-field" @if (! $etapaFinal) hidden @endif>
                    <label for="fecha_cierre">Fecha de cierre *</label>
                    <input id="fecha_cierre" name="fecha_cierre" type="date" class="client-form-control" value="{{ old('fecha_cierre', $oportunidad?->fecha_cierre?->format('Y-m-d')) }}" @required($etapaFinal)>
                </div>
                <div id="campo-motivo-perdida" class="client-form-field" @if (! $oportunidadPerdida) hidden @endif>
                    <label for="motivo_perdida">Motivo de pérdida *</label>
                    <input id="motivo_perdida" name="motivo_perdida" type="text" maxlength="150" class="client-form-control" value="{{ old('motivo_perdida', $oportunidad?->motivo_perdida) }}" @required($oportunidadPerdida)>
                </div>
                <div class="client-form-field client-form-field-full">
                    <label for="observaciones">Observaciones</label>
                    <textarea id="observaciones" name="observaciones" maxlength="255" class="client-form-control" rows="3">{{ old('observaciones', $oportunidad?->observaciones) }}</textarea>
                </div>
            </div>

            <div class="client-form-actions">
                <a href="{{ route('comercial.oportunidades.index') }}" class="btn-reset">Cancelar</a>
                <button type="submit" class="btn-primary">{{ $oportunidad ? 'Guardar cambios' : 'Guardar oportunidad' }}</button>
            </div>
        </form>
    </main>

    <script>
        const etapa = document.getElementById('etapa');
        const campoFechaCierre = document.getElementById('campo-fecha-cierre');
        const fechaCierre = document.getElementById('fecha_cierre');
        const campoMotivoPerdida = document.getElementById('campo-motivo-perdida');
        const motivoPerdida = document.getElementById('motivo_perdida');

        function actualizarCamposDeCierre() {
            const etapaFinal = ['GANADA', 'PERDIDA'].includes(etapa.value);
            const oportunidadPerdida = etapa.value === 'PERDIDA';

            campoFechaCierre.hidden = !etapaFinal;
            fechaCierre.required = etapaFinal;
            campoMotivoPerdida.hidden = !oportunidadPerdida;
            motivoPerdida.required = oportunidadPerdida;
        }

        etapa.addEventListener('change', actualizarCamposDeCierre);
        actualizarCamposDeCierre();
    </script>
</body>
</html>
