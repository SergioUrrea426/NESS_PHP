<?php

namespace App\Http\Controllers\comercial;

use App\Enums\Comercial\EtapaOportunidad;
use App\Http\Controllers\Controller;
use App\Models\Comercial\Oportunidades;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OportunidadesController extends Controller
{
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

        $oportunidades = Oportunidades::query()
            ->with(['cliente', 'vendedor'])
            ->orderByDesc('fecha_creacion')
            ->paginate(15);

        return view('comercial.Oportunidad', compact('oportunidades', 'resumen'));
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
            'etapa' => ['required', Rule::enum(EtapaOportunidad::class)],
            'origen' => ['nullable', 'string', 'max:20'],
            'valor_estimado' => ['required', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'fecha_cierre_estimada' => ['nullable', 'date', 'after_or_equal:today'],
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

        Oportunidades::query()->create($datos);

        return redirect()
            ->route('comercial.oportunidades.index')
            ->with('status', 'Oportunidad registrada correctamente.');
    }
}
