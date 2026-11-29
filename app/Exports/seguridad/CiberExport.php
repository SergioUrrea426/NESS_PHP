<?php

namespace App\Exports\seguridad;

use App\Models\Seguridad\BitacoraEvento;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CiberExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(private Builder $query) {}

    public function query(): Builder
    {
        return $this->query->with('usuario');
    }

    public function headings(): array
    {
        return [
            'ID evento',
            'Fecha del evento',
            'Tipo de evento',
            'ID usuario',
            'Usuario',
            'Módulo',
            'Entidad',
            'ID entidad',
            'Acción',
            'Severidad',
            'Estado anterior',
            'Estado nuevo',
            'Dirección IP',
            'Agente de usuario',
            'Hash de integridad',
            'Sesión',
            'Observaciones',
        ];
    }

    /**
     * @param  BitacoraEvento  $evento
     * @return array<int, int|string|null>
     */
    public function map($evento): array
    {
        return [
            $evento->id_evento,
            $evento->fecha_evento?->format('Y-m-d H:i:s') ?? '',
            $this->textoSeguro($evento->tipo_evento),
            $evento->id_usuario,
            $this->textoSeguro($evento->usuario?->username ?? 'Sistema'),
            $this->textoSeguro($evento->modulo),
            $this->textoSeguro($evento->entidad),
            $evento->id_entidad,
            $this->textoSeguro($evento->accion),
            $this->textoSeguro($evento->severidad),
            $this->textoSeguro($evento->estado_anterior),
            $this->textoSeguro($evento->estado_nuevo),
            $this->textoSeguro($evento->direccion_ip),
            $this->textoSeguro($evento->user_agent),
            $this->textoSeguro($evento->hash_integridad),
            $this->textoSeguro($evento->sesion),
            $this->textoSeguro($evento->observaciones),
        ];
    }

    private function textoSeguro(?string $valor): string
    {
        if ($valor === null) {
            return '';
        }

        return preg_match('/^[=+\-@\t\r]/', $valor) === 1
            ? "'".$valor
            : $valor;
    }
}
