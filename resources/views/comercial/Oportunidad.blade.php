<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NESS SOFT - Oportunidades</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    @vite('resources/js/lucide-browser.ts')
</head>
<body class="clients-page">

    @include('partials.commercial-sidebar', ['activePage' => 'oportunidades'])

    <main class="main-wrapper opportunities-management">
        <header class="top-header">
            <div class="header-title">
                <span class="eyebrow">
                    <i data-lucide="target"></i>
                    Gestión comercial
                </span>
                <h1>Pipeline de Oportunidades</h1>
                <p>Seguimiento de negocios en negociación</p>
            </div>
            <div class="header-controls">
                <a href="{{ route('comercial.oportunidades.exportar') }}" class="btn-reset">
                    <svg class="icon" aria-hidden="true"><use href="#icon-file-text"></use></svg>
                    Exportar Excel
                </a>
                <a href="{{ route('comercial.oportunidades.create') }}" class="btn-primary" id="btn-nueva-oportunidad"><i data-lucide="plus"></i> Nueva oportunidad</a>
            </div>
        </header>

        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon"><i data-lucide="target"></i></div>
                <div>
                    <span class="kpi-label">Prospección</span>
                    <h2 id="kpi-prospeccion">{{ $resumen['PROSPECCION'] ?? 0 }}</h2>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon"><i data-lucide="trending-up"></i></div>
                <div>
                    <span class="kpi-label">Negociación</span>
                    <h2 id="kpi-negociacion">{{ $resumen['NEGOCIACION'] ?? 0 }}</h2>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon"><i data-lucide="badge-check"></i></div>
                <div><span class="kpi-label">Ganadas</span><h2 id="kpi-ganadas">{{ $resumen['GANADA'] ?? 0 }}</h2></div>
            </div>
        </section>

        @include('partials.status-success')

        <section class="table-card opportunity-table-card">
            <div class="table-heading">
                <div>
                    <h2>Oportunidades comerciales</h2>
                    <p>{{ $oportunidades->total() }} oportunidad(es) registrada(s)</p>
                </div>
                <span class="data-source"></span>
            </div>
            <div class="table-scroll">
                <table class="ness-table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Vendedor</th>
                            <th>Etapa</th>
                            <th>Valor estimado</th>
                            <th>Cierre estimado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($oportunidades as $oportunidad)
                            @php
                                $cliente = $oportunidad->cliente;
                                $nombreCliente = $cliente
                                    ? ($cliente->razon_social ?: trim(($cliente->nombres ?? '').' '.($cliente->apellidos ?? '')))
                                    : 'Sin cliente';
                            @endphp
                            <tr>
                                <td><strong>{{ $nombreCliente }}</strong></td>
                                <td>{{ $oportunidad->vendedor?->nombres ?? '—' }}</td>
                                <td>{{ ucfirst(strtolower(str_replace('_', ' ', $oportunidad->etapa->value))) }}</td>
                                <td><strong>$ {{ number_format((float) $oportunidad->valor_estimado, 0, ',', '.') }}</strong></td>
                                <td>{{ $oportunidad->fecha_cierre_estimada?->format('d/m/Y') ?? '—' }}</td>
                                <td>
                                    <a
                                        href="{{ route('comercial.oportunidades.edit', $oportunidad) }}"
                                        class="icon-action"
                                        title="Editar oportunidad"
                                        aria-label="Editar oportunidad para {{ $nombreCliente }}"
                                    >
                                        <i data-lucide="pencil"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">No hay oportunidades registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrapper">{{ $oportunidades->links() }}</div>
        </section>

        <div id="opportunities-alert" class="opportunities-alert" role="status" aria-live="polite"></div>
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