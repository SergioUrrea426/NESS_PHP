<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NESS SOFT - Productos</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    @vite('resources/js/lucide-browser.ts')
</head>
<body class="clients-page">
    @include('partials.commercial-sidebar', ['activePage' => 'productos'])

    <main class="main-wrapper quotes-management">
        <header class="top-header">
            <div class="header-title">
                <span class="eyebrow">
                    <i data-lucide="package"></i>
                    Gestión comercial
                </span>
                <h1>Productos y servicios</h1>
                <p>Administra el catálogo disponible para crear cotizaciones.</p>
            </div>
            <div class="header-controls">
                <a href="{{ route('comercial.productos.exportar', request()->query()) }}" class="btn-reset">
                    <svg class="icon" aria-hidden="true"><use href="#icon-file-text"></use></svg>
                    Exportar Excel
                </a>
                <a href="{{ route('comercial.productos.create') }}" class="btn-primary">
                    <i data-lucide="plus"></i>
                    Nuevo producto
                </a>
            </div>
        </header>

        @include('partials.status-success')

        @if ($errors->any())
            <div class="clientes-alert error" role="alert">
                <strong>No se pudo completar la acción:</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="kpi-grid">
            <article class="kpi-card">
                <div class="kpi-icon"><i data-lucide="package"></i></div>
                <div>
                    <span class="kpi-label">Productos registrados</span>
                    <h2>{{ number_format($totalProductos, 0, ',', '.') }}</h2>
                </div>
            </article>
            <article class="kpi-card">
                <div class="kpi-icon"><i data-lucide="badge-check"></i></div>
                <div>
                    <span class="kpi-label">Disponibles para cotizar</span>
                    <h2>{{ number_format($productosActivos, 0, ',', '.') }}</h2>
                </div>
            </article>
        </section>

        <form class="quotes-controls" method="GET" action="{{ route('comercial.productos.index') }}">
            <label class="search-box">
                <i data-lucide="search"></i>
                <span class="sr-only">Buscar productos</span>
                <input
                    type="search"
                    name="buscar"
                    value="{{ $filtros['buscar'] ?? '' }}"
                    placeholder="Buscar por nombre, SKU o descripción..."
                >
            </label>
            <button type="submit" class="btn-primary">Buscar</button>
            <a href="{{ route('comercial.productos.index') }}" class="btn-reset">Limpiar</a>
        </form>

        <section class="table-card quote-table-card">
            <div class="table-heading">
                <div>
                    <h2>Catálogo</h2>
                    <p>{{ $productos->total() }} producto(s) registrado(s)</p>
                </div>
                <span class="data-source"></span>
            </div>
            <div class="table-scroll">
                <table class="ness-table">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Producto / servicio</th>
                            <th>Categoría</th>
                            <th>Marca</th>
                            <th>Unidad</th>
                            <th>Naturaleza</th>
                            <th>Precio base</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($productos as $producto)
                            <tr>
                                <td>{{ $producto->sku ?: '—' }}</td>
                                <td>
                                    <strong>{{ $producto->nombre }}</strong>
                                    @if ($producto->descripcion)
                                        <br><small>{{ $producto->descripcion }}</small>
                                    @endif
                                </td>
                                <td>{{ $producto->categoria_nombre ?? '—' }}</td>
                                <td>{{ $producto->marca_nombre ?? '—' }}</td>
                                <td>{{ $producto->unidad_nombre ?? '—' }}</td>
                                <td>
                                    {{ match ($producto->naturaleza?->value) {
                                        'BIEN' => 'Producto',
                                        'SERVICIO' => 'Servicio',
                                        default => '—',
                                    } }}
                                </td>
                                <td><strong>$ {{ number_format((float) $producto->precio_base, 0, ',', '.') }}</strong></td>
                                <td>
                                    <span class="quote-status {{ $producto->estado ? 'quote-approved' : 'quote-rejected' }}">
                                        {{ $producto->estado ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td>
                                    <a
                                        href="{{ route('comercial.productos.edit', $producto) }}"
                                        class="icon-action"
                                        title="Editar producto"
                                        aria-label="Editar producto {{ $producto->nombre }}"
                                    >
                                        <i data-lucide="pencil"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="empty-state">No hay productos registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrapper">{{ $productos->links() }}</div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
</body>
</html>
