<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('guia_contenidos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 32);
            $table->string('slug', 190)->nullable()->unique();
            $table->string('titulo', 180);
            $table->string('resumen', 320)->nullable();
            $table->text('contenido')->nullable();
            $table->text('imagen_url')->nullable();
            $table->string('direccion', 255)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->decimal('latitud', 9, 6)->nullable();
            $table->decimal('longitud', 9, 6)->nullable();
            $table->timestampTz('fecha_inicio')->nullable();
            $table->timestampTz('fecha_fin')->nullable();
            $table->timestampTz('vence_en')->nullable();
            $table->string('fuente', 255)->nullable();
            $table->text('fuente_url')->nullable();
            $table->string('estado', 20)->default('borrador');
            $table->timestampTz('publicado_en')->nullable();
            $table->timestampTz('verificado_en')->nullable();
            $table->unsignedBigInteger('id_usuario_creacion')->nullable();
            $table->unsignedBigInteger('id_usuario_actualizacion')->nullable();
            $table->timestampTz('fecha_creacion')->useCurrent();
            $table->timestampTz('fecha_actualizacion')->nullable();

            $table->index(['tipo', 'estado']);
            $table->index(['estado', 'publicado_en', 'vence_en']);
            $table->index(['tipo', 'fecha_inicio']);
        });

        Schema::create('guia_envios_comunitarios', function (Blueprint $table) {
            $table->id();
            $table->string('categoria', 32)->default('aviso');
            $table->string('titulo', 180);
            $table->text('contenido');
            $table->string('ubicacion', 255)->nullable();
            $table->timestampTz('fecha_inicio')->nullable();
            $table->timestampTz('fecha_fin')->nullable();
            $table->string('contacto_nombre', 120)->nullable();
            $table->string('contacto_correo', 190)->nullable();
            $table->string('contacto_telefono', 30)->nullable();
            $table->timestampTz('consentimiento_en');
            $table->string('estado', 20)->default('pendiente');
            $table->text('nota_revision')->nullable();
            $table->unsignedBigInteger('id_editor_revision')->nullable();
            $table->timestampTz('fecha_revision')->nullable();
            $table->foreignId('id_contenido_publicado')
                ->nullable()
                ->constrained('guia_contenidos')
                ->nullOnDelete();
            $table->timestampTz('fecha_creacion')->useCurrent();
            $table->timestampTz('fecha_actualizacion')->nullable();

            $table->index(['estado', 'fecha_creacion']);
        });

        if (Schema::hasTable('auth_roles')) {
            DB::table('auth_roles')->updateOrInsert(
                ['codigo' => 'EDITOR'],
                [
                    'nombre' => 'Editor de guía',
                    'descripcion' => 'Administra el contenido y modera aportaciones comunitarias.',
                    'estatus' => 'A',
                    'fecha_actualizacion' => now(),
                ],
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guia_envios_comunitarios');
        Schema::dropIfExists('guia_contenidos');
    }
};
