<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach (['Comida', 'Panadería', 'Cafetería', 'Servicios', 'Comercio local'] as $name) {
            DB::table('catalo_tipos_negocio')->updateOrInsert(
                ['nombre' => $name],
                [
                    'fecha_actualizacion' => $now,
                    'estatus' => 'A',
                ],
            );
        }

        DB::table('auth_roles')->updateOrInsert(
            ['codigo' => 'PROVEEDOR'],
            [
                'nombre' => 'Proveedor',
                'descripcion' => 'Administra negocios, sucursales y pedidos.',
                'fecha_actualizacion' => $now,
                'estatus' => 'A',
            ],
        );

        DB::table('auth_roles')->updateOrInsert(
            ['codigo' => 'CLIENTE'],
            [
                'nombre' => 'Cliente',
                'descripcion' => 'Descubre negocios y realiza pedidos.',
                'fecha_actualizacion' => $now,
                'estatus' => 'A',
            ],
        );

        DB::table('auth_roles')->updateOrInsert(
            ['codigo' => 'ADMIN'],
            [
                'nombre' => 'Administrador',
                'descripcion' => 'Administra negocios, eventos y el tablón comunitario.',
                'fecha_actualizacion' => $now,
                'estatus' => 'A',
            ],
        );

        $this->call([
            AdminSeeder::class,
            RealisticBusinessSeeder::class,
        ]);
    }
}
