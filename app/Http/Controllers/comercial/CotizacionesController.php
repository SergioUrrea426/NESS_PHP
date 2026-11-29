<?php

namespace App\Http\Controllers\comercial;

use App\Enums\Comercial\EstadoVenta;
use App\Http\Controllers\Controller;
use App\Models\Comercial\Ventas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CotizacionesController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'in:COTIZACION,CONFIRMADA,FACTURADA,ANULADA'],
        ]);

        $query = Ventas::query()
            ->with(['cliente', 'vendedor'])
            ->orderByDesc('fecha_creacion');

        if (! empty($filtros['buscar'])) {
            $termino = '%'.mb_strtolower(trim($filtros['buscar'])).'%';

            $query->where(function ($query) use ($termino): void {
                $query->whereRaw('LOWER(CAST(id_venta AS TEXT)) LIKE ?', [$termino])
                    ->orWhereHas('cliente', function ($clienteQuery) use ($termino): void {
                        $clienteQuery->whereRaw('LOWER(nombres) LIKE ?', [$termino])
                            ->orWhereRaw('LOWER(apellidos) LIKE ?', [$termino])
                            ->orWhereRaw('LOWER(razon_social) LIKE ?', [$termino]);
                    })
                    ->orWhereHas('vendedor', function ($vendedorQuery) use ($termino): void {
                        $vendedorQuery->whereRaw('LOWER(nombres) LIKE ?', [$termino]);
                    });
            });
        }

        if (! empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }

        $cotizaciones = $query->paginate(15)->withQueryString();

        $resumen = Ventas::query()
            ->select('estado')
            ->selectRaw('COUNT(*) AS cantidad')
            ->selectRaw('COALESCE(SUM(total), 0) AS monto')
            ->groupBy('estado')
            ->get()
            ->keyBy(static fn (Ventas $venta): string => $venta->estado->value);

        $totalCotizado = (float) ($resumen[EstadoVenta::Cotizacion->value]->monto ?? 0);
        $aprobadas = (int) ($resumen[EstadoVenta::Confirmada->value]->cantidad ?? 0);
        $cotizacionesActivas = (int) ($resumen[EstadoVenta::Cotizacion->value]->cantidad ?? 0);
        $conversion = $cotizacionesActivas + $aprobadas > 0
            ? round($aprobadas / ($cotizacionesActivas + $aprobadas) * 100)
            : 0;

        return view('comercial.Cotizaciones', compact(
            'cotizaciones',
            'totalCotizado',
            'aprobadas',
            'conversion',
            'filtros',
        ));
    }
}
