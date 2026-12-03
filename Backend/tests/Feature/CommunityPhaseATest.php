<?php

use App\Domain\Plans\BusinessPlan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Tablas base mínimas (en la BD real vienen de /Database/Tables).
 */
function createCommunitySchema(): void
{
    Schema::create('catalo_tipos_negocio', function (Blueprint $table): void {
        $table->bigIncrements('id_tipo_negocio');
        $table->string('nombre');
        $table->char('estatus', 1)->default('A');
    });

    Schema::create('sistem_negocios', function (Blueprint $table): void {
        $table->bigIncrements('id_negocio');
        $table->string('nombre');
        $table->unsignedBigInteger('id_tipo_negocio');
        $table->text('descripcion')->nullable();
        $table->text('logo_url')->nullable();
        $table->text('menu_imagen_url')->nullable();
        $table->string('slug')->unique();
        $table->timestampTz('fecha_actualizacion')->nullable();
        $table->char('estatus', 1)->default('A');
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
        $table->timestampTz('fecha_actualizacion')->nullable();
        $table->char('estatus', 1)->default('A');
    });

    Schema::create('negocio_sucursal_configuracion', function (Blueprint $table): void {
        $table->bigIncrements('id_sucursal_config');
        $table->unsignedBigInteger('id_sucursal')->unique();
        $table->boolean('acepta_pedidos')->default(true);
        $table->boolean('entrega_domicilio')->default(false);
        $table->boolean('acepta_devoluciones')->default(false);
        $table->decimal('costo_envio', 10, 2)->default(0);
        $table->decimal('pedido_minimo', 10, 2)->default(0);
        $table->boolean('autoriza_pedidos_automaticamente')->default(false);
        $table->boolean('acepta_pedidos_programados')->default(false);
        $table->timestampTz('fecha_actualizacion')->nullable();
    });

    Schema::create('catalo_zonas', function (Blueprint $table): void {
        $table->bigIncrements('id_zona');
        $table->string('nombre');
    });

    Schema::create('negocio_sucursal_zonas', function (Blueprint $table): void {
        $table->bigIncrements('id_sucursal_zona');
        $table->unsignedBigInteger('id_sucursal');
        $table->unsignedBigInteger('id_zona');
    });

    Schema::create('catalo_formas_pago', function (Blueprint $table): void {
        $table->bigIncrements('id_forma_pago');
        $table->string('nombre');
        $table->char('estatus', 1)->default('A');
    });

    Schema::create('negocio_formas_pago', function (Blueprint $table): void {
        $table->bigIncrements('id_negocio_forma_pago');
        $table->unsignedBigInteger('id_negocio');
        $table->unsignedBigInteger('id_forma_pago');
    });

    Schema::create('produc_categorias', function (Blueprint $table): void {
        $table->bigIncrements('id_categoria');
        $table->unsignedBigInteger('id_negocio');
        $table->string('nombre');
        $table->smallInteger('orden')->default(0);
        $table->char('estatus', 1)->default('A');
    });

    Schema::create('produc_productos', function (Blueprint $table): void {
        $table->bigIncrements('id_producto');
        $table->unsignedBigInteger('id_negocio');
        $table->unsignedBigInteger('id_categoria')->nullable();
        $table->string('nombre');
        $table->text('descripcion')->nullable();
        $table->string('codigo')->nullable();
        $table->timestampTz('fecha_creacion')->nullable();
        $table->timestampTz('fecha_actualizacion')->nullable();
        $table->timestampTz('agotado_hasta')->nullable();
        $table->boolean('oculto_por_plan')->default(false);
        $table->char('estatus', 1)->default('A');
    });

    Schema::create('produc_sucursal_productos', function (Blueprint $table): void {
        $table->bigIncrements('id_suc_produc');
        $table->unsignedBigInteger('id_sucursal');
        $table->unsignedBigInteger('id_producto');
        $table->decimal('precio', 10, 2);
        $table->boolean('disponible')->default(true);
    });

    Schema::create('produc_imagenes', function (Blueprint $table): void {
        $table->bigIncrements('id_imagen');
        $table->unsignedBigInteger('id_producto');
        $table->text('url');
        $table->smallInteger('orden')->default(0);
        $table->timestampTz('fecha_creacion')->nullable();
    });

    Schema::create('sistem_personas', function (Blueprint $table): void {
        $table->bigIncrements('id_persona');
        $table->string('nombre');
        $table->string('apellido_paterno')->nullable();
        $table->string('correo')->nullable();
        $table->string('telefono')->nullable();
    });

    Schema::create('auth_usuarios', function (Blueprint $table): void {
        $table->bigIncrements('id_usuario');
        $table->unsignedBigInteger('id_persona');
        $table->string('usuario')->nullable();
    });

    Schema::create('auth_roles', function (Blueprint $table): void {
        $table->bigIncrements('id_rol');
        $table->string('codigo');
        $table->char('estatus', 1)->default('A');
    });

    Schema::create('auth_usuario_roles', function (Blueprint $table): void {
        $table->bigIncrements('id_usuario_roles');
        $table->unsignedBigInteger('id_usuario');
        $table->unsignedBigInteger('id_rol');
    });

    Schema::create('sistem_negocios_usuarios', function (Blueprint $table): void {
        $table->bigIncrements('id_negocio_usuario');
        $table->unsignedBigInteger('id_negocio');
        $table->unsignedBigInteger('id_usuario');
        $table->char('estatus', 1)->default('A');
    });

    Schema::create('negocio_resenas', function (Blueprint $table): void {
        $table->bigIncrements('id_resena');
        $table->unsignedBigInteger('id_negocio');
        $table->unsignedBigInteger('id_usuario');
        $table->unsignedBigInteger('id_pedido')->nullable();
        $table->smallInteger('calificacion');
        $table->text('comentario')->nullable();
        $table->timestampTz('fecha_creacion')->useCurrent();
    });
}

