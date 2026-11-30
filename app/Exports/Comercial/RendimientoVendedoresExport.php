<?php

namespace App\Exports\Comercial;

use App\Exports\Concerns\ProtectsSpreadsheetText;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class RendimientoVendedoresExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    use ProtectsSpreadsheetText;

    /**
     * @param  array<int, array<string, mixed>>  $vendedores
     */
    public function __construct(private array $vendedores) {}

    public function collection(): Collection
    {
        return collect($this->vendedores)
            ->values()
            ->map(fn (array $vendedor, int $indice): array => [
                $indice + 1,
                $this->protectFormula($vendedor['nombre']),
                $this->protectFormula($vendedor['username']),
                $this->protectFormula($vendedor['rol']),
                $this->protectFormula($vendedor['estado']),
                $vendedor['ventas'],
                $vendedor['ingresos'],
                $vendedor['ganadas'],
                $vendedor['perdidas'],
                $vendedor['conversion'],
                $vendedor['pipeline'],
                $vendedor['comisiones'],
                $vendedor['comisiones_pagadas'],
                $vendedor['comisiones_pendientes'],
            ]);
    }

    public function headings(): array
    {
        return [
            'Puesto',
            'Vendedor',
            'Usuario',
            'Rol',
            'Estado',
            'Ventas cerradas',
            'Ingresos confirmados/facturados',
            'Oportunidades ganadas',
            'Oportunidades perdidas',
            'Conversión (%)',
            'Pipeline abierto',
            'Comisiones totales',
            'Comisiones pagadas',
            'Comisiones pendientes',
        ];
    }
}
