<?php

use App\Support\WeeklySchedule;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase A de la propuesta comunitaria:
 * - Catálogo de módulos de pago y su vigencia por negocio.
 * - Aviso del día y estadísticas diarias de la ficha.
 * - Catálogo básico: productos agotados hoy, ocultos por plan y foto de menú.
 * - Horario estructurado a partir del texto existente.
 *
 * Las tablas base (sistem_*, produc_*) se crearon con los scripts de
 * /Database, por eso las alteraciones se condicionan a que existan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalo_modulos', function (Blueprint $table): void {
            $table->bigIncrements('id_modulo');
            $table->string('clave', 30)->unique();
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
            $table->decimal('precio_mensual', 10, 2)->nullable();
            $table->unsignedSmallInteger('max_productos')->nullable();
            $table->unsignedSmallInteger('max_imagenes_producto')->nullable();
            $table->string('incluye_modulo', 30)->nullable();
            $table->timestampTz('fecha_creacion')->useCurrent();
            $table->timestampTz('fecha_actualizacion')->nullable();
            $table->char('estatus', 1)->default('A');
        });

        Schema::create('negocio_modulos', function (Blueprint $table): void {
            $table->bigIncrements('id_negocio_modulo');
            $table->unsignedBigInteger('id_negocio');
            $table->unsignedBigInteger('id_modulo');
            $table->timestampTz('fecha_inicio');
            $table->timestampTz('fecha_fin')->nullable();
            // P: prueba, C: pagado, G: cortesía
            $table->char('origen', 1)->default('P');
            $table->text('nota')->nullable();
            $table->unsignedBigInteger('id_usuario_registro')->nullable();
            $table->timestampTz('fecha_creacion')->useCurrent();
            $table->timestampTz('fecha_actualizacion')->nullable();
            $table->char('estatus', 1)->default('A');

            $table->foreign('id_modulo')->references('id_modulo')->on('catalo_modulos');
            $table->index(['id_negocio', 'estatus']);
        });

        Schema::create('negocio_avisos', function (Blueprint $table): void {
            $table->bigIncrements('id_aviso');
            $table->unsignedBigInteger('id_negocio')->unique();
            $table->string('texto', 140);
            // I: informativo, C: cerrado hoy
            $table->char('tipo', 1)->default('I');
            $table->timestampTz('vence_en');
            $table->unsignedBigInteger('id_usuario_creacion')->nullable();
            $table->timestampTz('fecha_creacion')->useCurrent();
            $table->timestampTz('fecha_actualizacion')->nullable();
        });

        Schema::create('negocio_estadisticas_diarias', function (Blueprint $table): void {
            $table->bigIncrements('id_estadistica');
            $table->unsignedBigInteger('id_negocio');
            $table->date('fecha');
            // vista, whatsapp, llamada, mapa, compartir, lista
            $table->string('tipo', 20);
            $table->unsignedInteger('total')->default(0);

            $table->unique(['id_negocio', 'fecha', 'tipo']);
        });

        if (Schema::hasTable('sistem_negocios')) {
            foreach (['negocio_modulos', 'negocio_avisos', 'negocio_estadisticas_diarias'] as $tableName) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->foreign('id_negocio')->references('id_negocio')->on('sistem_negocios');
                });
            }

            if (! Schema::hasColumn('sistem_negocios', 'menu_imagen_url')) {
                Schema::table('sistem_negocios', function (Blueprint $table): void {
                    $table->text('menu_imagen_url')->nullable();
                });
            }
        }

        if (Schema::hasTable('produc_productos')) {
            Schema::table('produc_productos', function (Blueprint $table): void {
                if (! Schema::hasColumn('produc_productos', 'agotado_hasta')) {
                    $table->timestampTz('agotado_hasta')->nullable();
                }

                if (! Schema::hasColumn('produc_productos', 'oculto_por_plan')) {
                    $table->boolean('oculto_por_plan')->default(false);
                }
            });
        }

        DB::table('catalo_modulos')->insert([
            [
                'clave' => 'CATALOGO',
                'nombre' => 'Catálogo completo',
                'descripcion' => 'Hasta 100 productos, varias fotos por producto, precios por sucursal, opciones y extras.',
                'max_productos' => 100,
                'max_imagenes_producto' => 5,
                'incluye_modulo' => null,
                'estatus' => 'A',
            ],
            [
                'clave' => 'PEDIDOS',
                'nombre' => 'Pedidos',
                'descripcion' => 'Recepción y seguimiento de pedidos en la plataforma. Incluye el catálogo completo.',
                'max_productos' => null,
                'max_imagenes_producto' => null,
                'incluye_modulo' => 'CATALOGO',
                'estatus' => 'A',
            ],
        ]);

        $this->structureSchedules();
    }

    public function down(): void
    {
        if (Schema::hasTable('produc_productos')) {
            Schema::table('produc_productos', function (Blueprint $table): void {
                $table->dropColumn(['agotado_hasta', 'oculto_por_plan']);
            });
        }

        if (Schema::hasTable('sistem_negocios') && Schema::hasColumn('sistem_negocios', 'menu_imagen_url')) {
            Schema::table('sistem_negocios', function (Blueprint $table): void {
                $table->dropColumn('menu_imagen_url');
            });
        }

        Schema::dropIfExists('negocio_estadisticas_diarias');
        Schema::dropIfExists('negocio_avisos');
        Schema::dropIfExists('negocio_modulos');
        Schema::dropIfExists('catalo_modulos');
    }

    /** Agrega `dias` a cada horario de texto, conservando el texto original. */
    private function structureSchedules(): void
    {
        if (! Schema::hasTable('sistem_sucursales')) {
            return;
        }

        DB::table('sistem_sucursales')
            ->whereNotNull('horario')
            ->orderBy('id_sucursal')
            ->get(['id_sucursal', 'horario'])
            ->each(function (object $branch): void {
                $schedule = WeeklySchedule::fromStored($branch->horario);

                if ($schedule['dias'] === null) {
                    return;
                }

                DB::table('sistem_sucursales')
                    ->where('id_sucursal', $branch->id_sucursal)
                    ->update(['horario' => json_encode($schedule, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
            });
    }
};
