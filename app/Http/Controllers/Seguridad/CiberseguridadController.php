<?php

// app/Http/Controllers/Seguridad/CiberseguridadController.php

namespace App\Http\Controllers\Seguridad;

use App\Exports\seguridad\CiberExport;
use App\Http\Controllers\Controller;
use App\Models\Seguridad\BitacoraEvento;
use App\Models\Seguridad\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CiberseguridadController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $this->validarFiltros($request);
        $eventos = $this->consultaFiltrada($filtros)
            ->paginate(20)
            ->withQueryString();

        $usuariosRiesgo = Usuario::with('rol')
            ->where(function ($q) {
                $q->where('intentos_fallidos', '>', 0)
                    ->orWhereNotNull('bloqueo_hasta')
                    ->orWhere('estado', '<>', 'ACTIVO');
            })
            ->orderByDesc('intentos_fallidos')
            ->get();

        $kpis = [
            'eventos_hoy' => BitacoraEvento::whereDate('fecha_evento', now('America/Bogota')->toDateString())->count(),
            'alertas_altas' => BitacoraEvento::where('severidad', 'ALTA')->count(),
            'cuentas_bloqueadas' => Usuario::whereNotNull('bloqueo_hasta')
                ->where('bloqueo_hasta', '>', now('America/Bogota'))
                ->count(),
            'usuarios_con_2fa' => Usuario::where('activo_2fa', true)->count(),
        ];

        return view('seguridad.ciberseguridad.index', compact('eventos', 'usuariosRiesgo', 'kpis', 'filtros'));
    }

    public function exportar(Request $request): BinaryFileResponse
    {
        $filtros = $this->validarFiltros($request);
        $nombreArchivo = 'informe_ciberseguridad_'.now('America/Bogota')->format('Ymd_His').'.xlsx';

        return Excel::download(
            new CiberExport($this->consultaFiltrada($filtros)),
            $nombreArchivo,
        );
    }

    /**
     * @return array{tipo_evento?: string|null, severidad?: string|null, accion?: string|null, id_usuario?: int|null}
     *
     * @throws ValidationException
     */
    private function validarFiltros(Request $request): array
    {
        return $request->validate([
            'tipo_evento' => ['nullable', 'in:SEGURIDAD,TRANSACCION'],
            'severidad' => ['nullable', 'string', 'max:20'],
            'accion' => ['nullable', 'string', 'max:20'],
            'id_usuario' => ['nullable', 'integer'],
        ]);
    }

    /**
     * @param  array{tipo_evento?: string|null, severidad?: string|null, accion?: string|null, id_usuario?: int|null}  $filtros
     */
    private function consultaFiltrada(array $filtros): Builder
    {
        $query = BitacoraEvento::with('usuario')
            ->orderByDesc('id_evento');

        if (! empty($filtros['tipo_evento'])) {
            $query->where('tipo_evento', $filtros['tipo_evento']);
        }
        if (! empty($filtros['severidad'])) {
            $query->where('severidad', strtoupper($filtros['severidad']));
        }
        if (! empty($filtros['accion'])) {
            $termino = '%'.mb_strtolower(trim($filtros['accion'])).'%';
            $query->whereRaw('LOWER(accion) LIKE ?', [$termino]);
        }
        if (! empty($filtros['id_usuario'])) {
            $query->where('id_usuario', (int) $filtros['id_usuario']);
        }

        return $query;
    }
}
