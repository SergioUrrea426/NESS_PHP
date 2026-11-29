<?php

namespace App\Exports\Comercial;

use App\Enums\Comercial\EtapaOportunidad;
use App\Exports\Concerns\ProtectsSpreadsheetText;
use App\Models\Comercial\Oportunidades;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OportunidadesExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    use ProtectsSpreadsheetText;

    public function __construct(private Builder $query) {}

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'Código',
            'Cliente',
            'Vendedor',
            'Etapa',
            'Origen',
            'Valor estimado',
            'Fecha de cierre estimada',
            'Fecha de cierre',
            'Motivo de pérdida',
            'Observaciones',
            'Fecha de creación',
        ];
    }

    /** @param Oportunidades $oportunidad */
    public function map($oportunidad): array
    {
        $cliente = $oportunidad->cliente;
        $nombreCliente = $cliente
            ? ($cliente->razon_social ?: trim(($cliente->nombres ?? '').' '.($cliente->apellidos ?? '')))
            : 'Sin cliente';
        $etapa = match ($oportunidad->etapa) {
            EtapaOportunidad::Prospeccion => 'Prospección',
            EtapaOportunidad::Calificacion => 'Calificación',
            EtapaOportunidad::Propuesta => 'Propuesta',
            EtapaOportunidad::Negociacion => 'Negociación',
            EtapaOportunidad::Ganada => 'Ganada',
            EtapaOportunidad::Perdida => 'Perdida',
        };

        return [
            'OPP-'.str_pad((string) $oportunidad->id_oportunidad, 6, '0', STR_PAD_LEFT),
            $this->protectFormula($nombreCliente),
            $this->protectFormula($oportunidad->vendedor?->nombres),
            $this->protectFormula($etapa),
            $this->protectFormula($oportunidad->origen),
            $oportunidad->valor_estimado,
            $oportunidad->fecha_cierre_estimada?->format('Y-m-d') ?? '',
            $oportunidad->fecha_cierre?->format('Y-m-d') ?? '',
            $this->protectFormula($oportunidad->motivo_perdida),
            $this->protectFormula($oportunidad->observaciones),
            $oportunidad->fecha_creacion?->format('Y-m-d H:i:s') ?? '',
        ];
    }
}
