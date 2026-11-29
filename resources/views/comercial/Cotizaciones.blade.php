<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NESS SOFT - Cotizaciones</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="clients-page">
    @include('partials.commercial-sidebar', ['activePage' => 'cotizaciones'])

    <main class="main-wrapper quotes-management">
        <header class="top-header">
            <div class="header-title">
                <span class="eyebrow">
                    <i data-lucide="file-signature"></i>
                    Gestión comercial
                </span>
                <h1>Cotizaciones y propuestas</h1>
                <p>Controla ofertas, valores cotizados y oportunidades de cierre.</p>
            </div>
            <a href="{{ route('comercial.cotizaciones.create') }}" class="btn-primary">
                <i data-lucide="file-plus-2"></i>
                Nueva cotización
            </a>
        </header>

        @if (session('status'))
            <div class="quotes-alert success" role="status">{{ session('status') }}</div>
        @endif

        <section class="quote-summary-grid" aria-label="Resumen de cotizaciones">
            <article class="quote-summary-card">
                <span>Total cotizado</span>
                <strong>$ {{ number_format((float) ($totalCotizado ?? 0), 0, ',', '.') }}</strong>
                <i data-lucide="wallet-cards"></i>
            </article>
            <article class="quote-summary-card">
                <span>Aprobadas</span>
                <strong>{{ number_format((int) ($aprobadas ?? 0), 0, ',', '.') }}</strong>
                <i data-lucide="badge-check"></i>
            </article>
            <article class="quote-summary-card">
                <span>Enviadas</span>
                <strong>—</strong>
                <i data-lucide="send"></i>
            </article>
            <article class="quote-summary-card">
                <span>Conversión</span>
                <strong>{{ number_format((int) ($conversion ?? 0), 0, ',', '.') }}%</strong>
                <i data-lucide="percent"></i>
            </article>
        </section>

        <form class="quotes-controls" method="GET" action="{{ route('comercial.cotizaciones.index') }}">
            <label class="search-box">
                <i data-lucide="search"></i>
                <span class="sr-only">Buscar cotización</span>
                <input
                    type="search"
                    name="buscar"
                    value="{{ $filtros['buscar'] ?? request('buscar') }}"
                    placeholder="Buscar código, cliente o vendedor..."
                >
            </label>
            <select name="estado" class="form-control" aria-label="Filtrar por estado">
                <option value="">Todos los estados</option>
                @foreach ([
                    'COTIZACION' => 'Cotización',
                    'CONFIRMADA' => 'Aprobada',
                    'FACTURADA' => 'Facturada',
                    'ANULADA' => 'Anulada',
                ] as $valor => $texto)
                    <option value="{{ $valor }}" @selected(($filtros['estado'] ?? request('estado')) === $valor)>
                        {{ $texto }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary">Filtrar</button>
            <a href="{{ route('comercial.cotizaciones.index') }}" class="btn-reset">Limpiar</a>
        </form>

        <section class="table-card quote-table-card">
            <div class="table-heading">
                <div>
                    <h2>Propuestas comerciales</h2>
                    <p>{{ $cotizaciones->total() }} cotización(es) registrada(s)</p>
                </div>
                <span class="data-source">PostgreSQL</span>
            </div>
            <div class="table-scroll">
                <table class="ness-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Cliente</th>
                            <th>Vendedor</th>
                            <th>Emisión</th>
                            <th>Vencimiento</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cotizaciones as $cotizacion)
                            @php
                                $cliente = $cotizacion->cliente;
                                $nombreCliente = $cliente
                                    ? ($cliente->razon_social ?: trim(($cliente->nombres ?? '').' '.($cliente->apellidos ?? '')))
                                    : 'Sin cliente';

                                $estado = match ($cotizacion->estado->value) {
                                    'CONFIRMADA' => ['Aprobada', 'quote-approved'],
                                    'FACTURADA' => ['Facturada', 'quote-sent'],
                                    'ANULADA' => ['Anulada', 'quote-rejected'],
                                    default => ['Cotización', 'quote-draft'],
                                };
                            @endphp
                            <tr>
                                <td><strong>COT-{{ str_pad((string) $cotizacion->id_venta, 6, '0', STR_PAD_LEFT) }}</strong></td>
                                <td>{{ $nombreCliente ?: 'Sin nombre' }}</td>
                                <td>{{ $cotizacion->vendedor?->nombres ?? '—' }}</td>
                                <td>{{ $cotizacion->fecha_creacion?->format('d/m/Y') ?? '—' }}</td>
                                <td>{{ $cotizacion->fecha_vencimiento?->format('d/m/Y') ?? '—' }}</td>
                                <td><strong>$ {{ number_format((float) $cotizacion->total, 0, ',', '.') }}</strong></td>
                                <td><span class="quote-status {{ $estado[1] }}">{{ $estado[0] }}</span></td>
                                <td>—</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="empty-state">No hay cotizaciones registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrapper">{{ $cotizaciones->links() }}</div>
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
