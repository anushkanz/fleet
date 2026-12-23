<?php

namespace Database\Seeders;

use App\Modules\Access\Services\PermissionCatalogueSync;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionCatalogueSync::class)->sync();
    }
}
