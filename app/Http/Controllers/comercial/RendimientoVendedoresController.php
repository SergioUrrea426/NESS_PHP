<?php

namespace App\Http\Controllers\comercial;

use App\Http\Controllers\Controller;
use App\Exports\Comercial\RendimientoVendedoresExport;
use App\Services\Comercial\RendimientoVendedoresService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\View\View;

class RendimientoVendedoresController extends Controller
{
    public function index(Request $request, RendimientoVendedoresService $rendimientoVendedores): View
    {
        return view(
            'comercial.rendimiento-vendedores',
            $rendimientoVendedores->historico($this->validarFiltros($request)),
        );
    }

    public function exportar(
        Request $request,
        RendimientoVendedoresService $rendimientoVendedores,
    ): BinaryFileResponse {
        $datos = $rendimientoVendedores->historico($this->validarFiltros($request));

        return Excel::download(
            new RendimientoVendedoresExport($datos['vendedores']),
            'rendimiento_vendedores_'.now()->format('Ymd_His').'.xlsx',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validarFiltros(Request $request): array
    {
        return $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'vendedor' => ['nullable', 'integer', 'min:1'],
            'rol' => ['nullable', 'string', 'max:20'],
            'estado_usuario' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'ordenar' => [
                'nullable',
                Rule::in(['ingresos', 'ventas', 'conversion', 'pipeline', 'comisiones']),
            ],
            'direccion' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
    }
}
