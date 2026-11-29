<?php

namespace App\Http\Controllers\comercial;

use App\Enums\Comercial\EstadoVenta;
use App\Exports\Comercial\CotizacionesExport;
use App\Http\Controllers\Controller;
use App\Models\Comercial\Ventas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CotizacionesController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $this->validarFiltros($request);
        $cotizaciones = $this->consultaFiltrada($filtros)
            ->paginate(15)
            ->withQueryString();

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
        $facturadas = (int) ($resumen[EstadoVenta::Facturada->value]->cantidad ?? 0);
        $conversion = $cotizacionesActivas + $aprobadas > 0
            ? round($aprobadas / ($cotizacionesActivas + $aprobadas) * 100)
            : 0;

        return view('comercial.Cotizaciones', compact(
            'cotizaciones',
            'totalCotizado',
            'aprobadas',
            'facturadas',
            'conversion',
            'filtros',
        ));
    }

    public function exportar(Request $request): BinaryFileResponse
    {
        $filtros = $this->validarFiltros($request);
        $query = $this->consultaFiltrada($filtros);

        return Excel::download(
            new CotizacionesExport($query),
            'cotizaciones_'.now()->format('Ymd_His').'.xlsx',
        );
    }

    public function cambiarEstado(Request $request, Ventas $venta): RedirectResponse
    {
        $connection = DB::getDefaultConnection();
        $prefijo = trim((string) $request->input('prefijo', ''));

        $datos = $request->validate([
            'estado' => ['required', Rule::enum(EstadoVenta::class)],
            'prefijo' => ['nullable', 'string', 'max:10'],
            'numero_factura' => [
                'required_if:estado,FACTURADA',
                'nullable',
                'integer',
                'min:1',
                'max:2147483647',
                Rule::unique($connection.'.comercial.ventas', 'numero_factura')
                    ->where('prefijo', $prefijo),
            ],
            'fecha_factura' => ['required_if:estado,FACTURADA', 'nullable', 'date'],
            'cufe' => ['nullable', 'string', 'max:100'],
        ]);
        $nuevoEstado = EstadoVenta::from($datos['estado']);

        return DB::transaction(function () use ($venta, $nuevoEstado, $datos): RedirectResponse {
            $venta = Ventas::query()
                ->lockForUpdate()
                ->findOrFail($venta->getKey());

            $estadosPermitidos = match ($venta->estado) {
                EstadoVenta::Cotizacion => [EstadoVenta::Confirmada, EstadoVenta::Anulada],
                EstadoVenta::Confirmada => [EstadoVenta::Facturada, EstadoVenta::Anulada],
                EstadoVenta::Facturada, EstadoVenta::Anulada => [],
            };

            if (! in_array($nuevoEstado, $estadosPermitidos, true)) {
                return back()->withErrors([
                    'estado' => 'No se puede cambiar la cotización desde '.$venta->estado->value.' a '.$nuevoEstado->value.'.',
                ]);
            }

            $venta->estado = $nuevoEstado;

            if ($nuevoEstado === EstadoVenta::Confirmada) {
                $venta->fecha_confirmacion = now();
            }

            if ($nuevoEstado === EstadoVenta::Facturada) {
                $venta->prefijo = trim((string) ($datos['prefijo'] ?? ''));
                $venta->numero_factura = $datos['numero_factura'];
                $venta->fecha_factura = $datos['fecha_factura'];
                $venta->cufe = $datos['cufe'] ?? null;
            }

            $venta->save();

            return redirect()
                ->route('comercial.cotizaciones.index')
                ->with('status', 'Estado de la cotización actualizado correctamente.');
        });
    }

    private function validarFiltros(Request $request): array
    {
        return $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'in:COTIZACION,CONFIRMADA,FACTURADA,ANULADA'],
        ]);
    }

    private function consultaFiltrada(array $filtros): Builder
    {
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

        return $query;
    }
}
