<?php

namespace App\Enums;

enum Permission: string
{
    case ManageAssets = 'manage-assets';
    case RetireAssets = 'retire-assets';
    case ManageCatalogs = 'manage-catalogs';
    case CloseCounts = 'close-counts';
    case ManageUsers = 'manage-users';
}
