<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrador = 'administrador';
    case Operador = 'operador';
    case Consulta = 'consulta';

    public function label(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador',
            self::Operador => 'Operador',
            self::Consulta => 'Consulta',
        };
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Administrador => Permission::cases(),
            self::Operador => [Permission::ManageAssets],
            self::Consulta => [],
        };
    }
}
