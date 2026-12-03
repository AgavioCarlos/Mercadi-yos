<?php

use Database\Seeders\AdminSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

function createAdminManagementTables(): void
{
    Schema::create('sistem_personas', function (Blueprint $table): void {
        $table->bigIncrements('id_persona');
        $table->string('nombre');
        $table->string('correo')->nullable()->unique();
        $table->timestamp('fecha_creacion')->nullable();
        $table->char('estatus', 1)->default('A');
    });

    Schema::create('auth_usuarios', function (Blueprint $table): void {
        $table->bigIncrements('id_usuario');
        $table->unsignedBigInteger('id_persona')->unique();
        $table->string('usuario')->nullable()->unique();
        $table->string('contrasena');
        $table->boolean('verificado')->default(false);
        $table->timestamp('fecha_creacion')->nullable();
        $table->char('estatus', 1)->default('A');
    });

    Schema::create('auth_roles', function (Blueprint $table): void {
        $table->bigIncrements('id_rol');
        $table->string('codigo')->unique();
        $table->string('nombre');
        $table->text('descripcion')->nullable();
        $table->timestamp('fecha_actualizacion')->nullable();
        $table->char('estatus', 1)->default('A');
    });

    Schema::create('auth_usuario_roles', function (Blueprint $table): void {
        $table->bigIncrements('id_usuario_roles');
        $table->unsignedBigInteger('id_usuario');
        $table->unsignedBigInteger('id_rol');
        $table->unique(['id_usuario', 'id_rol']);
    });

    Schema::create('catalo_tipos_negocio', function (Blueprint $table): void {
        $table->bigIncrements('id_tipo_negocio');
        $table->string('nombre');
    });

    Schema::create('sistem_negocios', function (Blueprint $table): void {
        $table->bigIncrements('id_negocio');
        $table->string('nombre');
        $table->unsignedBigInteger('id_tipo_negocio');
        $table->string('slug')->unique();
        $table->char('estatus', 1)->default('A');
        $table->timestamp('fecha_creacion')->nullable();
    });
}

function createManagementUser(string $roleCode): int
{
    $roleId = DB::table('auth_roles')->insertGetId([
        'codigo' => $roleCode,
        'nombre' => $roleCode,
        'estatus' => 'A',
    ], 'id_rol');
    $personId = DB::table('sistem_personas')->insertGetId([
        'nombre' => 'Usuario de prueba',
        'correo' => strtolower($roleCode).'@example.test',
        'estatus' => 'A',
    ], 'id_persona');
    $userId = DB::table('auth_usuarios')->insertGetId([
        'id_persona' => $personId,
        'usuario' => strtolower($roleCode),
        'contrasena' => Hash::make('password'),
        'estatus' => 'A',
    ], 'id_usuario');

    DB::table('auth_usuario_roles')->insert([
        'id_usuario' => $userId,
        'id_rol' => $roleId,
    ]);

    return $userId;
}

test('admin can view businesses and events and open community moderation', function () {
    createAdminManagementTables();
    $adminId = createManagementUser('ADMIN');
    $typeId = DB::table('catalo_tipos_negocio')->insertGetId(['nombre' => 'Cafetería'], 'id_tipo_negocio');
    DB::table('sistem_negocios')->insert([
        'nombre' => 'Café local',
        'id_tipo_negocio' => $typeId,
        'slug' => 'cafe-local',
        'estatus' => 'A',
    ]);
    DB::table('guia_contenidos')->insert([
        'tipo' => 'evento',
        'slug' => 'feria-local',
        'titulo' => 'Feria local',
        'estado' => 'borrador',
    ]);

    $this->withSession(['id_usuario' => $adminId])
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/index')
            ->where('businesses.data.0.nombre', 'Café local')
            ->where('events.data.0.titulo', 'Feria local')
            ->where('pendingSubmissions', 0));

    $this->withSession(['id_usuario' => $adminId])
        ->get('/editor')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guide/editor/index')
            ->where('isAdmin', true));
});

test('admin can authorize a community submission and returns to the admin panel', function () {
    createAdminManagementTables();
    $adminId = createManagementUser('ADMIN');
    $submissionId = DB::table('guia_envios_comunitarios')->insertGetId([
        'categoria' => 'evento',
        'titulo' => 'Fiesta del pueblo',
        'contenido' => 'Celebración comunitaria.',
        'consentimiento_en' => now(),
        'estado' => 'pendiente',
    ]);

    $this->withSession(['id_usuario' => $adminId])
        ->post("/editor/envios/{$submissionId}/aprobar")
        ->assertRedirect(route('admin.index'));

    $this->assertDatabaseHas('guia_envios_comunitarios', [
        'id' => $submissionId,
        'estado' => 'aprobado',
    ]);
    $this->assertDatabaseHas('guia_contenidos', [
        'tipo' => 'tablon',
        'titulo' => 'Fiesta del pueblo',
        'estado' => 'publicado',
    ]);
});

test('only admins can open the administration panel', function () {
    createAdminManagementTables();
    $clientId = createManagementUser('CLIENTE');

    $this->withSession(['id_usuario' => $clientId])
        ->get('/admin')
        ->assertForbidden();
});

test('admin seeder creates admin/admin in every environment and enforces the configured credentials', function () {
    createAdminManagementTables();
    $roleId = DB::table('auth_roles')->insertGetId([
        'codigo' => 'ADMIN',
        'nombre' => 'Administrador',
        'estatus' => 'A',
    ], 'id_rol');
    config([
        'app.env' => 'production',
        'admin.username' => 'admin',
        'admin.email' => 'admin@mercadi-yos.local',
        'admin.password' => 'admin',
    ]);

    (new AdminSeeder)->run();
    $user = DB::table('auth_usuarios')->where('usuario', 'admin')->first();

    expect(Hash::check('admin', $user->contrasena))->toBeTrue();
    $this->assertDatabaseHas('auth_usuario_roles', [
        'id_usuario' => $user->id_usuario,
        'id_rol' => $roleId,
    ]);
    $this->post('/login', ['login' => 'admin', 'password' => 'admin'])
        ->assertRedirect(route('admin.index'));

    DB::table('auth_usuarios')
        ->where('usuario', 'admin')
        ->update(['contrasena' => Hash::make('old-password')]);
    (new AdminSeeder)->run();

    expect(Hash::check('admin', DB::table('auth_usuarios')->where('usuario', 'admin')->value('contrasena')))->toBeTrue();
});
