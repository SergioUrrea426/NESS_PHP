<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NESS SOFT - Nueva cotización</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body class="clients-page">
    @include('partials.commercial-sidebar', ['activePage' => 'cotizaciones'])

    <main class="main-wrapper client-create-page">
        <header class="top-header client-create-header">
            <div class="header-title">
                <span class="eyebrow">Gestión comercial</span>
                <h1>Crear nueva cotización</h1>
                <p>Construye una propuesta comercial con sus servicios, impuestos y vigencia.</p>
            </div>
            <a href="{{ route('comercial.cotizaciones.index') }}" class="btn-reset">Volver a cotizaciones</a>
        </header>

        @if ($errors->any())
            <div class="clientes-alert error" role="alert">
                <strong>Revisa los datos:</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form id="form-nueva-cotizacion" class="client-form-card" method="POST" action="{{ route('comercial.cotizaciones.store') }}">
            @csrf
            <div class="client-form-grid">
                <div class="client-form-field">
                    <label for="id_cliente">Cliente *</label>
                    <select id="id_cliente" name="id_cliente" class="client-form-control" required>
                        <option value="">Seleccione un cliente</option>
                        @foreach ($clientes as $cliente)
                            <option value="{{ $cliente->id_cliente }}" @selected((string) old('id_cliente', request('id_cliente')) === (string) $cliente->id_cliente)>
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
                            <option value="{{ $vendedor->id_usuario }}" @selected((string) old('id_vendedor') === (string) $vendedor->id_usuario)>
                                {{ $vendedor->nombres }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="client-form-field">
                    <label for="fecha_emision">Fecha de emisión *</label>
                    <input id="fecha_emision" name="fecha_emision" type="date" class="client-form-control" value="{{ old('fecha_emision', now()->toDateString()) }}" required>
                </div>
                <div class="client-form-field">
                    <label for="fecha_vencimiento">Fecha de vencimiento *</label>
                    <input id="fecha_vencimiento" name="fecha_vencimiento" type="date" class="client-form-control" value="{{ old('fecha_vencimiento') }}" required>
                </div>
                <div class="client-form-field">
                    <label for="porcentaje_impuesto">IVA *</label>
                    <select id="porcentaje_impuesto" name="porcentaje_impuesto" class="client-form-control" required>
                        @foreach ([19 => '19% General', 5 => '5% Reducido', 0 => '0% Exento'] as $valor => $texto)
                            <option value="{{ $valor }}" @selected((string) old('porcentaje_impuesto', 19) === (string) $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="client-form-field">
                    <label for="condiciones_pago">Condiciones de pago</label>
                    <input id="condiciones_pago" name="condiciones_pago" type="text" maxlength="20" class="client-form-control" value="{{ old('condiciones_pago') }}" placeholder="Ej. 30 días">
                </div>
                <div class="client-form-field client-form-field-full">
                    <label for="observaciones">Observaciones</label>
                    <textarea id="observaciones" name="observaciones" maxlength="255" class="client-form-control" rows="3">{{ old('observaciones') }}</textarea>
                </div>
            </div>

            <div class="items-header">
                <div><h2>Servicios cotizados</h2><p>Agrega al menos un servicio.</p></div>
                <button type="button" class="btn-reset" id="btn-agregar-item">Agregar ítem</button>
            </div>
            <div id="items-container"></div>

            <div class="totals-box">
                <div><span>Subtotal</span><strong id="txt-subtotal">$ 0</strong></div>
                <div><span>IVA</span><strong id="txt-iva">$ 0</strong></div>
                <div class="grand-total"><span>Total</span><strong id="txt-total">$ 0</strong></div>
            </div>

            <div class="client-form-actions">
                <a href="{{ route('comercial.cotizaciones.index') }}" class="btn-reset">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar cotización</button>
            </div>
        </form>
    </main>

    <script>
        const productos = @json($productos);
        const contenedor = document.getElementById('items-container');
        let itemIndex = 0;

        function formatear(valor) {
            return '$ ' + Number(valor || 0).toLocaleString('es-CO');
        }

        function recalcular() {
            let subtotal = 0;
            document.querySelectorAll('.quote-item').forEach((fila) => {
                const producto = fila.querySelector('[name$="[id_producto]"]');
                const cantidad = Number(fila.querySelector('[name$="[cantidad]"]')?.value || 0);
                const precio = Number(fila.querySelector('[name$="[precio_unitario]"]')?.value || 0);
                const descuento = Number(fila.querySelector('[name$="[porcentaje_descuento]"]')?.value || 0);
                const base = cantidad * precio;
                subtotal += base - (base * descuento / 100);
                fila.querySelector('.linea-subtotal').textContent = formatear(base - (base * descuento / 100));
            });
            const iva = subtotal * (Number(document.getElementById('porcentaje_impuesto').value) / 100);
            document.getElementById('txt-subtotal').textContent = formatear(subtotal);
            document.getElementById('txt-iva').textContent = formatear(iva);
            document.getElementById('txt-total').textContent = formatear(subtotal + iva);
        }

        function agregarItem() {
            const index = itemIndex++;
            const fila = document.createElement('div');
            fila.className = 'quote-item';
            fila.innerHTML = `
                <select name="items[${index}][id_producto]" class="client-form-control" required>
                    <option value="">Seleccione un producto</option>
                    ${productos.map((producto) => `<option value="${producto.id_producto}" data-precio="${producto.precio_base}">${producto.nombre}</option>`).join('')}
                </select>
                <input name="items[${index}][cantidad]" type="number" min="0.01" step="0.01" value="1" class="client-form-control" required>
                <input name="items[${index}][precio_unitario]" type="number" min="0" step="0.01" value="0" class="client-form-control" required>
                <input name="items[${index}][porcentaje_descuento]" type="number" min="0" max="100" step="0.01" value="0" class="client-form-control">
                <strong class="linea-subtotal">$ 0</strong>
                <button type="button" class="btn-reset remover-item">Eliminar</button>`;
            contenedor.appendChild(fila);
            fila.querySelector('[name$="[id_producto]"]').addEventListener('change', (event) => {
                const precio = event.target.selectedOptions[0]?.dataset.precio || 0;
                fila.querySelector('[name$="[precio_unitario]"]').value = precio;
                recalcular();
            });
            fila.querySelectorAll('input').forEach((input) => input.addEventListener('input', recalcular));
            fila.querySelector('.remover-item').addEventListener('click', () => {
                fila.remove();
                recalcular();
            });
        }

        document.getElementById('btn-agregar-item').addEventListener('click', agregarItem);
        document.getElementById('porcentaje_impuesto').addEventListener('change', recalcular);
        agregarItem();
    </script>
</body>
</html>
