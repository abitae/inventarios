<?php

namespace App\Enums;

enum AssetStatus: string
{
    case Disponible = 'disponible';
    case Asignado = 'asignado';
    case EnReparacion = 'en_reparacion';
    case DadoDeBaja = 'dado_de_baja';

    public function label(): string
    {
        return match ($this) {
            self::Disponible => 'Disponible',
            self::Asignado => 'Asignado',
            self::EnReparacion => 'En reparación',
            self::DadoDeBaja => 'Dado de baja',
        };
    }
}
