<?php

namespace App\Exports\Comercial;

use App\Enums\Comercial\EstadoVenta;
use App\Exports\Concerns\ProtectsSpreadsheetText;
use App\Models\Comercial\Ventas;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CotizacionesExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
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
            'Estado',
            'Fecha de emisión',
            'Fecha de vencimiento',
            'Subtotal',
            'Descuento',
            'Impuestos',
            'Total',
            'Prefijo de factura',
            'Número de factura',
            'Fecha de factura',
            'CUFE',
            'Observaciones',
        ];
    }

    /** @param Ventas $venta */
    public function map($venta): array
    {
        $cliente = $venta->cliente;
        $nombreCliente = $cliente
            ? ($cliente->razon_social ?: trim(($cliente->nombres ?? '').' '.($cliente->apellidos ?? '')))
            : 'Sin cliente';
        $estado = match ($venta->estado) {
            EstadoVenta::Cotizacion => 'Cotización',
            EstadoVenta::Confirmada => 'Confirmada',
            EstadoVenta::Facturada => 'Facturada',
            EstadoVenta::Anulada => 'Anulada',
        };

        return [
            'COT-'.str_pad((string) $venta->id_venta, 6, '0', STR_PAD_LEFT),
            $this->protectFormula($nombreCliente),
            $this->protectFormula($venta->vendedor?->nombres),
            $this->protectFormula($estado),
            $venta->fecha_creacion?->format('Y-m-d H:i:s') ?? '',
            $venta->fecha_vencimiento?->format('Y-m-d H:i:s') ?? '',
            $venta->subtotal,
            $venta->descuento_total,
            $venta->impuesto_total,
            $venta->total,
            $this->protectFormula($venta->prefijo),
            $venta->numero_factura,
            $venta->fecha_factura?->format('Y-m-d H:i:s') ?? '',
            $this->protectFormula($venta->cufe),
            $this->protectFormula($venta->observaciones),
        ];
    }
}
