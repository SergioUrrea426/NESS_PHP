<?php

namespace App\Http\Controllers\comercial;

use App\Enums\Comercial\EstadoVenta;
use App\Http\Controllers\Controller;
use App\Models\Comercial\Clientes;
use App\Models\Comercial\Productos;
use App\Models\Comercial\Ventas;
use App\Models\Seguridad\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NuevaCotizacionController extends Controller
{
    public function create(): View
    {
        $clientes = Clientes::query()
            ->orderBy('id_cliente')
            ->get(['id_cliente', 'nombres', 'apellidos', 'razon_social']);
        $vendedores = Usuario::query()
            ->where('estado', 'ACTIVO')
            ->orderBy('nombres')
            ->get(['id_usuario', 'nombres']);
        $productos = Productos::query()
            ->where('estado', true)
            ->orderBy('nombre')
            ->get(['id_producto', 'nombre', 'precio_base']);

        return view('comercial.NuevaCotizacion', compact('clientes', 'vendedores', 'productos'));
    }

    public function store(Request $request): RedirectResponse
    {
        $connection = DB::getDefaultConnection();

        $datos = $request->validate([
            'id_cliente' => [
                'required',
                'integer',
                Rule::exists($connection.'.comercial.clientes', 'id_cliente'),
            ],
            'id_vendedor' => [
                'required',
                'integer',
                Rule::exists($connection.'.seguridad.usuarios', 'id_usuario')
                    ->where('estado', 'ACTIVO'),
            ],
            'id_oportunidad' => [
                'nullable',
                'integer',
                Rule::exists($connection.'.comercial.oportunidades', 'id_oportunidad')
                    ->where('id_cliente', $request->input('id_cliente')),
            ],
            'fecha_emision' => ['required', 'date', 'before_or_equal:today'],
            'fecha_vencimiento' => ['required', 'date', 'after_or_equal:fecha_emision'],
            'porcentaje_impuesto' => ['required', 'numeric', 'in:0,5,19'],
            'condiciones_pago' => ['nullable', 'string', 'max:20'],
            'observaciones' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_producto' => [
                'required',
                'integer',
                Rule::exists($connection.'.comercial.productos', 'id_producto')
                    ->where('estado', true),
            ],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'items.*.precio_unitario' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'items.*.porcentaje_descuento' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        DB::transaction(function () use ($datos): void {
            $porcentajeImpuesto = (float) $datos['porcentaje_impuesto'];
            $subtotal = 0.0;
            $descuentoTotal = 0.0;
            $impuestoTotal = 0.0;
            $detalles = [];

            foreach ($datos['items'] as $item) {
                $subtotalLinea = round((float) $item['cantidad'] * (float) $item['precio_unitario'], 2);
                $descuentoLinea = round(
                    $subtotalLinea * (float) ($item['porcentaje_descuento'] ?? 0) / 100,
                    2,
                );
                $baseGravable = $subtotalLinea - $descuentoLinea;
                $impuestoLinea = round($baseGravable * $porcentajeImpuesto / 100, 2);
                $totalLinea = $baseGravable + $impuestoLinea;

                $subtotal += $subtotalLinea;
                $descuentoTotal += $descuentoLinea;
                $impuestoTotal += $impuestoLinea;
                $detalles[] = [
                    'id_producto' => $item['id_producto'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'porcentaje_descuento' => $item['porcentaje_descuento'] ?? 0,
                    'porcentaje_impuesto' => $porcentajeImpuesto,
                    'total' => $totalLinea,
                ];
            }

            $venta = new Ventas([
                'id_cliente' => $datos['id_cliente'],
                'id_oportunidad' => $datos['id_oportunidad'] ?? null,
                'id_vendedor' => $datos['id_vendedor'],
                'estado' => EstadoVenta::Cotizacion,
                'fecha_vencimiento' => $datos['fecha_vencimiento'],
                'condiciones_pago' => $datos['condiciones_pago'] ?? null,
                'subtotal' => $subtotal,
                'descuento_total' => $descuentoTotal,
                'impuesto_total' => $impuestoTotal,
                'total' => $subtotal - $descuentoTotal + $impuestoTotal,
                'observaciones' => $datos['observaciones'] ?? null,
            ]);
            $venta->fecha_creacion = $datos['fecha_emision'];
            $venta->save();

            foreach ($detalles as $detalle) {
                $venta->detalles()->create($detalle);
            }
        });

        return redirect()
            ->route('comercial.cotizaciones.index')
            ->with('status', 'Cotización creada correctamente.');
    }
}
