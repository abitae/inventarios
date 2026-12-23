<?php

namespace App\Enums;

enum InventoryCountResult: string
{
    case Pendiente = 'pendiente';
    case Encontrado = 'encontrado';
    case FueraDeLugar = 'fuera_de_lugar';
    case Faltante = 'faltante';
}