/** @return array{business: int, branch: int} */
function seedCommunityBusiness(): array
{
    $typeId = DB::table('catalo_tipos_negocio')->insertGetId(['nombre' => 'Comida'], 'id_tipo_negocio');
    $businessId = DB::table('sistem_negocios')->insertGetId([
        'nombre' => 'Tamales Doña Lupe',
        'id_tipo_negocio' => $typeId,
        'slug' => 'tamales-dona-lupe',
    ], 'id_negocio');
    $branchId = DB::table('sistem_sucursales')->insertGetId([
        'id_negocio' => $businessId,
        'nombre' => 'Centro',
        'direccion' => 'Calle 1',
        'telefono' => '2281234567',
        'horario' => json_encode(['texto' => 'Lun - Dom, 07:00 - 13:00']),
    ], 'id_sucursal');

    return ['business' => $businessId, 'branch' => $branchId];
}

function addProduct(int $businessId, int $branchId, string $name, array $overrides = []): int
{
    $productId = DB::table('produc_productos')->insertGetId([
        'id_negocio' => $businessId,
        'nombre' => $name,
        'codigo' => strtoupper(substr(md5($name), 0, 8)),
        'fecha_creacion' => now(),
        ...$overrides,
    ], 'id_producto');

    DB::table('produc_sucursal_productos')->insert([
        'id_sucursal' => $branchId,
        'id_producto' => $productId,
        'precio' => 18,
        'disponible' => true,
    ]);

    return $productId;
}

/** Crea un proveedor dueño del negocio y devuelve su id de usuario. */
function createProvider(int $businessId): int
{
    $personId = DB::table('sistem_personas')->insertGetId(['nombre' => 'Lupe'], 'id_persona');
    $userId = DB::table('auth_usuarios')->insertGetId(['id_persona' => $personId], 'id_usuario');
    $roleId = DB::table('auth_roles')->insertGetId(['codigo' => 'PROVEEDOR'], 'id_rol');
    DB::table('auth_usuario_roles')->insert(['id_usuario' => $userId, 'id_rol' => $roleId]);
    DB::table('sistem_negocios_usuarios')->insert(['id_negocio' => $businessId, 'id_usuario' => $userId]);

    return $userId;
}

function grantModule(int $businessId, string $module, ?DateTimeInterface $until = null): void
{
    DB::table('negocio_modulos')->insert([
        'id_negocio' => $businessId,
        'id_modulo' => DB::table('catalo_modulos')->where('clave', $module)->value('id_modulo'),
        'fecha_inicio' => now()->subDay(),
        'fecha_fin' => $until,
        'origen' => 'G',
    ]);
}

