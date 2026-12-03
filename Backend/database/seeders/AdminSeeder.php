<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $username = config('admin.username');
        $email = config('admin.email');
        $password = config('admin.password');
        $roleId = DB::table('auth_roles')
            ->where('codigo', 'ADMIN')
            ->where('estatus', 'A')
            ->value('id_rol');

        if (! $roleId) {
            throw new RuntimeException('El rol ADMIN no está configurado. Ejecuta DatabaseSeeder antes de AdminSeeder.');
        }

        if (! $username || ! $email) {
            throw new RuntimeException('Configura ADMIN_USERNAME y ADMIN_EMAIL para crear la cuenta administrativa.');
        }

        if (! $password) {
            throw new RuntimeException('ADMIN_PASSWORD no puede estar vacío.');
        }

        DB::transaction(function () use ($username, $email, $password, $roleId): void {
            $account = DB::table('auth_usuarios as usuarios')
                ->leftJoin('sistem_personas as personas', 'personas.id_persona', '=', 'usuarios.id_persona')
                ->where('usuarios.usuario', $username)
                ->orWhere('personas.correo', $email)
                ->first([
                    'usuarios.id_usuario',
                    'usuarios.id_persona',
                    'usuarios.usuario',
                    'personas.correo',
                ]);

            if ($account) {
                if (($account->usuario !== null && $account->usuario !== $username)
                    || ($account->correo !== null && $account->correo !== $email)) {
                    throw new RuntimeException('ADMIN_USERNAME o ADMIN_EMAIL ya pertenecen a otra cuenta.');
                }

                $userId = $account->id_usuario;

                DB::table('auth_usuarios')
                    ->where('id_usuario', $userId)
                    ->update([
                        'usuario' => $username,
                        'contrasena' => Hash::make($password),
                        'verificado' => true,
                        'estatus' => 'A',
                    ]);
                DB::table('sistem_personas')
                    ->where('id_persona', $account->id_persona)
                    ->update([
                        'correo' => $email,
                        'estatus' => 'A',
                    ]);
            } else {
                $personId = DB::table('sistem_personas')->insertGetId([
                    'nombre' => 'Administrador',
                    'correo' => $email,
                    'fecha_creacion' => now(),
                    'estatus' => 'A',
                ], 'id_persona');

                $userId = DB::table('auth_usuarios')->insertGetId([
                    'id_persona' => $personId,
                    'usuario' => $username,
                    'contrasena' => Hash::make($password),
                    'verificado' => true,
                    'fecha_creacion' => now(),
                    'estatus' => 'A',
                ], 'id_usuario');
            }

            DB::table('auth_usuario_roles')->insertOrIgnore([
                'id_usuario' => $userId,
                'id_rol' => $roleId,
            ]);
        });
    }
}
