<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Corre o seeder de cada módulo activo (modules/<Modulo>/Database/Seeders/<Modulo>Seeder), pela ordem de config/modules.php.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('modules.enabled', []) as $module) {
            $seeder = "Modules\\{$module}\\Database\\Seeders\\{$module}Seeder";
            if (class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }
}