beforeEach(function () {
    createCommunitySchema();
});

test('orders are off by default even for a business with the module', function () {
    ['business' => $businessId] = seedCommunityBusiness();
    grantModule($businessId, BusinessPlan::PEDIDOS);
    $plan = new BusinessPlan;

    config(['modulos.pedidos.habilitado' => false]);
    expect($plan->ordersEnabled($businessId))->toBeFalse();

    config(['modulos.pedidos.habilitado' => true]);
    expect((new BusinessPlan)->ordersEnabled($businessId))->toBeTrue();
});

test('free plan limits apply until a catalog module is active', function () {
    ['business' => $businessId] = seedCommunityBusiness();

    expect((new BusinessPlan)->limits($businessId))
        ->toMatchArray(['plan' => 'gratis', 'max_productos' => 20, 'max_imagenes_producto' => 1]);

    // PEDIDOS incluye el catálogo completo.
    grantModule($businessId, BusinessPlan::PEDIDOS);

    expect((new BusinessPlan)->limits($businessId))
        ->toMatchArray(['plan' => 'pedidos', 'max_productos' => 100, 'max_imagenes_producto' => 5]);
});

test('an expired module still applies during the grace period only', function () {
    ['business' => $businessId] = seedCommunityBusiness();
    grantModule($businessId, BusinessPlan::CATALOGO, now()->subDays(3));

    expect((new BusinessPlan)->has($businessId, BusinessPlan::CATALOGO))->toBeTrue();

    DB::table('negocio_modulos')->update(['fecha_fin' => now()->subDays(10)]);

    expect((new BusinessPlan)->has($businessId, BusinessPlan::CATALOGO))->toBeFalse();
});

test('placing an order is blocked while the orders module is off', function () {
    seedCommunityBusiness();
    $personId = DB::table('sistem_personas')->insertGetId(['nombre' => 'Cliente'], 'id_persona');
    $userId = DB::table('auth_usuarios')->insertGetId(['id_persona' => $personId], 'id_usuario');
    $roleId = DB::table('auth_roles')->insertGetId(['codigo' => 'CLIENTE'], 'id_rol');
    DB::table('auth_usuario_roles')->insert(['id_usuario' => $userId, 'id_rol' => $roleId]);

    $this->withSession(['id_usuario' => $userId])
        ->post('/negocios/tamales-dona-lupe/pedidos', ['items' => []])
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->withSession(['id_usuario' => $userId])
        ->get('/pedidos')
        ->assertRedirect(route('home'));
});

test('the business page works without orders and shows list data', function () {
    ['business' => $businessId, 'branch' => $branchId] = seedCommunityBusiness();
    addProduct($businessId, $branchId, 'Tamal de rajas');
    addProduct($businessId, $branchId, 'Tamal de mole', ['agotado_hasta' => now()->addHours(3)]);
    addProduct($businessId, $branchId, 'Producto oculto', ['oculto_por_plan' => true]);
    DB::table('negocio_avisos')->insert([
        'id_negocio' => $businessId,
        'texto' => 'Hay tamales hasta agotar',
        'vence_en' => now()->addHours(5),
    ]);
    $cashId = DB::table('catalo_formas_pago')->insertGetId(['nombre' => 'Efectivo'], 'id_forma_pago');
    DB::table('negocio_formas_pago')->insert(['id_negocio' => $businessId, 'id_forma_pago' => $cashId]);

    $this->get('/negocios/tamales-dona-lupe')
        ->assertOk()
        ->assertSee('og:title', false)
        ->assertSee('Tamales Doña Lupe · Mercadi-yos', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('business/show')
            ->where('ordersEnabled', false)
            ->where('canOrder', false)
            ->where('notice.texto', 'Hay tamales hasta agotar')
            ->where('paymentMethods', ['Efectivo'])
            ->where('branches.0.horario_dias.lun.0', ['07:00', '13:00'])
            ->has('products', 2)
            ->where('products.0.nombre', 'Tamal de mole')
            ->where('products.0.agotado', true));

    $this->assertDatabaseHas('negocio_estadisticas_diarias', ['id_negocio' => $businessId, 'tipo' => 'vista', 'total' => 1]);
});

