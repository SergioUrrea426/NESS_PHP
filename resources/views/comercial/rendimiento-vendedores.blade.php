<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NESS SOFT - Análisis comercial</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    @vite('resources/js/lucide-browser.ts')
</head>
<body class="clients-page">
    @include('partials.commercial-sidebar', ['activePage' => 'rendimiento'])

    <main class="main-wrapper clients-management performance-dashboard">
        <header class="top-header performance-header">
            <div class="header-title">
                <span class="eyebrow"><i data-lucide="scale"></i> Análisis comercial</span>
                <h1>Rendimiento de vendedores</h1>
                <p>Compara ventas, oportunidades y comisiones para analizar el desempeño del equipo.</p>
            </div>
            <a href="{{ route('comercial.rendimiento.exportar', request()->query()) }}" class="btn-reset performance-export">
                <i data-lucide="file-signature"></i>
                Exportar Excel
            </a>
        </header>

        <form class="performance-filters" method="GET" action="{{ route('comercial.rendimiento.index') }}">
            <div class="performance-filter-field performance-filter-search">
                <label for="rendimiento-buscar">Buscar vendedor</label>
                <input id="rendimiento-buscar" name="buscar" type="search"
                       value="{{ $filtros['buscar'] }}" placeholder="Nombre o usuario">
            </div>

            <div class="performance-filter-field">
                <label for="rendimiento-vendedor">Vendedor</label>
                <select id="rendimiento-vendedor" name="vendedor">
                    <option value="">Todos los vendedores</option>
                    @foreach ($opciones_vendedores as $opcion)
                        <option value="{{ $opcion->id_usuario }}"
                            @selected((string) $filtros['vendedor'] === (string) $opcion->id_usuario)>
                            {{ $opcion->nombres }} · {{ $opcion->rol }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="performance-filter-field">
                <label for="rendimiento-rol">Rol</label>
                <select id="rendimiento-rol" name="rol">
                    <option value="">Todos los roles</option>
                    @foreach ($opciones_roles as $opcionRol)
                        <option value="{{ $opcionRol->codigo }}" @selected($filtros['rol'] === $opcionRol->codigo)>
                            {{ $opcionRol->nombre }} ({{ $opcionRol->codigo }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="performance-filter-field">
                <label for="rendimiento-estado">Estado de cuenta</label>
                <select id="rendimiento-estado" name="estado_usuario">
                    <option value="">Activos e inactivos</option>
                    <option value="ACTIVO" @selected($filtros['estado_usuario'] === 'ACTIVO')>Activos</option>
                    <option value="INACTIVO" @selected($filtros['estado_usuario'] === 'INACTIVO')>Inactivos</option>
                </select>
            </div>

            <div class="performance-filter-field">
                <label for="rendimiento-desde">Desde</label>
                <input id="rendimiento-desde" name="desde" type="date" value="{{ $filtros['desde'] }}">
            </div>

            <div class="performance-filter-field">
                <label for="rendimiento-hasta">Hasta</label>
                <input id="rendimiento-hasta" name="hasta" type="date" value="{{ $filtros['hasta'] }}">
            </div>

            <div class="performance-filter-field">
                <label for="rendimiento-ordenar">Ordenar por</label>
                <select id="rendimiento-ordenar" name="ordenar">
                    <option value="ingresos" @selected($filtros['ordenar'] === 'ingresos')>Ingresos</option>
                    <option value="ventas" @selected($filtros['ordenar'] === 'ventas')>Ventas cerradas</option>
                    <option value="conversion" @selected($filtros['ordenar'] === 'conversion')>Conversión</option>
                    <option value="pipeline" @selected($filtros['ordenar'] === 'pipeline')>Pipeline abierto</option>
                    <option value="comisiones" @selected($filtros['ordenar'] === 'comisiones')>Comisiones</option>
                </select>
            </div>

            <div class="performance-filter-field">
                <label for="rendimiento-direccion">Orden</label>
                <select id="rendimiento-direccion" name="direccion">
                    <option value="desc" @selected($filtros['direccion'] === 'desc')>Mayor a menor</option>
                    <option value="asc" @selected($filtros['direccion'] === 'asc')>Menor a mayor</option>
                </select>
            </div>

            <div class="performance-filter-actions">
                <button type="submit" class="btn-primary"><i data-lucide="search"></i> Aplicar filtros</button>
                <a href="{{ route('comercial.rendimiento.index') }}" class="btn-reset">Limpiar</a>
            </div>
        </form>

        @if ($errors->any())
            <div class="users-alert info" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="performance-results-caption">
            {{ $metricas['vendedores'] }} vendedor(es) en el resultado
            <span>Las fechas filtran por fecha de registro en ventas, oportunidades y comisiones.</span>
        </div>

        <section class="client-summary-grid performance-kpis" aria-label="Indicadores del equipo filtrado">
            <article class="client-summary-card">
                <span>Ingresos confirmados y facturados</span>
                <strong>$ {{ number_format($metricas['ingresos'], 0, ',', '.') }}</strong>
                <i class="summary-icon" data-lucide="wallet-cards" aria-hidden="true"></i>
            </article>
            <article class="client-summary-card">
                <span>Ventas cerradas</span>
                <strong>{{ number_format($metricas['ventas'], 0, ',', '.') }}</strong>
                <i class="summary-icon" data-lucide="file-signature" aria-hidden="true"></i>
            </article>
            <article class="client-summary-card">
                <span>Conversión de oportunidades</span>
                <strong>{{ number_format($metricas['conversion'], 1, ',', '.') }}%</strong>
                <i class="summary-icon" data-lucide="target" aria-hidden="true"></i>
            </article>
            <article class="client-summary-card">
                <span>Pipeline abierto</span>
                <strong>$ {{ number_format($metricas['pipeline'], 0, ',', '.') }}</strong>
                <i class="summary-icon" data-lucide="activity" aria-hidden="true"></i>
            </article>
            <article class="client-summary-card">
                <span>Comisiones generadas</span>
                <strong>$ {{ number_format($metricas['comisiones'], 0, ',', '.') }}</strong>
                <i class="summary-icon" data-lucide="badge-check" aria-hidden="true"></i>
            </article>
        </section>

        <section class="performance-charts" aria-label="Gráficas de rendimiento">
            <article class="performance-chart-card">
                <div class="performance-chart-heading">
                    <div>
                        <h2>Ingresos por vendedor</h2>
                        <p>Mayores ingresos confirmados o facturados en el filtro actual</p>
                    </div>
                    <i data-lucide="trending-up" aria-hidden="true"></i>
                </div>
                @forelse ($graficas['ingresos_por_vendedor'] as $barra)
                    <div class="performance-bar-row">
                        <div class="performance-bar-label">
                            <span>{{ $barra['nombre'] }}</span>
                            <strong>$ {{ number_format($barra['ingresos'], 0, ',', '.') }}</strong>
                        </div>
                        <div class="performance-bar-track" role="img"
                             aria-label="{{ $barra['nombre'] }}: $ {{ number_format($barra['ingresos'], 0, ',', '.') }}">
                            <span style="width: {{ $barra['porcentaje'] }}%"></span>
                        </div>
                    </div>
                @empty
                    <p class="performance-chart-empty">No hay vendedores que coincidan con los filtros.</p>
                @endforelse
            </article>

            <article class="performance-chart-card">
                <div class="performance-chart-heading">
                    <div>
                        <h2>Pipeline abierto por etapa</h2>
                        <p>Oportunidades aún no ganadas ni perdidas</p>
                    </div>
                    <i data-lucide="target" aria-hidden="true"></i>
                </div>
                @foreach ($graficas['pipeline_por_etapa'] as $barra)
                    <div class="performance-bar-row">
                        <div class="performance-bar-label">
                            <span>{{ $barra['nombre'] }} <small>({{ $barra['cantidad'] }})</small></span>
                            <strong>$ {{ number_format($barra['valor'], 0, ',', '.') }}</strong>
                        </div>
                        <div class="performance-bar-track performance-bar-track-teal" role="img"
                             aria-label="{{ $barra['nombre'] }}: {{ $barra['cantidad'] }} oportunidades, $ {{ number_format($barra['valor'], 0, ',', '.') }}">
                            <span style="width: {{ $barra['porcentaje'] }}%"></span>
                        </div>
                    </div>
                @endforeach
            </article>
        </section>

        @php
            $etiquetasOrden = [
                'ingresos' => 'ingresos',
                'ventas' => 'ventas cerradas',
                'conversion' => 'conversión',
                'pipeline' => 'pipeline abierto',
                'comisiones' => 'comisiones',
            ];
        @endphp

        <section class="table-card performance-table-card">
            <div class="table-heading">
                <div>
                    <h2>Ranking histórico</h2>
                    <p>Ordenado por {{ $etiquetasOrden[$filtros['ordenar']] }} ·
                        {{ $filtros['direccion'] === 'asc' ? 'menor a mayor' : 'mayor a menor' }}</p>
                </div>
                <span class="data-source">Todos los roles · cuentas activas e inactivas</span>
            </div>
            <div class="table-scroll">
                <table class="ness-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Vendedor</th>
                            <th>Rol / estado</th>
                            <th>Ventas</th>
                            <th>Ingresos</th>
                            <th>Ganadas / perdidas</th>
                            <th>Conversión</th>
                            <th>Pipeline abierto</th>
                            <th>Comisiones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vendedores as $vendedor)
                            <tr>
                                <td><strong>{{ $loop->iteration }}</strong></td>
                                <td>
                                    <strong>{{ $vendedor['nombre'] ?: $vendedor['username'] }}</strong>
                                    <small class="performance-username">{{ '@'.$vendedor['username'] }}</small>
                                </td>
                                <td>
                                    <span class="role-pill">{{ $vendedor['rol'] }}</span>
                                    <small class="performance-user-state">{{ $vendedor['estado'] }}</small>
                                </td>
                                <td>{{ number_format($vendedor['ventas'], 0, ',', '.') }}</td>
                                <td><strong>$ {{ number_format($vendedor['ingresos'], 0, ',', '.') }}</strong></td>
                                <td>{{ $vendedor['ganadas'] }} / {{ $vendedor['perdidas'] }}</td>
                                <td>{{ number_format($vendedor['conversion'], 1, ',', '.') }}%</td>
                                <td>$ {{ number_format($vendedor['pipeline'], 0, ',', '.') }}</td>
                                <td>
                                    <strong>$ {{ number_format($vendedor['comisiones'], 0, ',', '.') }}</strong>
                                    <small class="performance-username">
                                        Pagadas $ {{ number_format($vendedor['comisiones_pagadas'], 0, ',', '.') }}
                                        · Pendientes $ {{ number_format($vendedor['comisiones_pendientes'], 0, ',', '.') }}
                                    </small>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="empty-state">No hay usuarios que coincidan con los filtros seleccionados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="performance-definition">
                Ventas cerradas = CONFIRMADA o FACTURADA. Conversión = oportunidades ganadas entre ganadas y perdidas.
                Los ingresos excluyen cotizaciones y ventas anuladas; el pipeline excluye oportunidades cerradas.
            </p>
        </section>
    </main>

    <script src="{{ asset('js/dashboard.js') }}"></script>
</body>
</html>
