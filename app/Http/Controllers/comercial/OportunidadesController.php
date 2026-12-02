<?php

namespace App\Http\Controllers\comercial;

use App\Enums\Comercial\EtapaOportunidad;
use App\Exports\Comercial\OportunidadesExport;
use App\Http\Controllers\Controller;
use App\Models\Comercial\Clientes;
use App\Models\Comercial\Oportunidades;
use App\Models\Seguridad\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OportunidadesController extends Controller
{
    public function create(): View
    {
        return view('comercial.NuevaOportunidad', $this->opcionesFormulario() + [
            'oportunidad' => null,
        ]);
    }

    public function edit(Oportunidades $oportunidad): View
    {
        return view(
            'comercial.NuevaOportunidad',
            $this->opcionesFormulario($oportunidad) + compact('oportunidad'),
        );
    }

    /**
     * @return array{
     *     clientes: Collection<int, Clientes>,
     *     vendedores: Collection<int, Usuario>
     * }
     */
    private function opcionesFormulario(?Oportunidades $oportunidad = null): array
    {
        $clientes = Clientes::query()
            ->orderBy('id_cliente')
            ->get(['id_cliente', 'nombres', 'apellidos', 'razon_social']);
        $vendedoresQuery = Usuario::query()->where('estado', 'ACTIVO');

        if ($oportunidad !== null) {
            $vendedoresQuery->orWhere('id_usuario', $oportunidad->id_vendedor);
        }

        $vendedores = $vendedoresQuery
            ->orderBy('nombres')
            ->get(['id_usuario', 'nombres']);

        return compact('clientes', 'vendedores');
    }

    public function index(): View
    {
        $etapas = Oportunidades::query()
            ->select('etapa', DB::raw('COUNT(*) AS cantidad'))
            ->groupBy('etapa')
            ->pluck('cantidad', 'etapa')
            ->all();

        $resumen = array_replace(
            array_fill_keys(
                array_map(
                    static fn (EtapaOportunidad $etapa): string => $etapa->value,
                    EtapaOportunidad::cases(),
                ),
                0,
            ),
            $etapas,
        );

        $oportunidades = $this->consultaOrdenada()
            ->paginate(15);

        return view('comercial.Oportunidad', compact('oportunidades', 'resumen'));
    }

    public function exportar(): BinaryFileResponse
    {
        return Excel::download(
            new OportunidadesExport($this->consultaOrdenada()),
            'oportunidades_'.now()->format('Ymd_His').'.xlsx',
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validarDatosOportunidad($request);

        Oportunidades::query()->create($datos);

        return redirect()
            ->route('comercial.oportunidades.index')
            ->with('status', 'Oportunidad registrada correctamente.');
    }

    public function update(Request $request, Oportunidades $oportunidad): RedirectResponse
    {
        $datos = $this->validarDatosOportunidad($request, $oportunidad);
        $etapaFinal = in_array($datos['etapa'], [
            EtapaOportunidad::Ganada->value,
            EtapaOportunidad::Perdida->value,
        ], true);
        $esPerdida = $datos['etapa'] === EtapaOportunidad::Perdida->value;

        $datos['fecha_cierre'] = $etapaFinal ? ($datos['fecha_cierre'] ?? null) : null;
        $datos['motivo_perdida'] = $esPerdida ? ($datos['motivo_perdida'] ?? null) : null;

        $oportunidad->update($datos);

        return redirect()
            ->route('comercial.oportunidades.index')
            ->with('status', 'Oportunidad actualizada correctamente.');
    }

    private function validarDatosOportunidad(Request $request, ?Oportunidades $oportunidad = null): array
    {
        $connection = DB::getDefaultConnection();
        $fechaCierreEstimada = ['nullable', 'date'];

        if ($oportunidad === null) {
            $fechaCierreEstimada[] = 'after_or_equal:today';
        }

        $vendedorActivo = Rule::exists($connection.'.seguridad.usuarios', 'id_usuario')
            ->where(function (QueryBuilder $query) use ($oportunidad): void {
                $query->where('estado', 'ACTIVO');

                if ($oportunidad !== null) {
                    $query->orWhere('id_usuario', $oportunidad->id_vendedor);
                }
            });

        return $request->validate([
            'id_cliente' => [
                'required',
                'integer',
                Rule::exists($connection.'.comercial.clientes', 'id_cliente'),
            ],
            'id_vendedor' => ['required', 'integer', $vendedorActivo],
            'etapa' => ['required', Rule::enum(EtapaOportunidad::class)],
            'origen' => ['nullable', 'string', 'max:20'],
            'valor_estimado' => ['required', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'fecha_cierre_estimada' => $fechaCierreEstimada,
            'fecha_cierre' => [
                Rule::requiredIf(in_array($request->input('etapa'), [
                    EtapaOportunidad::Ganada->value,
                    EtapaOportunidad::Perdida->value,
                ], true)),
                'nullable',
                'date',
            ],
            'motivo_perdida' => [
                Rule::requiredIf($request->input('etapa') === EtapaOportunidad::Perdida->value),
                'nullable',
                'string',
                'max:150',
            ],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function consultaOrdenada(): Builder
    {
        return Oportunidades::query()
            ->with(['cliente', 'vendedor'])
            ->orderByDesc('fecha_creacion');
    }
}