test('contact interactions are counted per day without personal data and bots are ignored', function () {
    ['business' => $businessId] = seedCommunityBusiness();

    $this->postJson('/negocios/tamales-dona-lupe/interaccion', ['tipo' => 'whatsapp'])->assertOk();
    $this->postJson('/negocios/tamales-dona-lupe/interaccion', ['tipo' => 'whatsapp'])->assertOk();
    $this->postJson('/negocios/tamales-dona-lupe/interaccion', ['tipo' => 'whatsapp'], ['User-Agent' => 'Googlebot/2.1'])->assertOk();
    $this->postJson('/negocios/tamales-dona-lupe/interaccion', ['tipo' => 'vista'])->assertUnprocessable();

    expect(DB::table('negocio_estadisticas_diarias')->where('id_negocio', $businessId)->where('tipo', 'whatsapp')->value('total'))->toBe(2);
});

test('product search ignores accents and hidden or unavailable products', function () {
    ['business' => $businessId, 'branch' => $branchId] = seedCommunityBusiness();
    addProduct($businessId, $branchId, 'Tamal de piña');
    addProduct($businessId, $branchId, 'Tamal escondido', ['oculto_por_plan' => true]);

    $this->getJson('/buscar?q=TAMAL de pina')
        ->assertOk()
        ->assertJsonCount(1, 'productos')
        ->assertJsonPath('productos.0.nombre', 'Tamal de piña')
        ->assertJsonPath('productos.0.slug', 'tamales-dona-lupe');

    $this->getJson('/buscar?q=a')->assertJsonCount(0, 'productos');
});

test('the free catalog stops at its product limit', function () {
    ['business' => $businessId, 'branch' => $branchId] = seedCommunityBusiness();
    $userId = createProvider($businessId);
    config(['modulos.gratis.max_productos' => 2]);
    addProduct($businessId, $branchId, 'Uno');
    addProduct($businessId, $branchId, 'Dos');

    $this->withSession(['id_usuario' => $userId])
        ->post('/dashboard/productos', [
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'name' => 'Tres',
            'code' => 'TRES',
            'price' => 10,
        ])
        ->assertSessionHasErrors('name');

    expect(DB::table('produc_productos')->count())->toBe(2);
});

test('a provider can mark a product as sold out for today and publish a notice', function () {
    ['business' => $businessId, 'branch' => $branchId] = seedCommunityBusiness();
    $userId = createProvider($businessId);
    $productId = addProduct($businessId, $branchId, 'Champurrado');

    $this->withSession(['id_usuario' => $userId])
        ->postJson("/dashboard/productos/{$productId}/agotado", ['agotado' => true])
        ->assertOk()
        ->assertJson(['agotado' => true]);

    expect(DB::table('produc_productos')->where('id_producto', $productId)->value('agotado_hasta'))->not->toBeNull();

    $this->withSession(['id_usuario' => $userId])
        ->post("/dashboard/negocios/{$businessId}/aviso", ['texto' => 'Hoy abrimos a las 9', 'tipo' => 'I', 'duracion' => 'hoy'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('negocio_avisos', ['id_negocio' => $businessId, 'texto' => 'Hoy abrimos a las 9']);
});

test('saving a branch stores the structured weekly schedule', function () {
    ['business' => $businessId, 'branch' => $branchId] = seedCommunityBusiness();
    $userId = createProvider($businessId);

    $this->withSession(['id_usuario' => $userId])
        ->post("/dashboard/sucursales/{$branchId}", [
            'direccion' => 'Calle 1',
            'horario_dias' => ['lun' => [['08:00', '14:00']], 'sab' => [['09:00', '13:00']]],
            'entrega_domicilio' => true,
            'costo_envio' => 15,
            'pedido_minimo' => 0,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $schedule = json_decode(DB::table('sistem_sucursales')->where('id_sucursal', $branchId)->value('horario'), true);

    expect($schedule['texto'])->toBe('Lun, 08:00 - 14:00 · Sáb, 09:00 - 13:00')
        ->and($schedule['dias'])->toBe(['lun' => [['08:00', '14:00']], 'sab' => [['09:00', '13:00']]]);
});
