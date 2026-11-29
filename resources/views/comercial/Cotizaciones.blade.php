<!DOCTYPE html>
<html lang="es">
	<head>
		<meta charset="UTF-8">
			<meta name="viewport"
			      content="width=device-width, initial-scale=1.0">
				<title>NESS SOFT - Cotizaciones</title>
				<link rel="stylesheet"
				      href="../css/styles.css">
					<link rel="stylesheet"
					      href="../css/cotizaciones.css">
						<script src="https://unpkg.com/lucide@latest"/>
					</head>
					<body>
						<aside class="sidebar">
							<div>
								<div class="brand-container">
									<img src="../img/NESSlogoopti.png"
									     alt="NESS SOFT"
									     class="brand-logo-img"/>
									<div class="user-card">
										<div class="user-avatar">
											<i data-lucide="user"/>
										</div>
										<div class="user-info">
											<div class="name">Administrador <span class="role-badge">CEO</span>
											</div>
											<div class="user-status">
												<span class="status-dot"/> En línea</div>
										</div>
									</div>
									<div class="nav-section-title">Navegación</div>
									<ul class="nav-menu">
										<li>
											<a href="{{ route('dashboard') }}"
											   class="nav-link">
												<i data-lucide="layout-dashboard"/>
												<span>Dashboard</span>
											</a>
										</li>
										<li>
											<a href="{{ route('comercial.clientes.index') }}"
											   class="nav-link">
												<i data-lucide="users"/>
												<span>Clientes</span>
											</a>
										</li>
										<li>
											<a href="{{ route('comercial.cotizaciones.index') }}"
											   class="nav-link active">
												<i data-lucide="file-text"/>
												<span>Cotizaciones</span>
											</a>
										</li>
										<li>
											<a href="{{ route('comercial.oportunidades.index') }}"
											   class="nav-link">
												<i data-lucide="target"/>
												<span>Oportunidades</span>
											</a>
										</li>
									</ul>
									<div class="nav-section-title">Configuración</div>
									<ul class="nav-menu">
										<li>
											<a href="Usuarios.html"
											   class="nav-link">
												<i data-lucide="user-cog"/>
												<span>Usuarios y roles</span>
											</a>
										</li>
										<li>
											<a href="Usuarios.html"
											   class="nav-link">
												<i data-lucide="shield-check"/>
												<span>Seguridad y Permisos</span>
											</a>
										</li>
									</ul>
								</div>
								<div class="sidebar-footer">
									<i data-lucide="shield"
									   style="color:#60a5fa;"/>
									<div>
										<h4>NESS SOFT</h4>
										<p>v1.0 Producción</p>
									</div>
								</div>
							</aside>
							<main class="main-wrapper quotes-management">
								<header class="top-header">
									<div class="header-title">
										<span class="eyebrow">
											<i data-lucide="file-signature"/> Gestión comercial</span>
										<h1>Cotizaciones y propuestas</h1>
										<p>Controla ofertas, valores cotizados y oportunidades de cierre.</p>
									</div>
									<a href="{{ route('comercial.cotizaciones.create') }}"
									   class="btn-primary">
										<i data-lucide="file-plus-2"/> Nueva cotización</a>
								</header>
								<section class="quote-summary-grid">
									<div class="quote-summary-card">
										<span>Total cotizado</span>
										<strong id="kpi-total-monto">$ {{ number_format($totalCotizado, 0, ',', '.') }}</strong>
										<i data-lucide="wallet-cards"/>
									</div>
									<div class="quote-summary-card">
										<span>Aprobadas</span>
										<strong id="kpi-aprobadas">{{ $aprobadas }}</strong>
										<i data-lucide="badge-check"/>
									</div>
									<div class="quote-summary-card">
										<span>Enviadas</span>
										<strong id="kpi-enviadas">—</strong>
										<i data-lucide="send"/>
									</div>
									<div class="quote-summary-card">
										<span>Conversión</span>
										<strong id="kpi-conversion">{{ $conversion }}%</strong>
										<i data-lucide="percent"/>
									</div>
								</section>
								<section class="quotes-controls">
									<div class="search-box">
										<i data-lucide="search"/>
										<input type="search"
										       id="search-cotizacion"
										       placeholder="Buscar código, cliente o vendedor..."/>
										<select id="filter-estado-cot"
										        class="form-control"
										        aria-label="Filtrar por estado">
											<option value="">Todos los estados</option>
											<option value="1">Borrador</option>
											<option value="2">Enviada</option>
											<option value="3">Aprobada</option>
											<option value="4">Rechazada</option>
										</select>
									</section>
									<div id="quotes-alert"
									     class="quotes-alert"
									     role="status"
									     aria-live="polite"/>
									<section class="table-card quote-table-card">
										<div class="table-heading">
											<div>
												<h2>Propuestas comerciales</h2>
												<p id="quotes-results">Cotizaciones registradas en la vista frontend</p>
											</div>
											<span class="data-source">Gestión local</span>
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
												<tbody id="tabla-cotizaciones-body">
													@forelse ($cotizaciones as $cotizacion)
														<tr>
															<td>COT-{{ str_pad((string) $cotizacion->id_venta, 6, '0', STR_PAD_LEFT) }}</td>
															<td>
																{{ $cotizacion->cliente?->razon_social ?: trim(($cotizacion->cliente?->nombres ?? '').' '.($cotizacion->cliente?->apellidos ?? '')) }}
															</td>
															<td>{{ $cotizacion->vendedor?->nombres ?? '—' }}</td>
															<td>{{ $cotizacion->fecha_creacion?->format('Y-m-d') }}</td>
															<td>{{ $cotizacion->fecha_vencimiento?->format('Y-m-d') ?? '—' }}</td>
															<td>$ {{ number_format((float) $cotizacion->total, 0, ',', '.') }}</td>
															<td>{{ match ($cotizacion->estado->value) {
																'COTIZACION' => 'Cotización',
																'CONFIRMADA' => 'Aprobada',
																'FACTURADA' => 'Facturada',
																'ANULADA' => 'Anulada',
															} }}</td>
															<td>—</td>
														</tr>
													@empty
														<tr>
															<td colspan="8">No hay cotizaciones registradas.</td>
														</tr>
													@endforelse
												</tbody>
											</table>
										</div>
									</section>
								</main>
								<script src="../js/cotizaciones.js"/>
								<script>lucide.createIcons();</script>
							</body>
						</html>
