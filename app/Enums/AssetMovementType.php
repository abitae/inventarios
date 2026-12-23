<?php

namespace App\Enums;

enum AssetMovementType: string
{
    case Alta = 'alta';
    case Asignacion = 'asignacion';
    case Traslado = 'traslado';
    case CambioEstado = 'cambio_estado';
    case Baja = 'baja';

    public function label(): string
    {
        return match ($this) {
            self::Alta => 'Alta',
            self::Asignacion => 'Asignación',
            self::Traslado => 'Traslado',
            self::CambioEstado => 'Cambio de estado',
            self::Baja => 'Baja',
        };
    }
}
