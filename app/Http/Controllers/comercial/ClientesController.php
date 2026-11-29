<?php

namespace App\Http\Controllers\comercial;

use App\Enums\Comercial\EtapaCliente;
use App\Exports\Comercial\ClientesExport;
use App\Http\Controllers\Controller;
use App\Models\Comercial\Clientes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ClientesController extends Controller
{
    public function index(Request $request): View
    {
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

    public function create(): View
    {
        $tiposDocumento = DB::table('seguridad.catalogos_generales')
            ->where('tipo_catalogo', 'TIPO_DOCUMENTO')
            ->where('estado', true)
            ->orderBy('nombre')
            ->get(['id_catalogo', 'codigo', 'nombre']);

        $ubicaciones = DB::table('seguridad.catalogos_generales as ciudad')
            ->leftJoin(
                'seguridad.catalogos_generales as departamento',
                'departamento.id_catalogo',
                '=',
                'ciudad.id_padre',
            )
            ->where('ciudad.tipo_catalogo', 'CIUDAD')
            ->where('ciudad.estado', true)
            ->orderBy('departamento.nombre')
            ->orderBy('ciudad.nombre')
            ->get([
                'ciudad.id_catalogo',
                'ciudad.nombre',
                'departamento.nombre as departamento',
            ]);

        return view('comercial.clientes.create', compact('tiposDocumento', 'ubicaciones'));
    }

    public function store(Request $request): RedirectResponse
    {
        $connection = DB::getDefaultConnection();

        $datos = $request->validate([
            'tipo_persona' => ['required', 'in:NATURAL,JURIDICA'],
            'id_tipo_documento' => [
                'required',
                'integer',
                Rule::exists($connection.'.seguridad.catalogos_generales', 'id_catalogo')
                    ->where('tipo_catalogo', 'TIPO_DOCUMENTO')
                    ->where('estado', true),
            ],
            'numero_documento' => [
                'required',
                'string',
                'max:20',
                Rule::unique($connection.'.comercial.clientes', 'numero_documento')
                    ->where('id_tipo_documento', $request->input('id_tipo_documento')),
            ],
            'digito_verificacion' => ['nullable', 'string', 'size:1'],
            'nombres' => ['nullable', 'required_if:tipo_persona,NATURAL', 'string', 'max:150'],
            'apellidos' => ['nullable', 'required_if:tipo_persona,NATURAL', 'string', 'max:150'],
            'razon_social' => ['nullable', 'required_if:tipo_persona,JURIDICA', 'string', 'max:200'],
            'correo' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique($connection.'.comercial.clientes', 'correo'),
            ],
            'telefono' => ['nullable', 'string', 'max:20'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'id_ubicacion' => [
                'nullable',
                'integer',
                Rule::exists($connection.'.seguridad.catalogos_generales', 'id_catalogo')
                    ->where('tipo_catalogo', 'CIUDAD')
                    ->where('estado', true),
            ],
            'acepta_habeas_data' => ['sometimes', 'boolean'],
        ]);

        $esPersonaNatural = $datos['tipo_persona'] === 'NATURAL';
        $aceptaHabeasData = $request->boolean('acepta_habeas_data');

        Clientes::create([
            'tipo_persona' => $datos['tipo_persona'],
            'id_tipo_documento' => $datos['id_tipo_documento'],
            'numero_documento' => trim($datos['numero_documento']),
            'digito_verificacion' => $datos['digito_verificacion'] ?? null,
            'nombres' => $esPersonaNatural ? trim($datos['nombres']) : null,
            'apellidos' => $esPersonaNatural ? trim($datos['apellidos']) : null,
            'razon_social' => $esPersonaNatural ? null : trim($datos['razon_social']),
            'correo' => mb_strtolower(trim($datos['correo'])),
            'telefono' => isset($datos['telefono']) ? trim($datos['telefono']) : null,
            'direccion' => isset($datos['direccion']) ? trim($datos['direccion']) : null,
            'id_ubicacion' => $datos['id_ubicacion'] ?? null,
            'acepta_habeas_data' => $aceptaHabeasData,
            'fecha_aceptacion_habeas_data' => $aceptaHabeasData ? now() : null,
            'etapa_cliente' => EtapaCliente::Prospecto,
        ]);

        return redirect()
            ->route('comercial.clientes.index')
            ->with('status', 'Cliente registrado correctamente.');
    }

    private function validarFiltros(Request $request): array
    {
        return $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'tipo_persona' => ['nullable', 'in:NATURAL,JURIDICA'],
            'etapa_cliente' => ['nullable', 'in:PROSPECTO,NUEVO,ACTIVO,FIEL,EN_RIESGO,INACTIVO'],
        ]);
    }

    private function consultaFiltrada(array $filtros): Builder
    {
        $query = Clientes::query();

        if (! empty($filtros['buscar'])) {
            $termino = '%'.mb_strtolower(trim($filtros['buscar'])).'%';

            $query->where(function ($q) use ($termino): void {
                $q->whereRaw('LOWER(numero_documento) LIKE ?', [$termino])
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

        return $query;
    }

    public function exportar(Request $request)
    {
        $filtros = $this->validarFiltros($request);

        $query = $this->consultaFiltrada($filtros)->orderByDesc('id_cliente');

        return Excel::download(
            new ClientesExport($query),
            'clientes_'.now()->format('Ymd_His').'.xlsx'
        );
    }
}
