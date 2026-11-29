<?php

namespace App\Exports\Comercial;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ClientesExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(private Builder $query) {}

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'ID', 'Tipo persona', 'Documento', 'Nombre / Razón social',
            'Correo', 'Teléfono', 'Dirección', 'Etapa', 'Fecha registro',
        ];
    }

    public function map($cliente): array
    {
        $etapa = $cliente->etapa_cliente;

        return [
            $cliente->id_cliente,
            $cliente->tipo_persona,
            $cliente->numero_documento,
            $cliente->tipo_persona === 'NATURAL'
                ? trim($cliente->nombres.' '.$cliente->apellidos)
                : $cliente->razon_social,
            $cliente->correo,
            $cliente->telefono,
            $cliente->direccion,
            $etapa instanceof \BackedEnum ? $etapa->value : $etapa,
            $cliente->fecha_creacion->format('Y-m-d H:i'),
        ];
    }
}
