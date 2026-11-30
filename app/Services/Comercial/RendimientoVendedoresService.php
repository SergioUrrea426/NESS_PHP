<?php

namespace App\Services\Comercial;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RendimientoVendedoresService
{
    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function historico(array $filtros = []): array
    {
        $consultaUsuarios = DB::table('seguridad.usuarios as usuarios')
            ->join('seguridad.roles as roles', 'roles.id_rol', '=', 'usuarios.id_rol');

        $opcionesVendedores = (clone $consultaUsuarios)
            ->orderBy('usuarios.nombres')
            ->orderBy('usuarios.id_usuario')
            ->get([
                'usuarios.id_usuario',
                'usuarios.nombres',
                'usuarios.username',
                'roles.codigo as rol',
            ]);

        $opcionesRoles = DB::table('seguridad.roles')
            ->orderBy('nombre')
            ->get(['codigo', 'nombre']);

        $consultaFiltrada = $this->aplicarFiltrosUsuarios(clone $consultaUsuarios, $filtros);
        $usuarios = $consultaFiltrada
            ->orderBy('usuarios.nombres')
            ->orderBy('usuarios.id_usuario')
            ->get([
                'usuarios.id_usuario',
                'usuarios.nombres',
                'usuarios.username',
                'usuarios.estado',
                'roles.codigo as rol',
            ]);

        $idsVendedores = $usuarios->pluck('id_usuario');

        $consultaVentas = DB::table('comercial.ventas')
            ->whereIn('id_vendedor', $idsVendedores);
        $this->aplicarFiltrosFecha($consultaVentas, $filtros);
        $ventas = $consultaVentas
            ->select('id_vendedor')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN estado IN ('CONFIRMADA', 'FACTURADA') THEN total ELSE 0 END), 0) AS ingresos"
            )
            ->selectRaw(
                "COUNT(CASE WHEN estado IN ('CONFIRMADA', 'FACTURADA') THEN 1 END) AS cantidad_ventas"
            )
            ->groupBy('id_vendedor')
            ->get()
            ->keyBy('id_vendedor');

        $consultaOportunidades = DB::table('comercial.oportunidades')
            ->whereIn('id_vendedor', $idsVendedores);
        $this->aplicarFiltrosFecha($consultaOportunidades, $filtros);
        $oportunidades = $consultaOportunidades
            ->select('id_vendedor')
            ->selectRaw("COUNT(CASE WHEN etapa = 'GANADA' THEN 1 END) AS ganadas")
            ->selectRaw("COUNT(CASE WHEN etapa = 'PERDIDA' THEN 1 END) AS perdidas")
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN etapa NOT IN ('GANADA', 'PERDIDA') THEN valor_estimado ELSE 0 END), 0) AS pipeline"
            )
            ->groupBy('id_vendedor')
            ->get()
            ->keyBy('id_vendedor');

        $consultaComisiones = DB::table('comercial.comisiones')
            ->whereIn('id_vendedor', $idsVendedores);
        $this->aplicarFiltrosFecha($consultaComisiones, $filtros);
        $comisiones = $consultaComisiones
            ->select('id_vendedor')
            ->selectRaw('COALESCE(SUM(valor_comision), 0) AS total')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN estado = 'PENDIENTE' THEN valor_comision ELSE 0 END), 0) AS pendientes"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN estado = 'PAGADA' THEN valor_comision ELSE 0 END), 0) AS pagadas"
            )
            ->groupBy('id_vendedor')
            ->get()
            ->keyBy('id_vendedor');

        $vendedores = $usuarios
            ->map(function (object $usuario) use ($ventas, $oportunidades, $comisiones): array {
                $id = $usuario->id_usuario;
                $ingresos = (float) ($this->valor($ventas, $id, 'ingresos') ?? 0);
                $cantidadVentas = (int) ($this->valor($ventas, $id, 'cantidad_ventas') ?? 0);
                $ganadas = (int) ($this->valor($oportunidades, $id, 'ganadas') ?? 0);
                $perdidas = (int) ($this->valor($oportunidades, $id, 'perdidas') ?? 0);
                $oportunidadesCerradas = $ganadas + $perdidas;

                return [
                    'id' => (int) $id,
                    'nombre' => trim((string) $usuario->nombres),
                    'username' => (string) $usuario->username,
                    'rol' => (string) $usuario->rol,
                    'estado' => strtoupper((string) $usuario->estado),
                    'ingresos' => $ingresos,
                    'ventas' => $cantidadVentas,
                    'ganadas' => $ganadas,
                    'perdidas' => $perdidas,
                    'conversion' => $oportunidadesCerradas > 0
                        ? round($ganadas / $oportunidadesCerradas * 100, 1)
                        : 0.0,
                    'pipeline' => (float) ($this->valor($oportunidades, $id, 'pipeline') ?? 0),
                    'comisiones' => (float) ($this->valor($comisiones, $id, 'total') ?? 0),
                    'comisiones_pendientes' => (float) ($this->valor($comisiones, $id, 'pendientes') ?? 0),
                    'comisiones_pagadas' => (float) ($this->valor($comisiones, $id, 'pagadas') ?? 0),
                ];
            })
            ->all();

        $ordenar = in_array($filtros['ordenar'] ?? null, [
            'ingresos',
            'ventas',
            'conversion',
            'pipeline',
            'comisiones',
        ], true) ? $filtros['ordenar'] : 'ingresos';
        $direccion = ($filtros['direccion'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        usort($vendedores, static function (array $a, array $b) use ($ordenar, $direccion): int {
            $comparacion = $a[$ordenar] <=> $b[$ordenar];
            if ($comparacion !== 0) {
                return $direccion === 'asc' ? $comparacion : -$comparacion;
            }

            return ($b['ingresos'] <=> $a['ingresos'])
                ?: ($b['ventas'] <=> $a['ventas'])
                ?: strcmp(mb_strtolower($a['nombre']), mb_strtolower($b['nombre']));
        });

        $ingresosTotales = array_sum(array_column($vendedores, 'ingresos'));
        $ventasTotales = array_sum(array_column($vendedores, 'ventas'));
        $ganadasTotales = array_sum(array_column($vendedores, 'ganadas'));
        $perdidasTotales = array_sum(array_column($vendedores, 'perdidas'));
        $oportunidadesCerradas = $ganadasTotales + $perdidasTotales;

        $ingresosPorVendedor = collect($vendedores)
            ->sortByDesc('ingresos')
            ->take(8)
            ->values()
            ->all();
        $ingresoMaximo = max(array_column($ingresosPorVendedor, 'ingresos') ?: [0]);
        $ingresosPorVendedor = array_map(
            static fn (array $vendedor): array => [
                'nombre' => $vendedor['nombre'] ?: $vendedor['username'],
                'ingresos' => $vendedor['ingresos'],
                'porcentaje' => $ingresoMaximo > 0
                    ? round($vendedor['ingresos'] / $ingresoMaximo * 100, 1)
                    : 0,
            ],
            $ingresosPorVendedor,
        );

        $consultaPipeline = DB::table('comercial.oportunidades')
            ->whereIn('id_vendedor', $idsVendedores)
            ->whereNotIn('etapa', ['GANADA', 'PERDIDA']);
        $this->aplicarFiltrosFecha($consultaPipeline, $filtros);
        $pipelinePorEtapa = $consultaPipeline
            ->select('etapa')
            ->selectRaw('COUNT(*) AS cantidad')
            ->selectRaw('COALESCE(SUM(valor_estimado), 0) AS valor')
            ->groupBy('etapa')
            ->get()
            ->keyBy('etapa');

        $etapasAbiertas = [
            'PROSPECCION' => 'Prospección',
            'CALIFICACION' => 'Calificación',
            'PROPUESTA' => 'Propuesta',
            'NEGOCIACION' => 'Negociación',
        ];
        $pipelinePorEtapa = collect($etapasAbiertas)
            ->map(static function (string $nombre, string $etapa) use ($pipelinePorEtapa): array {
                $datos = $pipelinePorEtapa->get($etapa);

                return [
                    'nombre' => $nombre,
                    'cantidad' => (int) ($datos->cantidad ?? 0),
                    'valor' => (float) ($datos->valor ?? 0),
                ];
            })
            ->values()
            ->all();
        $pipelineMaximo = max(array_column($pipelinePorEtapa, 'valor') ?: [0]);
        $pipelinePorEtapa = array_map(
            static fn (array $etapa): array => [
                ...$etapa,
                'porcentaje' => $pipelineMaximo > 0
                    ? round($etapa['valor'] / $pipelineMaximo * 100, 1)
                    : 0,
            ],
            $pipelinePorEtapa,
        );

        return [
            'metricas' => [
                'ingresos' => $ingresosTotales,
                'ventas' => $ventasTotales,
                'conversion' => $oportunidadesCerradas > 0
                    ? round($ganadasTotales / $oportunidadesCerradas * 100, 1)
                    : 0.0,
                'pipeline' => array_sum(array_column($vendedores, 'pipeline')),
                'comisiones' => array_sum(array_column($vendedores, 'comisiones')),
                'vendedores' => count($vendedores),
            ],
            'vendedores' => $vendedores,
            'opciones_vendedores' => $opcionesVendedores,
            'opciones_roles' => $opcionesRoles,
            'filtros' => [
                'buscar' => $filtros['buscar'] ?? '',
                'vendedor' => $filtros['vendedor'] ?? '',
                'rol' => $filtros['rol'] ?? '',
                'estado_usuario' => $filtros['estado_usuario'] ?? '',
                'desde' => $filtros['desde'] ?? '',
                'hasta' => $filtros['hasta'] ?? '',
                'ordenar' => $ordenar,
                'direccion' => $direccion,
            ],
            'graficas' => [
                'ingresos_por_vendedor' => $ingresosPorVendedor,
                'pipeline_por_etapa' => $pipelinePorEtapa,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function aplicarFiltrosUsuarios(Builder $consulta, array $filtros): Builder
    {
        if (! empty($filtros['vendedor'])) {
            $consulta->where('usuarios.id_usuario', (int) $filtros['vendedor']);
        }

        if (! empty($filtros['rol'])) {
            $consulta->where('roles.codigo', $filtros['rol']);
        }

        if (! empty($filtros['estado_usuario'])) {
            $consulta->where('usuarios.estado', $filtros['estado_usuario']);
        }

        if (! empty($filtros['buscar'])) {
            $termino = '%'.mb_strtolower(trim((string) $filtros['buscar'])).'%';
            $consulta->where(function (Builder $consulta) use ($termino): void {
                $consulta->whereRaw('LOWER(usuarios.nombres) LIKE ?', [$termino])
                    ->orWhereRaw('LOWER(usuarios.username) LIKE ?', [$termino]);
            });
        }

        return $consulta;
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function aplicarFiltrosFecha(Builder $consulta, array $filtros): void
    {
        if (! empty($filtros['desde'])) {
            $consulta->whereDate('fecha_creacion', '>=', $filtros['desde']);
        }

        if (! empty($filtros['hasta'])) {
            $consulta->whereDate('fecha_creacion', '<=', $filtros['hasta']);
        }
    }

    private function valor(Collection $metricas, int|string $idVendedor, string $campo): mixed
    {
        $metrica = $metricas->get($idVendedor);

        return $metrica?->{$campo};
    }
}
