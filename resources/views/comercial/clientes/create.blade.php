<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NESS SOFT - {{ $cliente ? 'Editar cliente' : 'Nuevo cliente' }}</title>
    @vite(['resources/css/app.css', 'resources/js/pages/clientes.tsx'])
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body class="clients-page">
    @include('partials.commercial-sidebar', ['activePage' => 'clientes'])
    <main class="client-create-page clients-management">
        <header class="client-create-header">
            <div class="header-title">
                <span class="eyebrow">Gestión comercial</span>
                <h1>{{ $cliente ? 'Editar cliente' : 'Registrar nuevo cliente' }}</h1>
                <p>{{ $cliente ? 'Actualiza los datos, el contacto y la etapa del cliente.' : 'Completa los datos de identificación y contacto del cliente.' }}</p>
            </div>
            <a href="{{ route('comercial.clientes.index') }}" class="btn-reset">
                Volver al directorio
            </a>
        </header>

        @if ($errors->any())
            <div class="clientes-alert error" role="alert">
                <strong>Revisa los datos del formulario:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            id="client-create-form"
            class="client-form-card"
            method="POST"
            action="{{ $cliente ? route('comercial.clientes.update', $cliente) : route('comercial.clientes.store') }}"
        >
            @csrf
            @if ($cliente)
                @method('PUT')
            @endif

            <div class="client-form-grid">
                <div class="client-form-field">
                    <label for="tipo_persona">Tipo de persona <span>*</span></label>
                    <select id="tipo_persona" name="tipo_persona" class="client-form-control" required>
                        <option value="">Selecciona el tipo de persona</option>
                        <option value="NATURAL" @selected(old('tipo_persona', $cliente?->tipo_persona) === 'NATURAL')>Persona natural</option>
                        <option value="JURIDICA" @selected(old('tipo_persona', $cliente?->tipo_persona) === 'JURIDICA')>Persona jurídica</option>
                    </select>
                    @error('tipo_persona')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="client-form-field">
                    <label for="id_tipo_documento">Tipo de documento <span>*</span></label>
                    <select id="id_tipo_documento" name="id_tipo_documento" class="client-form-control" required>
                        <option value="">Selecciona el documento</option>
                        @foreach ($tiposDocumento as $tipoDocumento)
                            <option
                                value="{{ $tipoDocumento->id_catalogo }}"
                                @selected((string) old('id_tipo_documento', $cliente?->id_tipo_documento) === (string) $tipoDocumento->id_catalogo)
                            >
                                {{ $tipoDocumento->nombre }} ({{ $tipoDocumento->codigo }})
                            </option>
                        @endforeach
                    </select>
                    @error('id_tipo_documento')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="client-form-field">
                    <label for="numero_documento">Número de documento <span>*</span></label>
                    <input
                        id="numero_documento"
                        name="numero_documento"
                        class="client-form-control"
                        type="text"
                        maxlength="20"
                        value="{{ old('numero_documento', $cliente?->numero_documento) }}"
                        autocomplete="off"
                        required
                    >
                    @error('numero_documento')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="client-form-field">
                    <label for="digito_verificacion">Dígito de verificación</label>
                    <input
                        id="digito_verificacion"
                        name="digito_verificacion"
                        class="client-form-control"
                        type="text"
                        maxlength="1"
                        value="{{ old('digito_verificacion', $cliente?->digito_verificacion) }}"
                    >
                    @error('digito_verificacion')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="client-form-field">
                    <label for="nombres">Nombres <span>* para persona natural</span></label>
                    <input
                        id="nombres"
                        name="nombres"
                        class="client-form-control"
                        type="text"
                        maxlength="150"
                        value="{{ old('nombres', $cliente?->nombres) }}"
                        autocomplete="given-name"
                    >
                    @error('nombres')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="client-form-field">
                    <label for="apellidos">Apellidos <span>* para persona natural</span></label>
                    <input
                        id="apellidos"
                        name="apellidos"
                        class="client-form-control"
                        type="text"
                        maxlength="150"
                        value="{{ old('apellidos', $cliente?->apellidos) }}"
                        autocomplete="family-name"
                    >
                    @error('apellidos')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="client-form-field client-form-field-full">
                    <label for="razon_social">Razón social <span>* para persona jurídica</span></label>
                    <input
                        id="razon_social"
                        name="razon_social"
                        class="client-form-control"
                        type="text"
                        maxlength="200"
                        value="{{ old('razon_social', $cliente?->razon_social) }}"
                        autocomplete="organization"
                    >
                    @error('razon_social')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="client-form-field">
                    <label for="correo">Correo electrónico <span>*</span></label>
                    <input
                        id="correo"
                        name="correo"
                        class="client-form-control"
                        type="email"
                        maxlength="150"
                        value="{{ old('correo', $cliente?->correo) }}"
                        autocomplete="email"
                        required
                    >
                    @error('correo')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="client-form-field">
                    <label for="telefono">Teléfono</label>
                    <input
                        id="telefono"
                        name="telefono"
                        class="client-form-control"
                        type="tel"
                        maxlength="20"
                        value="{{ old('telefono', $cliente?->telefono) }}"
                        autocomplete="tel"
                    >
                    @error('telefono')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="client-form-field client-form-field-full">
                    <label for="direccion">Dirección</label>
                    <input
                        id="direccion"
                        name="direccion"
                        class="client-form-control"
                        type="text"
                        maxlength="200"
                        value="{{ old('direccion', $cliente?->direccion) }}"
                        autocomplete="street-address"
                    >
                    @error('direccion')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="client-form-field client-form-field-full">
                    <label for="id_ubicacion">Ciudad</label>
                    <select id="id_ubicacion" name="id_ubicacion" class="client-form-control">
                        <option value="">Sin ubicación</option>
                        @foreach ($ubicaciones as $ubicacion)
                            <option
                                value="{{ $ubicacion->id_catalogo }}"
                                @selected((string) old('id_ubicacion', $cliente?->id_ubicacion) === (string) $ubicacion->id_catalogo)
                            >
                                {{ $ubicacion->nombre }}{{ $ubicacion->departamento ? ', '.$ubicacion->departamento : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_ubicacion')
                        <small class="client-field-error">{{ $message }}</small>
                    @enderror
                </div>

                @if ($cliente)
                    <div class="client-form-field">
                        <label for="etapa_cliente">Etapa del cliente <span>*</span></label>
                        <select id="etapa_cliente" name="etapa_cliente" class="client-form-control" required>
                            @foreach (\App\Enums\Comercial\EtapaCliente::cases() as $etapa)
                                <option
                                    value="{{ $etapa->value }}"
                                    @selected(old('etapa_cliente', $cliente->etapa_cliente->value) === $etapa->value)
                                >
                                    {{ ucfirst(strtolower(str_replace('_', ' ', $etapa->value))) }}
                                </option>
                            @endforeach
                        </select>
                        @error('etapa_cliente')
                            <small class="client-field-error">{{ $message }}</small>
                        @enderror
                    </div>
                @endif
            </div>

            <label class="client-consent-field">
                <input
                    type="checkbox"
                    name="acepta_habeas_data"
                    value="1"
                    @checked(old('acepta_habeas_data', $cliente?->acepta_habeas_data ?? false))
                >
                <span>El cliente acepta el tratamiento de sus datos personales.</span>
            </label>
            @error('acepta_habeas_data')
                <small class="client-field-error">{{ $message }}</small>
            @enderror

            <div class="client-form-actions">
                <a href="{{ route('comercial.clientes.index') }}" class="btn-reset">Cancelar</a>
                <button type="submit" class="btn-primary">{{ $cliente ? 'Guardar cambios' : 'Guardar cliente' }}</button>
            </div>
        </form>
    </main>

    <script>
        const tipoPersona = document.querySelector('#tipo_persona');
        const camposPersonaNatural = ['nombres', 'apellidos'];
        const campoPersonaJuridica = document.querySelector('#razon_social');

        const actualizarCamposObligatorios = () => {
            const esPersonaNatural = tipoPersona.value === 'NATURAL';

            camposPersonaNatural.forEach((id) => {
                document.querySelector(`#${id}`).required = esPersonaNatural;
            });
            campoPersonaJuridica.required = tipoPersona.value === 'JURIDICA';
        };

        tipoPersona.addEventListener('change', actualizarCamposObligatorios);
        actualizarCamposObligatorios();
    </script>
</body>
</html>
