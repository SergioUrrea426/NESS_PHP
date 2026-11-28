<?php

namespace App\Http\Controllers\comercial;

use App\Enums\Comercial\EtapaCliente;
use App\Http\Controllers\Controller;
use App\Models\Comercial\Clientes;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientesController extends Controller
{
    public function index(Request $request): View
    {
        $nuevoCliente = $request ->creat();




        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'tipo_persona' => ['nullable', 'in:NATURAL,JURIDICA'],
            'etapa_cliente' => ['nullable', 'in:PROSPECTO,NUEVO,ACTIVO,FIEL,EN_RIESGO,INACTIVO'],
        ]);

        $query = Clientes::query();

        if (! empty($filtros['buscar'])) {
            $termino = '%'.mb_strtolower(trim($filtros['buscar'])).'%';

            $query->where(function ($query) use ($termino): void {
                $query->whereRaw('LOWER(numero_documento) LIKE ?', [$termino])
                    ->orWhereRaw('LOWER(nombres) LIKE ?', [$termino])
                    ->orWhereRaw('LOWER(apellidos) LIKE ?', [$termino])
                    ->orWhereRaw('LOWER(razon_social) LIKE ?', [$termino])
                    ->orWhereRaw('LOWER(correo) LIKE ?', [$termino]);
            });
        }

        if (! empty($filtros['tipo_persona'])) {
            $query->where('tipo_persona', $filtros['tipo_persona']);
        }

        if (! empty($filtros['etapa_cliente'])) {
            $query->where('etapa_cliente', $filtros['etapa_cliente']);
        }

        $clientes = $query
            ->orderByDesc('id_cliente')
            ->paginate(15)
            ->withQueryString();

        $totalClientes = Clientes::count();
        $clientesActivos = Clientes::whereIn('etapa_cliente', [
            EtapaCliente::Activo->value,
            EtapaCliente::Fiel->value,
        ])->count();
        $prospectos = Clientes::whereIn('etapa_cliente', [
            EtapaCliente::Prospecto->value,
            EtapaCliente::Nuevo->value,
        ])->count();

        return view('comercial.Clientes', compact(
            'totalClientes',
            'clientesActivos',
            'prospectos',
            'clientes',
            'filtros',
        ));
    }
}
