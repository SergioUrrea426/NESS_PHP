<?php

namespace App\Exports\Comercial;

use App\Exports\Concerns\ProtectsSpreadsheetText;
use App\Models\Comercial\Productos;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ProductosExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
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
            'ID',
            'SKU',
            'Nombre',
            'Descripción',
            'Categoría',
            'Marca',
            'Unidad de medida',
            'Naturaleza',
            'Precio base',
            'Estado',
            'Fecha de creación',
        ];
    }

    /** @param Productos $producto */
    public function map($producto): array
    {
        return [
            $producto->id_producto,
            $this->protectFormula($producto->sku),
            $this->protectFormula($producto->nombre),
            $this->protectFormula($producto->descripcion),
            $this->protectFormula($producto->categoria_nombre),
            $this->protectFormula($producto->marca_nombre),
            $this->protectFormula($producto->unidad_nombre),
            $this->protectFormula($producto->naturaleza?->value),
            $producto->precio_base,
            $producto->estado ? 'Activo' : 'Inactivo',
            $producto->fecha_creacion?->format('Y-m-d H:i:s') ?? '',
        ];
    }
}
