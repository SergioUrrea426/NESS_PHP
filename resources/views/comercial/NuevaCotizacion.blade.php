<!DOCTYPE html>
<html lang="es">
	<head>
		<meta charset="UTF-8">
			<meta name="viewport"
			      content="width=device-width, initial-scale=1.0">
				<title>NESS SOFT - Nueva cotización</title>
				<link rel="stylesheet"
				      href="../css/styles.css">
					<link rel="stylesheet"
					      href="../css/nueva_cotizacion.css">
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
							<main class="main-wrapper quote-form-workspace">
								<header class="top-header">
									<div class="header-title">
										<span class="eyebrow">
											<i data-lucide="file-plus-2"/> Gestión comercial</span>
										<h1>Crear nueva cotización</h1>
										<p>Construye una propuesta comercial con sus servicios, impuestos y vigencia.</p>
									</div>
									<a href="{{ route('comercial.cotizaciones.index') }}"
									   class="btn-secondary">
										<i data-lucide="arrow-left"/> Volver a cotizaciones</a>
								</header>
								<div id="quote-alert"
								     class="quotes-alert"
								     role="status"
								     aria-live="polite"/>
								<form id="form-nueva-cotizacion" method="POST" action="{{ route('comercial.cotizaciones.store') }}" data-productos="{{ $productos->toJson() }}">
									@csrf
									<section class="form-card quote-form-card">
										<div class="form-card-header">
											<div class="form-card-icon">
												<i data-lucide="file-signature"/>
											</div>
											<div>
												<h2>Datos de la propuesta</h2>
												<p>Completa la cabecera y agrega al menos un servicio.</p>
											</div>
										</div>
										<div class="quote-form-grid">
											<div class="form-group">
												<label for="cot-consecutivo">Consecutivo</label>
												<input id="cot-consecutivo"
												       class="form-control"
												       readonly><
												       div><div
												       class="form-group">
													<label for="cot-cliente">Cliente *</label>
													<select id="cot-cliente"
													        class="form-control"
													        name="id_cliente"
													        required><option
													        value="">Seleccione un cliente...</option>
													@foreach ($clientes as $cliente)
														<option value="{{ $cliente->id_cliente }}" @selected((string) old('id_cliente') === (string) $cliente->id_cliente)>
															{{ $cliente->razon_social ?: trim($cliente->nombres.' '.$cliente->apellidos) }}
														</option>
													@endforeach
												</select>
											</div>
											<div class="form-group">
												<label for="cot-vendedor">Vendedor *</label>
												<select id="cot-vendedor"
												        class="form-control"
													        name="id_vendedor"
												        required><option
													        value="">Seleccione un vendedor...</option>
													@foreach ($vendedores as $vendedor)
														<option value="{{ $vendedor->id_usuario }}" @selected((string) old('id_vendedor') === (string) $vendedor->id_usuario)>
															{{ $vendedor->nombres }}
														</option>
													@endforeach
											</select>
										</div>
										<div class="form-group">
											<label for="cot-fecha-emision">Fecha de emisión *</label>
											<input type="date"
											       id="cot-fecha-emision"
											       class="form-control"
											       name="fecha_emision"
											       value="{{ old('fecha_emision', now()->toDateString()) }}"
											       required><
											       div><div
											       class="form-group">
												<label for="cot-fecha-vencimiento">Fecha de vencimiento *</label>
												<input type="date"
												       id="cot-fecha-vencimiento"
												       class="form-control"
													       name="fecha_vencimiento"
													       value="{{ old('fecha_vencimiento') }}"
												       required><
												       div><div
												       class="form-group">
													<label for="cot-iva-percent">IVA</label>
													<select id="cot-iva-percent"
													        class="form-control"
													        name="porcentaje_impuesto">
														<option value="19">19% General</option>
														<option value="5">5% Reducido</option>
														<option value="0">0% Exento</option>
													</select>
												</div>
											</div>
											<div class="items-header">
												<div>
													<h2>Servicios cotizados</h2>
													<p>Agrega cantidades y precios para calcular el total.</p>
												</div>
												<button type="button"
												        class="btn-secondary"
												        id="btn-agregar-item">
													<i data-lucide="plus"/> Agregar ítem</button>
											</div>
											<div class="items-table-wrap">
												<table class="ness-table">
													<thead>
														<tr>
															<th>Descripción</th>
															<th>Cantidad</th>
															<th>Precio unitario</th>
															<th>Subtotal</th>
															<th/>
														</tr>
													</thead>
													<tbody id="tabla-items-body"/>
												</table>
											</div>
											<div class="totals-box">
												<div>
													<span>Subtotal</span>
													<strong id="txt-subtotal">$ 0</strong>
												</div>
												<div>
													<span>IVA (<b id="txt-iva-percent">19</b>%)</span>
													<strong id="txt-iva">$ 0</strong>
												</div>
												<div class="grand-total">
													<span>Total</span>
													<strong id="txt-total">$ 0</strong>
												</div>
											</div>
											<div class="form-actions">
												<a href="{{ route('comercial.cotizaciones.index') }}"
												   class="btn-secondary">Cancelar</a>
												<button type="submit"
												        class="btn-primary">
													<i data-lucide="save"/> Guardar cotización</button>
											</div>
										</section>
									</form>
								</main>
								<script src="../js/nueva_cotizacion.js"/>
								<script>lucide.createIcons();</script>
							</body>
						</html>
