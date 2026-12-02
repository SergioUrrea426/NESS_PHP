<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NESS SOFT - {{ $producto ? 'Editar producto' : 'Nuevo producto' }}</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body class="clients-page">
    @include('partials.commercial-sidebar', ['activePage' => 'productos'])

    <main class="main-wrapper client-create-page">
        <header class="top-header client-create-header">
            <div class="header-title">
                <span class="eyebrow">Gestión comercial</span>
                <h1>{{ $producto ? 'Editar producto o servicio' : 'Crear producto o servicio' }}</h1>
                <p>{{ $producto ? 'Actualiza los datos y la disponibilidad para cotizar.' : 'Los productos activos estarán disponibles al elaborar cotizaciones.' }}</p>
            </div>
            <a href="{{ route('comercial.productos.index') }}" class="btn-reset">Volver a productos</a>
        </header>

        @if ($errors->any())
            <div class="clientes-alert error" role="alert">
                <strong>Revisa los datos:</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form
            id="form-nuevo-producto"
            class="client-form-card"
            method="POST"
            action="{{ $producto ? route('comercial.productos.update', $producto) : route('comercial.productos.store') }}"
        >
            @csrf
            @if ($producto)
                @method('PUT')
            @endif
            <div class="client-form-grid">
                <div class="client-form-field">
                    <label for="sku">SKU</label>
                    <input id="sku" name="sku" type="text" maxlength="30" class="client-form-control" value="{{ old('sku', $producto?->sku) }}" placeholder="Código interno opcional">
                </div>
                <div class="client-form-field">
                    <label for="nombre">Nombre *</label>
                    <input id="nombre" name="nombre" type="text" maxlength="150" class="client-form-control" value="{{ old('nombre', $producto?->nombre) }}" required>
                </div>
                <div class="client-form-field">
                    <label for="naturaleza">Tipo *</label>
                    <select id="naturaleza" name="naturaleza" class="client-form-control" required>
                        <option value="">Seleccione un tipo</option>
                        @foreach ($naturalezas as $naturaleza)
                            <option value="{{ $naturaleza->value }}" @selected(old('naturaleza', $producto?->naturaleza?->value) === $naturaleza->value)>
                                {{ $naturaleza === \App\Enums\Comercial\NaturalezaProducto::Bien ? 'Producto' : 'Servicio' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="client-form-field">
                    <label for="precio_base">Precio base *</label>
                    <input id="precio_base" name="precio_base" type="number" min="0" max="9999999999999.99" step="0.01" class="client-form-control" value="{{ old('precio_base', $producto?->precio_base) }}" required>
                </div>
                <div class="client-form-field">
                    <label for="id_categoria">Categoría</label>
                    <select id="id_categoria" name="id_categoria" class="client-form-control">
                        <option value="">Seleccione una categoría</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->id_catalogo }}" @selected((string) old('id_categoria', $producto?->id_categoria) === (string) $categoria->id_catalogo)>
                                {{ $categoria->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="client-form-field">
                    <label for="id_marca">Marca</label>
                    <select id="id_marca" name="id_marca" class="client-form-control">
                        <option value="">Seleccione una marca</option>
                        @foreach ($marcas as $marca)
                            <option value="{{ $marca->id_catalogo }}" @selected((string) old('id_marca', $producto?->id_marca) === (string) $marca->id_catalogo)>
                                {{ $marca->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="client-form-field">
                    <label for="id_unidad_medida">Unidad de medida *</label>
                    <select id="id_unidad_medida" name="id_unidad_medida" class="client-form-control" required>
                        <option value="">Seleccione una unidad</option>
                        @foreach ($unidades as $unidad)
                            <option value="{{ $unidad->id_catalogo }}" @selected((string) old('id_unidad_medida', $producto?->id_unidad_medida) === (string) $unidad->id_catalogo)>
                                {{ $unidad->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="client-form-field client-form-field-full">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" maxlength="255" class="client-form-control" rows="3">{{ old('descripcion', $producto?->descripcion) }}</textarea>
                </div>
                @if ($producto)
                    <div class="client-form-field">
                        <label for="estado">Disponibilidad *</label>
                        <select id="estado" name="estado" class="client-form-control" required>
                            <option value="1" @selected((string) old('estado', $producto->estado ? '1' : '0') === '1')>Activo</option>
                            <option value="0" @selected((string) old('estado', $producto->estado ? '1' : '0') === '0')>Inactivo</option>
                        </select>
                    </div>
                @endif
            </div>

            <div class="client-form-actions">
                <a href="{{ route('comercial.productos.index') }}" class="btn-reset">Cancelar</a>
                <button type="submit" class="btn-primary">{{ $producto ? 'Guardar cambios' : 'Crear producto' }}</button>
            </div>
        </form>
    </main>
</body>
</html>
