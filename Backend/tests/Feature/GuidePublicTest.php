<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

function createGuideHomeBusinessTables(): void
{
    Schema::create('catalo_tipos_negocio', function (Blueprint $table): void {
        $table->bigIncrements('id_tipo_negocio');
        $table->string('nombre');
        $table->char('estatus', 1);
    });

    Schema::create('sistem_negocios', function (Blueprint $table): void {
        $table->bigIncrements('id_negocio');
        $table->string('nombre');
        $table->unsignedBigInteger('id_tipo_negocio');
        $table->text('descripcion')->nullable();
        $table->text('logo_url')->nullable();
        $table->string('slug')->unique();
        $table->char('estatus', 1);
    });

    Schema::create('sistem_sucursales', function (Blueprint $table): void {
        $table->bigIncrements('id_sucursal');
        $table->unsignedBigInteger('id_negocio');
        $table->string('nombre');
        $table->text('direccion');
        $table->string('codigo_postal')->nullable();
        $table->string('telefono')->nullable();
        $table->json('horario')->nullable();
        $table->decimal('latitud', 9, 6)->nullable();
        $table->decimal('longitud', 9, 6)->nullable();
        $table->char('estatus', 1);
    });
}

test('the public guide home is available without a session', function () {
    createGuideHomeBusinessTables();

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('businesses', 0)
            ->has('businessTypes', 0)
            ->has('todayEntries', 0)
            ->has('boardEntries', 0));
});

test('public sections show only published and current entries', function () {
    DB::table('guia_contenidos')->insert([
        'tipo' => 'lugar',
        'slug' => 'parque-publico',
        'titulo' => 'Parque público',
        'estado' => 'publicado',
        'publicado_en' => now(),
        'fecha_creacion' => now(),
    ]);
    DB::table('guia_contenidos')->insert([
        'tipo' => 'lugar',
        'slug' => 'borrador',
        'titulo' => 'Borrador interno',
        'estado' => 'borrador',
        'fecha_creacion' => now(),
    ]);
    DB::table('guia_contenidos')->insert([
        'tipo' => 'lugar',
        'slug' => 'aviso-vencido',
        'titulo' => 'Aviso vencido',
        'estado' => 'publicado',
        'publicado_en' => now(),
        'vence_en' => now()->subDay(),
        'fecha_creacion' => now()->subDays(2),
    ]);

    $this->get('/visita')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guide/section')
            ->has('entries', 1)
            ->where('entries.0.slug', 'parque-publico'));
});

test('community board submissions are stored pending editorial review', function () {
    $this->post('/tablon', [
        'categoria' => 'evento',
        'titulo' => 'Reunión comunitaria',
        'contenido' => 'Convocatoria para organizar la fiesta local.',
        'ubicacion' => 'Plaza principal',
        'contacto_nombre' => 'Persona de contacto',
        'contacto_correo' => 'vecino@example.com',
        'contacto_telefono' => '2281234567',
        'consentimiento' => true,
    ])->assertRedirect(route('guide.board'));

    $this->assertDatabaseHas('guia_envios_comunitarios', [
        'titulo' => 'Reunión comunitaria',
        'estado' => 'pendiente',
        'contacto_correo' => 'vecino@example.com',
    ]);

    $this->get('/tablon')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guide/board')
            ->has('entries', 0));
});

test('editorial tools require a signed-in user', function () {
    $this->get('/editor')->assertRedirect(route('login'));
});
