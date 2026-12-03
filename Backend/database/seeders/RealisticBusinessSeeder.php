<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class RealisticBusinessSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('sistem_negocios') || ! Schema::hasTable('sistem_sucursales')) {
            return;
        }

        DB::transaction(function (): void {
            $now = now();

            $typeIds = $this->ensureBusinessTypes($now);
            $paymentMethodIds = $this->ensurePaymentMethods($now);
            $zoneIds = $this->ensureZones($now);
            $providerRoleId = $this->ensureRole('PROVEEDOR', 'Proveedor', 'Administra negocios, sucursales y pedidos.', $now);
            $clientRoleId = $this->ensureRole('CLIENTE', 'Cliente', 'Descubre negocios y realiza pedidos.', $now);

            // Desactivar el registro genérico de demostración para dejar solo negocios reales en el directorio
            DB::table('sistem_negocios')
                ->where('slug', 'mercadiyos-demo')
                ->update([
                    'estatus' => 'I',
                    'fecha_actualizacion' => $now,
                ]);

            // Completar horario, métodos de pago y zonas de Carnicería Eduardo sin alterar su catálogo e imágenes actuales
            $this->enrichCarniceriaEduardo($paymentMethodIds, $zoneIds, $now);

            $clientUserIds = $this->ensureClientReviewers($clientRoleId, $now);

            foreach ($this->catalogDefinitions() as $entry) {
                $userId = $this->ensureProviderUser($entry['provider'], $providerRoleId, $now);
                $typeId = $typeIds[$entry['tipo']];

                $defaultLogoPath = public_path('images/negocios/'.$entry['slug'].'.svg');
                $defaultLogoUrl = is_file($defaultLogoPath)
                    ? '/images/negocios/'.$entry['slug'].'.svg'
                    : null;

                $existingBusiness = DB::table('sistem_negocios')
                    ->where('slug', $entry['slug'])
                    ->first(['id_negocio', 'logo_url']);

                if ($existingBusiness) {
                    $updateBusiness = [
                        'nombre' => $entry['nombre'],
                        'id_tipo_negocio' => $typeId,
                        'descripcion' => $entry['descripcion'],
                        'estatus' => 'A',
                        'fecha_actualizacion' => $now,
                    ];

                    if (empty($existingBusiness->logo_url) && $defaultLogoUrl !== null) {
                        $updateBusiness['logo_url'] = $defaultLogoUrl;
                    }

                    DB::table('sistem_negocios')
                        ->where('id_negocio', $existingBusiness->id_negocio)
                        ->update($updateBusiness);
                    $businessId = (int) $existingBusiness->id_negocio;
                } else {
                    $businessId = (int) DB::table('sistem_negocios')->insertGetId([
                        'nombre' => $entry['nombre'],
                        'id_tipo_negocio' => $typeId,
                        'descripcion' => $entry['descripcion'],
                        'slug' => $entry['slug'],
                        'logo_url' => $defaultLogoUrl,
                        'fecha_creacion' => $now,
                        'fecha_actualizacion' => $now,
                        'estatus' => 'A',
                    ], 'id_negocio');
                }

                DB::table('sistem_negocios_usuarios')->updateOrInsert(
                    [
                        'id_negocio' => $businessId,
                        'id_usuario' => $userId,
                        'id_rol' => $providerRoleId,
                    ],
                    [
                        'estatus' => 'A',
                    ],
                );

                foreach ($entry['formas_pago'] as $clavePago) {
                    if (isset($paymentMethodIds[$clavePago])) {
                        DB::table('negocio_formas_pago')->insertOrIgnore([
                            'id_negocio' => $businessId,
                            'id_forma_pago' => $paymentMethodIds[$clavePago],
                        ]);
                    }
                }

                $branchData = $entry['sucursal'];
                $existingBranchId = DB::table('sistem_sucursales')
                    ->where('id_negocio', $businessId)
                    ->where('nombre', $branchData['nombre'])
                    ->value('id_sucursal');

                $horarioJson = json_encode(
                    ['texto' => $branchData['horario']],
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                );

                if ($existingBranchId) {
                    DB::table('sistem_sucursales')
                        ->where('id_sucursal', $existingBranchId)
                        ->update([
                            'horario' => $horarioJson,
                            'direccion' => $branchData['direccion'],
                            'telefono' => $branchData['telefono'],
                            'latitud' => $branchData['latitud'],
                            'longitud' => $branchData['longitud'],
                            'codigo_postal' => $branchData['codigo_postal'],
                            'estatus' => 'A',
                            'fecha_actualizacion' => $now,
                        ]);
                    $branchId = (int) $existingBranchId;
                } else {
                    $branchId = (int) DB::table('sistem_sucursales')->insertGetId([
                        'id_negocio' => $businessId,
                        'nombre' => $branchData['nombre'],
                        'horario' => $horarioJson,
                        'direccion' => $branchData['direccion'],
                        'telefono' => $branchData['telefono'],
                        'latitud' => $branchData['latitud'],
                        'longitud' => $branchData['longitud'],
                        'codigo_postal' => $branchData['codigo_postal'],
                        'fecha_creacion' => $now,
                        'fecha_actualizacion' => $now,
                        'estatus' => 'A',
                    ], 'id_sucursal');
                }

                $config = $entry['configuracion'];
                DB::table('negocio_sucursal_configuracion')->updateOrInsert(
                    ['id_sucursal' => $branchId],
                    [
                        'acepta_pedidos' => $config['acepta_pedidos'],
                        'entrega_domicilio' => $config['entrega_domicilio'],
                        'acepta_devoluciones' => $config['acepta_devoluciones'],
                        'costo_envio' => $config['costo_envio'],
                        'pedido_minimo' => $config['pedido_minimo'],
                        'autoriza_pedidos_automaticamente' => $config['autoriza_pedidos_automaticamente'],
                        'acepta_pedidos_programados' => $config['acepta_pedidos_programados'],
                        'fecha_actualizacion' => $now,
                    ],
                );

                foreach ($zoneIds as $zoneId) {
                    DB::table('negocio_sucursal_zonas')->insertOrIgnore([
                        'id_sucursal' => $branchId,
                        'id_zona' => $zoneId,
                    ]);
                }

                $categoryMap = [];
                foreach ($entry['categorias'] as $index => $categoryName) {
                    $categoryId = DB::table('produc_categorias')
                        ->where('id_negocio', $businessId)
                        ->where('nombre', $categoryName)
                        ->value('id_categoria');

                    if ($categoryId) {
                        DB::table('produc_categorias')
                            ->where('id_categoria', $categoryId)
                            ->update([
                                'orden' => $index + 1,
                                'estatus' => 'A',
                                'fecha_actualizacion' => $now,
                            ]);
                        $categoryMap[$categoryName] = (int) $categoryId;
                    } else {
                        $categoryMap[$categoryName] = (int) DB::table('produc_categorias')->insertGetId([
                            'id_negocio' => $businessId,
                            'nombre' => $categoryName,
                            'orden' => $index + 1,
                            'fecha_creacion' => $now,
                            'estatus' => 'A',
                        ], 'id_categoria');
                    }
                }

                foreach ($entry['productos'] as $product) {
                    $categoryId = $categoryMap[$product['categoria']] ?? null;

                    $productId = DB::table('produc_productos')
                        ->where('id_negocio', $businessId)
                        ->where('codigo', $product['codigo'])
                        ->value('id_producto');

                    if ($productId) {
                        DB::table('produc_productos')
                            ->where('id_producto', $productId)
                            ->update([
                                'id_categoria' => $categoryId,
                                'nombre' => $product['nombre'],
                                'descripcion' => $product['descripcion'],
                                'estatus' => 'A',
                                'fecha_actualizacion' => $now,
                            ]);
                        $productId = (int) $productId;
                    } else {
                        $productId = (int) DB::table('produc_productos')->insertGetId([
                            'id_negocio' => $businessId,
                            'id_categoria' => $categoryId,
                            'nombre' => $product['nombre'],
                            'descripcion' => $product['descripcion'],
                            'codigo' => $product['codigo'],
                            'fecha_creacion' => $now,
                            'fecha_actualizacion' => $now,
                            'estatus' => 'A',
                        ], 'id_producto');
                    }

                    DB::table('produc_sucursal_productos')->updateOrInsert(
                        [
                            'id_sucursal' => $branchId,
                            'id_producto' => $productId,
                        ],
                        [
                            'precio' => $product['precio'],
                            'disponible' => true,
                        ],
                    );
                }

                foreach ($entry['resenas'] ?? [] as $review) {
                    $reviewerId = $clientUserIds[$review['cliente']] ?? null;
                    if (! $reviewerId) {
                        continue;
                    }

                    $exists = DB::table('negocio_resenas')
                        ->where('id_negocio', $businessId)
                        ->where('id_usuario', $reviewerId)
                        ->whereNull('id_pedido')
                        ->exists();

                    if (! $exists) {
                        DB::table('negocio_resenas')->insert([
                            'id_pedido' => null,
                            'id_negocio' => $businessId,
                            'id_usuario' => $reviewerId,
                            'calificacion' => $review['calificacion'],
                            'comentario' => $review['comentario'],
                            'fecha_creacion' => $now->copy()->subDays($review['hace_dias'] ?? 3),
                        ]);
                    }
                }
            }
        });
    }

    /**
     * @return array<string, int>
     */
    private function ensureBusinessTypes(mixed $now): array
    {
        $names = ['Comida', 'Panadería', 'Cafetería', 'Servicios', 'Comercio local'];
        $map = [];

        foreach ($names as $name) {
            DB::table('catalo_tipos_negocio')->updateOrInsert(
                ['nombre' => $name],
                [
                    'fecha_actualizacion' => $now,
                    'estatus' => 'A',
                ],
            );

            $map[$name] = (int) DB::table('catalo_tipos_negocio')
                ->where('nombre', $name)
                ->value('id_tipo_negocio');
        }

        return $map;
    }

    /**
     * @return array<string, int>
     */
    private function ensurePaymentMethods(mixed $now): array
    {
        $methods = [
            'EFECTIVO' => 'Efectivo',
            'TRANSFERENCIA' => 'Transferencia bancaria',
        ];
        $map = [];

        foreach ($methods as $clave => $nombre) {
            DB::table('catalo_formas_pago')->updateOrInsert(
                ['clave' => $clave],
                [
                    'nombre' => $nombre,
                    'fecha_actualizacion' => $now,
                    'estatus' => 'A',
                ],
            );

            $map[$clave] = (int) DB::table('catalo_formas_pago')
                ->where('clave', $clave)
                ->value('id_forma_pago');
        }

        return $map;
    }

    /**
     * @return list<int>
     */
    private function ensureZones(mixed $now): array
    {
        $zones = [
            ['nombre' => 'Plan de Arroyos centro', 'codigo_postal' => '93695'],
            ['nombre' => 'Plan de Arroyos norte', 'codigo_postal' => '93695'],
            ['nombre' => 'Plan de Arroyos sur', 'codigo_postal' => '93695'],
        ];
        $ids = [];

        foreach ($zones as $zone) {
            $id = DB::table('catalo_zonas')
                ->where('nombre', $zone['nombre'])
                ->where('codigo_postal', $zone['codigo_postal'])
                ->value('id_zona');

            if (! $id) {
                $id = DB::table('catalo_zonas')->insertGetId([
                    'nombre' => $zone['nombre'],
                    'codigo_postal' => $zone['codigo_postal'],
                    'fecha_creacion' => $now,
                    'estatus' => 'A',
                ], 'id_zona');
            }

            $ids[] = (int) $id;
        }

        return $ids;
    }

    private function ensureRole(string $codigo, string $nombre, string $descripcion, mixed $now): int
    {
        DB::table('auth_roles')->updateOrInsert(
            ['codigo' => $codigo],
            [
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'fecha_actualizacion' => $now,
                'estatus' => 'A',
            ],
        );

        return (int) DB::table('auth_roles')->where('codigo', $codigo)->value('id_rol');
    }

    /**
     * @param  array<string, int>  $paymentMethodIds
     * @param  list<int>  $zoneIds
     */
    private function enrichCarniceriaEduardo(array $paymentMethodIds, array $zoneIds, mixed $now): void
    {
        $carniceria = DB::table('sistem_negocios')
            ->where('slug', 'carniceria-eduardo')
            ->first(['id_negocio']);

        if (! $carniceria) {
            return;
        }

        foreach ($paymentMethodIds as $paymentId) {
            DB::table('negocio_formas_pago')->insertOrIgnore([
                'id_negocio' => $carniceria->id_negocio,
                'id_forma_pago' => $paymentId,
            ]);
        }

        $branch = DB::table('sistem_sucursales')
            ->where('id_negocio', $carniceria->id_negocio)
            ->where('estatus', 'A')
            ->first(['id_sucursal', 'horario']);

        if (! $branch) {
            return;
        }

        if ($branch->horario === null) {
            DB::table('sistem_sucursales')
                ->where('id_sucursal', $branch->id_sucursal)
                ->update([
                    'horario' => json_encode(['texto' => 'Lun - Dom, 06:30 - 15:30'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'codigo_postal' => '93695',
                    'fecha_actualizacion' => $now,
                ]);
        }

        foreach ($zoneIds as $zoneId) {
            DB::table('negocio_sucursal_zonas')->insertOrIgnore([
                'id_sucursal' => $branch->id_sucursal,
                'id_zona' => $zoneId,
            ]);
        }
    }

    /**
     * @param  array{usuario: string, nombre: string, apellido_paterno: string, telefono: string, correo: string}  $data
     */
    private function ensureProviderUser(array $data, int $providerRoleId, mixed $now): int
    {
        $existingUser = DB::table('auth_usuarios as u')
            ->leftJoin('sistem_personas as p', 'p.id_persona', '=', 'u.id_persona')
            ->where('u.usuario', $data['usuario'])
            ->orWhere('p.correo', $data['correo'])
            ->orWhere('p.telefono', $data['telefono'])
            ->first(['u.id_usuario', 'u.id_persona']);

        if ($existingUser) {
            $userId = (int) $existingUser->id_usuario;
        } else {
            $personId = (int) DB::table('sistem_personas')->insertGetId([
                'nombre' => $data['nombre'],
                'apellido_paterno' => $data['apellido_paterno'],
                'telefono' => $data['telefono'],
                'correo' => $data['correo'],
                'fecha_creacion' => $now,
                'estatus' => 'A',
            ], 'id_persona');

            $userId = (int) DB::table('auth_usuarios')->insertGetId([
                'id_persona' => $personId,
                'usuario' => $data['usuario'],
                'contrasena' => Hash::make('Mercadiyos2026!'),
                'verificado' => true,
                'fecha_creacion' => $now,
                'estatus' => 'A',
            ], 'id_usuario');
        }

        DB::table('auth_usuario_roles')->insertOrIgnore([
            'id_usuario' => $userId,
            'id_rol' => $providerRoleId,
        ]);

        return $userId;
    }

    /**
     * @return array<string, int>
     */
    private function ensureClientReviewers(int $clientRoleId, mixed $now): array
    {
        $clients = [
            'anagarcia' => [
                'nombre' => 'Ana Sofía',
                'apellido_paterno' => 'García Hernández',
                'telefono' => '2321048811',
                'correo' => 'ana.garcia@mercadiyos.test',
            ],
            'luismendoza' => [
                'nombre' => 'Luis Fernando',
                'apellido_paterno' => 'Mendoza Ortiz',
                'telefono' => '2321094422',
                'correo' => 'luis.mendoza@mercadiyos.test',
            ],
            'valeriacruz' => [
                'nombre' => 'Valeria',
                'apellido_paterno' => 'Cruz Domínguez',
                'telefono' => '2321127733',
                'correo' => 'valeria.cruz@mercadiyos.test',
            ],
            'diegoramirez' => [
                'nombre' => 'Diego',
                'apellido_paterno' => 'Ramírez Vázquez',
                'telefono' => '2321156644',
                'correo' => 'diego.ramirez@mercadiyos.test',
            ],
        ];

        $ids = [];
        foreach ($clients as $username => $info) {
            $ids[$username] = $this->ensureProviderUser(
                ['usuario' => $username, ...$info],
                $clientRoleId,
                $now,
            );
        }

        return $ids;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function catalogDefinitions(): array
    {
        return [
            // =========================================================================
            // 1. NEGOCIOS EXISTENTES COMPLETADOS (Comercio local, Comida, Panadería, Cafetería)
            // =========================================================================
            [
                'slug' => 'abarrotes-emma',
                'nombre' => 'Abarrotes Emma',
                'tipo' => 'Comercio local',
                'descripcion' => 'Tienda de abarrotes de tradición familiar con frutas y verduras frescas de la región, lácteos de rancho, granos a granel y recargas.',
                'provider' => [
                    'usuario' => 'emmahernandez',
                    'nombre' => 'Emma',
                    'apellido_paterno' => 'Hernández Rivera',
                    'telefono' => '2261084101',
                    'correo' => 'emma.abarrotes@mercadiyos.local',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Tienda Centro',
                    'horario' => 'Lun - Dom, 07:00 - 21:30',
                    'direccion' => 'Calle Benito Juárez 32, Centro, Plan de Arroyos, Ver.',
                    'telefono' => '2261084101',
                    'latitud' => 19.893820,
                    'longitud' => -97.108910,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 15.00,
                    'pedido_minimo' => 80.00,
                    'autoriza_pedidos_automaticamente' => true,
                    'acepta_pedidos_programados' => false,
                ],
                'categorias' => ['Despensa básica', 'Frutas y verduras', 'Lácteos y agua'],
                'productos' => [
                    ['codigo' => 'EMMA-001', 'categoria' => 'Despensa básica', 'nombre' => 'Cono de huevo blanco (30 pzas)', 'descripcion' => 'Huevo fresco seleccionado de granja regional.', 'precio' => 92.00],
                    ['codigo' => 'EMMA-002', 'categoria' => 'Despensa básica', 'nombre' => 'Frijol negro veracruzano (1 kg)', 'descripcion' => 'Frijol limpio de cosecha reciente, rápida cocción.', 'precio' => 38.00],
                    ['codigo' => 'EMMA-003', 'categoria' => 'Despensa básica', 'nombre' => 'Aceite vegetal comestible (900 ml)', 'descripcion' => 'Botella de aceite vegetal para cocina diaria.', 'precio' => 42.00],
                    ['codigo' => 'EMMA-004', 'categoria' => 'Frutas y verduras', 'nombre' => 'Plátano macho de la sierra (1 kg)', 'descripcion' => 'Cosechado en parcelas de Plan de Arroyos.', 'precio' => 24.00],
                    ['codigo' => 'EMMA-005', 'categoria' => 'Frutas y verduras', 'nombre' => 'Jitomate saladet fresco (1 kg)', 'descripcion' => 'Firme y maduro para salsas y guisos.', 'precio' => 28.00],
                    ['codigo' => 'EMMA-006', 'categoria' => 'Lácteos y agua', 'nombre' => 'Queso fresco de aro artesanal (500 g)', 'descripcion' => 'Elaborado diariamente con leche entera de rancho.', 'precio' => 65.00],
                    ['codigo' => 'EMMA-007', 'categoria' => 'Lácteos y agua', 'nombre' => 'Garrafón de agua purificada (20 L, relleno)', 'descripcion' => 'Intercambio o relleno de garrafón a domicilio.', 'precio' => 22.00],
                ],
                'resenas' => [
                    ['cliente' => 'anagarcia', 'calificacion' => 5, 'comentario' => 'Siempre tienen verdura fresca y el queso de aro está riquísimo. Te llevan el mandado rápido.', 'hace_dias' => 5],
                    ['cliente' => 'luismendoza', 'calificacion' => 5, 'comentario' => 'Muy buen surtido desde temprano y excelente trato de doña Emma.', 'hace_dias' => 12],
                ],
            ],
            [
                'slug' => 'el-baul-del-pueblo',
                'nombre' => 'El Baúl del Pueblo',
                'tipo' => 'Comercio local',
                'descripcion' => 'Papelería escolar, mercería, artículos para fiestas, detalles personalizados y envoltura de regalos para toda ocasión.',
                'provider' => [
                    'usuario' => 'rodrigoluna_prov',
                    'nombre' => 'Elena',
                    'apellido_paterno' => 'Morales Luna',
                    'telefono' => '2261084102',
                    'correo' => 'baul.pueblo@mercadiyos.local',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Sucursal Parque',
                    'horario' => 'Lun - Sáb, 07:30 - 20:00 · Dom, 09:00 - 15:00',
                    'direccion' => 'Av. Independencia 18, frente a la primaria, Plan de Arroyos, Ver.',
                    'telefono' => '2261084102',
                    'latitud' => 19.893410,
                    'longitud' => -97.109540,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => false,
                    'acepta_devoluciones' => true,
                    'costo_envio' => 0.00,
                    'pedido_minimo' => 0.00,
                    'autoriza_pedidos_automaticamente' => false,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Útiles escolares', 'Regalos y envolturas', 'Mercería'],
                'productos' => [
                    ['codigo' => 'BAUL-001', 'categoria' => 'Útiles escolares', 'nombre' => 'Libreta profesional cosida 100 hojas', 'descripcion' => 'Raya, cuadro grande o cuadro chico, pasta resistente.', 'precio' => 36.00],
                    ['codigo' => 'BAUL-002', 'categoria' => 'Útiles escolares', 'nombre' => 'Caja de colores de madera (12 pzas)', 'descripcion' => 'Colores suaves y resistentes con sacapuntas incluido.', 'precio' => 58.00],
                    ['codigo' => 'BAUL-003', 'categoria' => 'Útiles escolares', 'nombre' => 'Paquete escolar de cartulinas y papel bond (5 pzas)', 'descripcion' => 'Blancas o de colores pastel para exposiciones.', 'precio' => 25.00],
                    ['codigo' => 'BAUL-004', 'categoria' => 'Regalos y envolturas', 'nombre' => 'Bolsa de regalo decorada con papel china y moño', 'descripcion' => 'Tamaño mediano lista para cumpleaños o bautizo.', 'precio' => 45.00],
                    ['codigo' => 'BAUL-005', 'categoria' => 'Regalos y envolturas', 'nombre' => 'Taza de cerámica con dulces surtidos', 'descripcion' => 'Detalle armado con celofán y tarjeta dedicatoria.', 'precio' => 115.00],
                    ['codigo' => 'BAUL-006', 'categoria' => 'Mercería', 'nombre' => 'Kit de costura básico (hilos, agujas y cierre)', 'descripcion' => 'Surtido de hilos básicos, agujas y botones de repuesto.', 'precio' => 40.00],
                ],
                'resenas' => [
                    ['cliente' => 'valeriacruz', 'calificacion' => 5, 'comentario' => 'Me salvaron con la lista de útiles de mis hijos y envuelven los regalos muy bonito.', 'hace_dias' => 8],
                ],
            ],
            [
                'slug' => 'antojitos-dona-lupita',
                'nombre' => 'Antojitos Doña Lupita',
                'tipo' => 'Comida',
                'descripcion' => 'Antojitos veracruzanos hechos al comal todos los días con masa nixtamalizada en casa, manteca criolla y salsas de molcajete.',
                'provider' => [
                    'usuario' => 'lupitasantos',
                    'nombre' => 'Guadalupe',
                    'apellido_paterno' => 'Santos Morales',
                    'telefono' => '2321201101',
                    'correo' => 'lupita.santos@mercadiyos.test',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Cenaduría Centro',
                    'horario' => 'Lun - Dom, 08:00 - 13:30 y 18:00 - 22:30',
                    'direccion' => 'Calle Miguel Hidalgo 14, a media cuadra del parque, Plan de Arroyos, Ver.',
                    'telefono' => '2321201101',
                    'latitud' => 19.893190,
                    'longitud' => -97.110180,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 15.00,
                    'pedido_minimo' => 60.00,
                    'autoriza_pedidos_automaticamente' => false,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Antojitos al comal', 'Especialidades de Atzalan', 'Bebidas tradicionales'],
                'productos' => [
                    ['codigo' => 'LUP-001', 'categoria' => 'Antojitos al comal', 'nombre' => 'Orden de 3 picadas sencillas', 'descripcion' => 'Con salsa roja, verde o de chile seco, cebolla y queso fresco.', 'precio' => 45.00],
                    ['codigo' => 'LUP-002', 'categoria' => 'Antojitos al comal', 'nombre' => 'Orden de 3 picadas con carne', 'descripcion' => 'Preparadas al momento con bistec, longaniza o pollo deshebrado.', 'precio' => 70.00],
                    ['codigo' => 'LUP-003', 'categoria' => 'Antojitos al comal', 'nombre' => 'Orden de 4 empanadas veracruzanas', 'descripcion' => 'Rellenas de queso de hebra, picadillo o pollo con crema y lechuga.', 'precio' => 60.00],
                    ['codigo' => 'LUP-004', 'categoria' => 'Antojitos al comal', 'nombre' => 'Gordita inflada de frijol negro o chicharrón (pza)', 'descripcion' => 'Servida con salsa casera, crema y queso rallado.', 'precio' => 22.00],
                    ['codigo' => 'LUP-005', 'categoria' => 'Especialidades de Atzalan', 'nombre' => 'Tazón de chileatole verde con elote', 'descripcion' => 'Receta tradicional serrana con epazote y trozos de elote tierno.', 'precio' => 55.00],
                    ['codigo' => 'LUP-006', 'categoria' => 'Bebidas tradicionales', 'nombre' => 'Jarro de café de olla con canela y piloncillo', 'descripcion' => 'Café de altura de Plan de Arroyos recién colado.', 'precio' => 25.00],
                    ['codigo' => 'LUP-007', 'categoria' => 'Bebidas tradicionales', 'nombre' => 'Agua fresca de naranja o jamaica (500 ml)', 'descripcion' => 'Preparada con fruta natural de temporada.', 'precio' => 20.00],
                ],
                'resenas' => [
                    ['cliente' => 'diegoramirez', 'calificacion' => 5, 'comentario' => 'Las picadas de salsa de chile seco y el chileatole saben a gloria, tortillas recién salidas del comal.', 'hace_dias' => 3],
                    ['cliente' => 'anagarcia', 'calificacion' => 5, 'comentario' => 'Llegó calientito a domicilio y muy bien servido.', 'hace_dias' => 9],
                ],
            ],
            [
                'slug' => 'panaderia-la-espiga-de-oro',
                'nombre' => 'Panadería La Espiga de Oro',
                'tipo' => 'Panadería',
                'descripcion' => 'Pan tradicional veracruzano horneado en horno de piedra cada mañana y tarde, repostería casera y pasteles sobre pedido.',
                'provider' => [
                    'usuario' => 'mateovega',
                    'nombre' => 'Mateo',
                    'apellido_paterno' => 'Vega Castillo',
                    'telefono' => '2321202202',
                    'correo' => 'mateo.vega@mercadiyos.test',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Horno Central',
                    'horario' => 'Lun - Dom, 06:30 - 21:00',
                    'direccion' => 'Calle 5 de Mayo 47, Barrio Centro, Plan de Arroyos, Ver.',
                    'telefono' => '2321202202',
                    'latitud' => 19.894250,
                    'longitud' => -97.107850,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 15.00,
                    'pedido_minimo' => 60.00,
                    'autoriza_pedidos_automaticamente' => true,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Pan dulce tradicional', 'Pan de sal', 'Pasteles y repostería'],
                'productos' => [
                    ['codigo' => 'ESP-001', 'categoria' => 'Pan dulce tradicional', 'nombre' => 'Canasta surtida de pan dulce (6 piezas)', 'descripcion' => 'Conchas de vainilla y chocolate, cuernitos, chilindrinas y orejas.', 'precio' => 65.00],
                    ['codigo' => 'ESP-002', 'categoria' => 'Pan dulce tradicional', 'nombre' => 'Concha artesanal de mantequilla (pieza)', 'descripcion' => 'Suave y esponjosa, horneada del día.', 'precio' => 12.00],
                    ['codigo' => 'ESP-003', 'categoria' => 'Pan dulce tradicional', 'nombre' => 'Bisquet o pan de requesón serrano (pieza)', 'descripcion' => 'Relleno tradicional ideal para acompañar el café.', 'precio' => 15.00],
                    ['codigo' => 'ESP-004', 'categoria' => 'Pan de sal', 'nombre' => 'Bolsa de 5 bolillos o teleras crujientes', 'descripcion' => 'Salidos del horno de piedra por la mañana y a las 5 pm.', 'precio' => 25.00],
                    ['codigo' => 'ESP-005', 'categoria' => 'Pasteles y repostería', 'nombre' => 'Pan de elote casero (molde mediano)', 'descripcion' => 'Elaborado con grano de elote tierno y queso crema.', 'precio' => 95.00],
                    ['codigo' => 'ESP-006', 'categoria' => 'Pasteles y repostería', 'nombre' => 'Pastel de tres leches con durazno y nuez (8-10 personas)', 'descripcion' => 'Bizcocho húmedo decorado con crema batida fresca.', 'precio' => 320.00],
                ],
                'resenas' => [
                    ['cliente' => 'valeriacruz', 'calificacion' => 5, 'comentario' => 'El olor a pan recién horneado a las 6 de la tarde no falla. El pan de elote es imperdible.', 'hace_dias' => 4],
                ],
            ],
            [
                'slug' => 'cafe-sierra-alta',
                'nombre' => 'Café Sierra Alta',
                'tipo' => 'Cafetería',
                'descripcion' => 'Barra de especialidad y tostador de café de altura cultivado a más de 1,000 metros en Plan de Arroyos. Bebidas calientes, frías y café por kilo.',
                'provider' => [
                    'usuario' => 'camilanavarro',
                    'nombre' => 'Camila',
                    'apellido_paterno' => 'Navarro Reyes',
                    'telefono' => '2321203303',
                    'correo' => 'camila.navarro@mercadiyos.test',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Barra Mirador',
                    'horario' => 'Mar - Dom, 08:30 - 21:00',
                    'direccion' => 'Portal del Parque Central s/n, Plan de Arroyos, Ver.',
                    'telefono' => '2321203303',
                    'latitud' => 19.892910,
                    'longitud' => -97.109880,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => true,
                    'costo_envio' => 15.00,
                    'pedido_minimo' => 70.00,
                    'autoriza_pedidos_automaticamente' => true,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Café caliente', 'Bebidas frías', 'Café tostado en bolsa', 'Repostería'],
                'productos' => [
                    ['codigo' => 'CAFE-001', 'categoria' => 'Café caliente', 'nombre' => 'Americano de altura (12 oz)', 'descripcion' => 'Extracción limpia con grano arábiga cosechado en la comunidad.', 'precio' => 35.00],
                    ['codigo' => 'CAFE-002', 'categoria' => 'Café caliente', 'nombre' => 'Capuchino cremoso o Latte vainilla (12 oz)', 'descripcion' => 'Espresso doble con leche vaporizada al momento.', 'precio' => 52.00],
                    ['codigo' => 'CAFE-003', 'categoria' => 'Bebidas frías', 'nombre' => 'Frappé de moka o café de la casa (16 oz)', 'descripcion' => 'Preparado con carga real de espresso y crema batida.', 'precio' => 62.00],
                    ['codigo' => 'CAFE-004', 'categoria' => 'Café tostado en bolsa', 'nombre' => 'Bolsa de café de altura tostado medio (500 g)', 'descripcion' => 'En grano o molido para cafetera, prensa o filtro. Cosecha local.', 'precio' => 135.00],
                    ['codigo' => 'CAFE-005', 'categoria' => 'Café tostado en bolsa', 'nombre' => 'Bolsa de café de altura selección especial (1 kg)', 'descripcion' => 'Notas a chocolate, piloncillo y cítricos de la región.', 'precio' => 250.00],
                    ['codigo' => 'CAFE-006', 'categoria' => 'Repostería', 'nombre' => 'Rebanada de panqué de plátano con nuez', 'descripcion' => 'Horneado en casa con plátano de la sierra.', 'precio' => 42.00],
                ],
                'resenas' => [
                    ['cliente' => 'luismendoza', 'calificacion' => 5, 'comentario' => 'El orgullo cafetalero del pueblo. Siempre llevo bolsas de medio kilo cuando visito a la familia.', 'hace_dias' => 6],
                ],
            ],

            // =========================================================================
            // 2. SERVICIOS Y OFICIOS LOCALES REALISTAS (Categoría Servicios)
            // =========================================================================
            [
                'slug' => 'plomeria-y-electricidad-don-hector',
                'nombre' => 'Plomería y Electricidad Don Héctor',
                'tipo' => 'Servicios',
                'descripcion' => 'Servicio técnico residencial y comercial: reparación de bombas de agua, fugas, tinacos, calentadores e instalaciones eléctricas seguras en todo Plan de Arroyos.',
                'provider' => [
                    'usuario' => 'hectorsalazar',
                    'nombre' => 'Héctor',
                    'apellido_paterno' => 'Salazar Peña',
                    'telefono' => '2321204404',
                    'correo' => 'hector.salazar@mercadiyos.test',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Taller y Atención a Domicilio',
                    'horario' => 'Lun - Sáb, 08:00 - 19:00 · Urgencias por WhatsApp',
                    'direccion' => 'Calle Emiliano Zapata 23, Barrio Norte, Plan de Arroyos, Ver.',
                    'telefono' => '2321204404',
                    'latitud' => 19.896420,
                    'longitud' => -97.106920,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 0.00,
                    'pedido_minimo' => 150.00,
                    'autoriza_pedidos_automaticamente' => false,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Plomería e hidráulica', 'Instalaciones eléctricas', 'Mantenimiento preventivo'],
                'productos' => [
                    ['codigo' => 'PLOM-001', 'categoria' => 'Plomería e hidráulica', 'nombre' => 'Visita de revisión y diagnóstico a domicilio', 'descripcion' => 'Revisión de fugas, presión de agua o fallas eléctricas (se toma a cuenta del trabajo).', 'precio' => 150.00],
                    ['codigo' => 'PLOM-002', 'categoria' => 'Plomería e hidráulica', 'nombre' => 'Reparación de fuga en tubería o llave mezcladora', 'descripcion' => 'Mano de obra en PVC, CPVC o cobre en baño, cocina o patio.', 'precio' => 250.00],
                    ['codigo' => 'PLOM-003', 'categoria' => 'Plomería e hidráulica', 'nombre' => 'Instalación o purgado de bomba de agua periférica', 'descripcion' => 'Conexión hidráulica, pichancha y revisión eléctrica de arranque.', 'precio' => 420.00],
                    ['codigo' => 'PLOM-004', 'categoria' => 'Mantenimiento preventivo', 'nombre' => 'Lavado y desinfección de tinaco hasta 1,100 L', 'descripcion' => 'Incluye revisión de flotador, jarro de aire y válvula check.', 'precio' => 380.00],
                    ['codigo' => 'PLOM-005', 'categoria' => 'Instalaciones eléctricas', 'nombre' => 'Cambio de contactos, apagadores o lámparas (hasta 3 pzas)', 'descripcion' => 'Revisión de polaridad y fijación segura en muro o plafón.', 'precio' => 220.00],
                    ['codigo' => 'PLOM-006', 'categoria' => 'Instalaciones eléctricas', 'nombre' => 'Revisión de corto circuito y centro de carga', 'descripcion' => 'Diagnóstico de pastillas térmicas y balanceo básico de línea.', 'precio' => 350.00],
                ],
                'resenas' => [
                    ['cliente' => 'diegoramirez', 'calificacion' => 5, 'comentario' => 'Don Héctor vino el mismo día a arreglar la bomba del agua y dejó todo limpio y funcionando al cien.', 'hace_dias' => 7],
                ],
            ],
            [
                'slug' => 'ciber-y-tramites-el-mirador',
                'nombre' => 'Ciber y Trámites El Mirador',
                'tipo' => 'Servicios',
                'descripcion' => 'Centro digital comunitario: impresiones a color, escaneo, descarga de actas certificadas, CURP, recibos CFE, citas gubernamentales, enmicados y captura de documentos.',
                'provider' => [
                    'usuario' => 'patriciaaguilar',
                    'nombre' => 'Patricia',
                    'apellido_paterno' => 'Aguilar León',
                    'telefono' => '2321205505',
                    'correo' => 'patricia.aguilar@mercadiyos.test',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Módulo Centro',
                    'horario' => 'Lun - Sáb, 08:00 - 20:30 · Dom, 09:00 - 14:00',
                    'direccion' => 'Calle Venustiano Carranza 9, Centro, Plan de Arroyos, Ver.',
                    'telefono' => '2321205505',
                    'latitud' => 19.892680,
                    'longitud' => -97.109120,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => false,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 0.00,
                    'pedido_minimo' => 0.00,
                    'autoriza_pedidos_automaticamente' => true,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Trámites digitales', 'Impresión y copiado', 'Acabados y oficina'],
                'productos' => [
                    ['codigo' => 'CIB-001', 'categoria' => 'Trámites digitales', 'nombre' => 'Consulta e impresión de CURP actualizada', 'descripcion' => 'Formato oficial vigente impreso en láser en papel bond.', 'precio' => 15.00],
                    ['codigo' => 'CIB-002', 'categoria' => 'Trámites digitales', 'nombre' => 'Trámite de Acta de Nacimiento certificada (gestión + impresión)', 'descripcion' => 'Búsqueda en plataforma oficial, pago de derechos aparte según estado e impresión color.', 'precio' => 45.00],
                    ['codigo' => 'CIB-003', 'categoria' => 'Trámites digitales', 'nombre' => 'Descarga e impresión de recibo CFE o constancia de citas', 'descripcion' => 'Apoyo para agendar cita INE, SAT o becas escolares.', 'precio' => 25.00],
                    ['codigo' => 'CIB-004', 'categoria' => 'Impresión y copiado', 'nombre' => 'Paquete de 10 impresiones blanco y negro por WhatsApp', 'descripcion' => 'Envía tu archivo PDF o Word y pasa solo a recoger.', 'precio' => 20.00],
                    ['codigo' => 'CIB-005', 'categoria' => 'Impresión y copiado', 'nombre' => 'Impresión a color o papel fotográfico tamaño carta', 'descripcion' => 'Alta resolución para tareas, portadas o fotografías.', 'precio' => 18.00],
                    ['codigo' => 'CIB-006', 'categoria' => 'Acabados y oficina', 'nombre' => 'Enmicado rígido tamaño credencial o carta', 'descripcion' => 'Protección térmica duradera para documentos oficiales.', 'precio' => 25.00],
                    ['codigo' => 'CIB-007', 'categoria' => 'Acabados y oficina', 'nombre' => 'Engargolado plástico con pastas transparentes (hasta 80 hojas)', 'descripcion' => 'Ideal para guías escolares, manuales y reportes.', 'precio' => 35.00],
                ],
                'resenas' => [
                    ['cliente' => 'anagarcia', 'calificacion' => 5, 'comentario' => 'Le mando mis archivos por WhatsApp y cuando paso ya están impresos y engargolados. Súper práctico.', 'hace_dias' => 2],
                ],
            ],
            [
                'slug' => 'taller-mecanico-y-motos-los-pinos',
                'nombre' => 'Taller Mecánico y Motos Los Pinos',
                'tipo' => 'Servicios',
                'descripcion' => 'Mecánica general para motocicletas de trabajo, camionetas y automóviles. Afinaciones, frenos, sistema eléctrico, vulcanizadora y auxilio mecánico en caminos de la sierra.',
                'provider' => [
                    'usuario' => 'ramoncastro',
                    'nombre' => 'Ramón',
                    'apellido_paterno' => 'Castro Jiménez',
                    'telefono' => '2261084103',
                    'correo' => 'taller.lospinos@mercadiyos.local',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Taller Salida a Tlapacoyan',
                    'horario' => 'Lun - Sáb, 08:00 - 18:30',
                    'direccion' => 'Salida a Tlapacoyan km 0.5, Plan de Arroyos, Ver.',
                    'telefono' => '2261084103',
                    'latitud' => 19.898150,
                    'longitud' => -97.098420,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 50.00,
                    'pedido_minimo' => 80.00,
                    'autoriza_pedidos_automaticamente' => false,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Servicio de motocicletas', 'Mecánica automotriz', 'Llantas y auxilio vial'],
                'productos' => [
                    ['codigo' => 'PIN-001', 'categoria' => 'Servicio de motocicletas', 'nombre' => 'Afinación completa para moto 125cc - 250cc (mano de obra + bujía)', 'descripcion' => 'Lavado de carburador, ajuste de punterías, lubricación de cadena y cambio de aceite.', 'precio' => 320.00],
                    ['codigo' => 'PIN-002', 'categoria' => 'Servicio de motocicletas', 'nombre' => 'Ajuste y cambio de balatas para motocicleta', 'descripcion' => 'Revisión de tambor o disco y tensado de chicotes.', 'precio' => 140.00],
                    ['codigo' => 'PIN-003', 'categoria' => 'Mecánica automotriz', 'nombre' => 'Servicio de cambio de aceite y filtro (mano de obra)', 'descripcion' => 'Para auto o camioneta pickup de trabajo, incluye revisión de niveles.', 'precio' => 180.00],
                    ['codigo' => 'PIN-004', 'categoria' => 'Mecánica automotriz', 'nombre' => 'Diagnóstico por escáner automotriz OBD2', 'descripcion' => 'Lectura de códigos de falla de motor y sensores.', 'precio' => 250.00],
                    ['codigo' => 'PIN-005', 'categoria' => 'Llantas y auxilio vial', 'nombre' => 'Desponchado y parche vulcanizado de llanta', 'descripcion' => 'Para moto, auto o camioneta con calibración de aire.', 'precio' => 80.00],
                    ['codigo' => 'PIN-006', 'categoria' => 'Llantas y auxilio vial', 'nombre' => 'Auxilio mecánico o paso de corriente en zona local', 'descripcion' => 'Traslado del mecánico dentro de Plan de Arroyos para arranque o emergencia.', 'precio' => 220.00],
                ],
                'resenas' => [
                    ['cliente' => 'luismendoza', 'calificacion' => 5, 'comentario' => 'Honestos con el diagnóstico y dejan muy bien afinadas las motos para subir a la parcela.', 'hace_dias' => 11],
                ],
            ],
            [
                'slug' => 'estetica-y-barberia-brisa-de-la-sierra',
                'nombre' => 'Estética y Barbería Brisa de la Sierra',
                'tipo' => 'Servicios',
                'descripcion' => 'Cortes modernos y clásicos para caballero, dama y niños, diseño de barba con toalla caliente, tintes, depilación facial y peinados para eventos sociales.',
                'provider' => [
                    'usuario' => 'marisolflores',
                    'nombre' => 'Marisol',
                    'apellido_paterno' => 'Flores Cortés',
                    'telefono' => '2261084104',
                    'correo' => 'brisa.estetica@mercadiyos.local',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Salón Principal',
                    'horario' => 'Lun - Sáb, 09:30 - 19:30 · Dom con cita previa',
                    'direccion' => 'Calle Ignacio Allende 21, Centro, Plan de Arroyos, Ver.',
                    'telefono' => '2261084104',
                    'latitud' => 19.893640,
                    'longitud' => -97.111240,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => false,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 0.00,
                    'pedido_minimo' => 0.00,
                    'autoriza_pedidos_automaticamente' => false,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Barbería y caballero', 'Estética y dama', 'Peinados y eventos'],
                'productos' => [
                    ['codigo' => 'BRI-001', 'categoria' => 'Barbería y caballero', 'nombre' => 'Corte de caballero clásico o desvanecido (fade)', 'descripcion' => 'Incluye delineado con navaja y gel o cera de peinado.', 'precio' => 85.00],
                    ['codigo' => 'BRI-002', 'categoria' => 'Barbería y caballero', 'nombre' => 'Corte de cabello + arreglo de barba con toalla caliente', 'descripcion' => 'Perfilado completo, bálsamo hidratante y loción refrescante.', 'precio' => 140.00],
                    ['codigo' => 'BRI-003', 'categoria' => 'Barbería y caballero', 'nombre' => 'Corte escolar infantil (niño o niña)', 'descripcion' => 'Atención paciente para regreso a clases o diario.', 'precio' => 70.00],
                    ['codigo' => 'BRI-004', 'categoria' => 'Estética y dama', 'nombre' => 'Corte de dama en capas o despunte + secado', 'descripcion' => 'Lavado ligero, corte personalizado y modelado básico.', 'precio' => 120.00],
                    ['codigo' => 'BRI-005', 'categoria' => 'Estética y dama', 'nombre' => 'Diseño y perfilado de ceja + bozo', 'descripcion' => 'Con cera tibia suave y gel calmante de aloe.', 'precio' => 75.00],
                    ['codigo' => 'BRI-006', 'categoria' => 'Peinados y eventos', 'nombre' => 'Peinado social o alaciado exprés para fiesta', 'descripcion' => 'Ideal para graduaciones, bodas, bautizos y fiestas patronales.', 'precio' => 240.00],
                ],
                'resenas' => [
                    ['cliente' => 'valeriacruz', 'calificacion' => 5, 'comentario' => 'Muy limpio el salón y Marisol atiende puntual cuando agendas por WhatsApp.', 'hace_dias' => 6],
                ],
            ],
            [
                'slug' => 'costureria-y-composturas-dona-carmen',
                'nombre' => 'Costurería y Composturas Doña Carmen',
                'tipo' => 'Servicios',
                'descripcion' => 'Taller de costura tradicional: composturas de ropa, cambio de cierres, ajuste de uniformes escolares, mantelería y confección sobre medida.',
                'provider' => [
                    'usuario' => 'carmenvelazquez',
                    'nombre' => 'María del Carmen',
                    'apellido_paterno' => 'Velázquez Soto',
                    'telefono' => '2261084105',
                    'correo' => 'costureria.carmen@mercadiyos.local',
                ],
                'formas_pago' => ['EFECTIVO'],
                'sucursal' => [
                    'nombre' => 'Taller Barrio Sur',
                    'horario' => 'Lun - Sáb, 09:00 - 18:00',
                    'direccion' => 'Calle José María Morelos 56, Barrio Sur, Plan de Arroyos, Ver.',
                    'telefono' => '2261084105',
                    'latitud' => 19.891350,
                    'longitud' => -97.110620,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => false,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 0.00,
                    'pedido_minimo' => 0.00,
                    'autoriza_pedidos_automaticamente' => false,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Composturas rápidas', 'Uniformes y confección'],
                'productos' => [
                    ['codigo' => 'COST-001', 'categoria' => 'Composturas rápidas', 'nombre' => 'Subida de bastilla en pantalón de mezclilla o vestir', 'descripcion' => 'Acabado original o puntada invisible, entrega el mismo día o al siguiente.', 'precio' => 50.00],
                    ['codigo' => 'COST-002', 'categoria' => 'Composturas rápidas', 'nombre' => 'Cambio de cierre en pantalón o falda (incluye cierre)', 'descripcion' => 'Cierre metálico reforzado o de nylon al tono de la prenda.', 'precio' => 75.00],
                    ['codigo' => 'COST-003', 'categoria' => 'Composturas rápidas', 'nombre' => 'Cambio de cierre largo en chamarra o mochila escolar', 'descripcion' => 'Costura reforzada resistente al uso diario.', 'precio' => 110.00],
                    ['codigo' => 'COST-004', 'categoria' => 'Uniformes y confección', 'nombre' => 'Ajuste de cintura o entallado de uniforme escolar', 'descripcion' => 'Para camisa, blusa, jumper o pantalón escolar.', 'precio' => 65.00],
                    ['codigo' => 'COST-005', 'categoria' => 'Uniformes y confección', 'nombre' => 'Confección de falda, blusa o mandil sobre medida (mano de obra)', 'descripcion' => 'Trae tu tela y tomamos medidas en el taller.', 'precio' => 220.00],
                ],
                'resenas' => [
                    ['cliente' => 'anagarcia', 'calificacion' => 5, 'comentario' => 'Trabajo súper prolijo en los uniformes y las bastillas quedan como de fábrica.', 'hace_dias' => 14],
                ],
            ],
            [
                'slug' => 'fletes-y-mudanzas-sierra-norte',
                'nombre' => 'Fletes y Mudanzas Sierra Norte',
                'tipo' => 'Servicios',
                'descripcion' => 'Transporte de carga ligera en camioneta estaquitas y redilas: mudanzas, acarreo de materiales, muebles, electrodomésticos y cosecha hacia Tlapacoyan, Atzalan y Martínez de la Torre.',
                'provider' => [
                    'usuario' => 'arturodominguez',
                    'nombre' => 'Arturo',
                    'apellido_paterno' => 'Domínguez Lara',
                    'telefono' => '2261084106',
                    'correo' => 'fletes.sierranorte@mercadiyos.local',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Base Plan de Arroyos',
                    'horario' => 'Lun - Dom, 06:00 - 20:00',
                    'direccion' => 'Av. Independencia 210, esquina Camino Real, Plan de Arroyos, Ver.',
                    'telefono' => '2261084106',
                    'latitud' => 19.895880,
                    'longitud' => -97.102150,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 0.00,
                    'pedido_minimo' => 150.00,
                    'autoriza_pedidos_automaticamente' => false,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Fletes locales', 'Viajes regionales y cosecha'],
                'productos' => [
                    ['codigo' => 'FLET-001', 'categoria' => 'Fletes locales', 'nombre' => 'Flete local dentro de Plan de Arroyos (muebles o materiales)', 'descripcion' => 'Traslado punto a punto en camioneta de redilas dentro de la localidad.', 'precio' => 180.00],
                    ['codigo' => 'FLET-002', 'categoria' => 'Fletes locales', 'nombre' => 'Mudanza local con apoyo de carga y descarga', 'descripcion' => 'Incluye chofer, ayudante, lonas protectoras y amarre seguro.', 'precio' => 450.00],
                    ['codigo' => 'FLET-003', 'categoria' => 'Viajes regionales y cosecha', 'nombre' => 'Acarreo de cosecha de café o cítricos de parcela al beneficio', 'descripcion' => 'Capacidad hasta 1.5 toneladas en caminos rurales de la zona.', 'precio' => 380.00],
                    ['codigo' => 'FLET-004', 'categoria' => 'Viajes regionales y cosecha', 'nombre' => 'Viaje especial de carga Plan de Arroyos ↔ Tlapacoyan', 'descripcion' => 'Recolección de mercancía, muebles o insumos agrícolas.', 'precio' => 750.00],
                ],
                'resenas' => [
                    ['cliente' => 'diegoramirez', 'calificacion' => 5, 'comentario' => 'Muy cuidadosos al amarrar los muebles con lona por si llueve en el camino. Puntuales.', 'hace_dias' => 10],
                ],
            ],

            // =========================================================================
            // 3. NEGOCIOS ADICIONALES DE COMIDA Y COMERCIO LOCAL
            // =========================================================================
            [
                'slug' => 'cocina-economica-el-fogon-serrano',
                'nombre' => 'Cocina Económica El Fogón Serrano',
                'tipo' => 'Comida',
                'descripcion' => 'Comida casera del día con sazón de leña: caldos de gallina criolla, mole tradicional de Atzalan, cecina con enchiladas y tortillas recién echadas.',
                'provider' => [
                    'usuario' => 'rociojuarez',
                    'nombre' => 'Rocío',
                    'apellido_paterno' => 'Juárez Márquez',
                    'telefono' => '2261084107',
                    'correo' => 'fogon.serrano@mercadiyos.local',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Comedor Centro',
                    'horario' => 'Lun - Sáb, 09:00 - 17:00',
                    'direccion' => 'Calle Francisco I. Madero 29, Centro, Plan de Arroyos, Ver.',
                    'telefono' => '2261084107',
                    'latitud' => 19.892450,
                    'longitud' => -97.108220,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 15.00,
                    'pedido_minimo' => 75.00,
                    'autoriza_pedidos_automaticamente' => false,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Comida del día', 'Platos fuertes', 'Aguas frescas'],
                'productos' => [
                    ['codigo' => 'FOG-001', 'categoria' => 'Comida del día', 'nombre' => 'Comida corrida completa del día', 'descripcion' => 'Incluye sopa o arroz, guisado a elegir, frijoles de la olla, tortillas a mano y vaso de agua.', 'precio' => 85.00],
                    ['codigo' => 'FOG-002', 'categoria' => 'Platos fuertes', 'nombre' => 'Caldo de gallina de rancho con arroz y verduras', 'descripcion' => 'Servido bien caliente con yerbabuena, cebolla, chile verde y tortillas.', 'precio' => 95.00],
                    ['codigo' => 'FOG-003', 'categoria' => 'Platos fuertes', 'nombre' => 'Pieza de pollo en mole tradicional de Atzalan', 'descripcion' => 'Acompañado de arroz rojo casero y tortillas recién hechas.', 'precio' => 105.00],
                    ['codigo' => 'FOG-004', 'categoria' => 'Platos fuertes', 'nombre' => 'Cecina serrana con 3 enchiladas y frijoles refritos', 'descripcion' => 'Porción generosa con aguacate, crema y queso fresco.', 'precio' => 125.00],
                    ['codigo' => 'FOG-005', 'categoria' => 'Aguas frescas', 'nombre' => 'Jarra de agua de maracuyá o limón con chía (1 L)', 'descripcion' => 'Fruta natural de la región ligeramente endulzada.', 'precio' => 38.00],
                ],
                'resenas' => [
                    ['cliente' => 'luismendoza', 'calificacion' => 5, 'comentario' => 'La comida corrida es abundante y casera, sabe igual que en casa y llega a tiempo.', 'hace_dias' => 3],
                ],
            ],
            [
                'slug' => 'taqueria-y-barbacoa-el-plan',
                'nombre' => 'Taquería y Barbacoa El Plan',
                'tipo' => 'Comida',
                'descripcion' => 'Tacos al pastor en trompo de carbón, suadero y longaniza todas las noches, además de barbacoa de borrego en penca de maguey sábados y domingos.',
                'provider' => [
                    'usuario' => 'javierortega',
                    'nombre' => 'Javier',
                    'apellido_paterno' => 'Ortega Báez',
                    'telefono' => '2261084108',
                    'correo' => 'taqueria.elplan@mercadiyos.local',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Sucursal Avenida',
                    'horario' => 'Mié - Lun, 17:30 - 23:30 · Barbacoa Sáb y Dom 07:30 - 14:00',
                    'direccion' => 'Av. Independencia 88, Centro, Plan de Arroyos, Ver.',
                    'telefono' => '2261084108',
                    'latitud' => 19.895120,
                    'longitud' => -97.104680,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 15.00,
                    'pedido_minimo' => 70.00,
                    'autoriza_pedidos_automaticamente' => false,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Tacos y gringas', 'Barbacoa de fin de semana', 'Bebidas'],
                'productos' => [
                    ['codigo' => 'TAQ-001', 'categoria' => 'Tacos y gringas', 'nombre' => 'Orden de 5 tacos al pastor con piña', 'descripcion' => 'Con cilantro, cebolla, limones y salsas taqueras.', 'precio' => 65.00],
                    ['codigo' => 'TAQ-002', 'categoria' => 'Tacos y gringas', 'nombre' => 'Orden de 5 tacos de suadero o longaniza local', 'descripcion' => 'En doble tortilla taquera recién calentada.', 'precio' => 70.00],
                    ['codigo' => 'TAQ-003', 'categoria' => 'Tacos y gringas', 'nombre' => 'Gringa grande de pastor con queso de hebra', 'descripcion' => 'Dos tortillas de harina doradas al comal con queso fundido.', 'precio' => 55.00],
                    ['codigo' => 'TAQ-004', 'categoria' => 'Barbacoa de fin de semana', 'nombre' => 'Cuarto de barbacoa de borrego (250 g)', 'descripcion' => 'Incluye tortillas calientes, salsa borracha, cebolla y limones.', 'precio' => 135.00],
                    ['codigo' => 'TAQ-005', 'categoria' => 'Barbacoa de fin de semana', 'nombre' => 'Plato de consomé de borrego con garbanzo y arroz', 'descripcion' => 'Bien concentrado con chile picado y yerbabuena.', 'precio' => 45.00],
                    ['codigo' => 'TAQ-006', 'categoria' => 'Bebidas', 'nombre' => 'Agua de horchata casera con canela (500 ml)', 'descripcion' => 'Fresca para acompañar tus tacos.', 'precio' => 22.00],
                ],
                'resenas' => [
                    ['cliente' => 'diegoramirez', 'calificacion' => 5, 'comentario' => 'La barbacoa de los domingos se acaba temprano de lo buena que está, y en la noche los de pastor no fallan.', 'hace_dias' => 1],
                ],
            ],
            [
                'slug' => 'ferreteria-y-materiales-el-cafetal',
                'nombre' => 'Ferretería y Materiales El Cafetal',
                'tipo' => 'Comercio local',
                'descripcion' => 'Herramientas para el hogar y el campo cafetalero: machetes, mangueras, conexiones hidráulicas, material eléctrico, pintura, impermeabilizantes y costales de cosecha.',
                'provider' => [
                    'usuario' => 'gustavoperez',
                    'nombre' => 'Gustavo',
                    'apellido_paterno' => 'Pérez Méndez',
                    'telefono' => '2261084109',
                    'correo' => 'ferreteria.elcafetal@mercadiyos.local',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Matriz Av. Independencia',
                    'horario' => 'Lun - Sáb, 07:30 - 19:00 · Dom, 08:00 - 14:00',
                    'direccion' => 'Av. Independencia 112, Plan de Arroyos, Ver.',
                    'telefono' => '2261084109',
                    'latitud' => 19.896050,
                    'longitud' => -97.095800,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => true,
                    'costo_envio' => 20.00,
                    'pedido_minimo' => 100.00,
                    'autoriza_pedidos_automaticamente' => true,
                    'acepta_pedidos_programados' => true,
                ],
                'categorias' => ['Campo y cafetal', 'Plomería y electricidad', 'Herramientas y pintura'],
                'productos' => [
                    ['codigo' => 'FERR-001', 'categoria' => 'Campo y cafetal', 'nombre' => 'Machete cinta 22 pulgadas acero templado', 'descripcion' => 'Cacha ergonómica remachada para limpia de huerta y cafetal.', 'precio' => 145.00],
                    ['codigo' => 'FERR-002', 'categoria' => 'Campo y cafetal', 'nombre' => 'Paquete de 10 costales de rafia reforzados (50 kg)', 'descripcion' => 'Resistentes a la humedad para corte y traslado de cosecha.', 'precio' => 90.00],
                    ['codigo' => 'FERR-003', 'categoria' => 'Campo y cafetal', 'nombre' => 'Rollo de manguera reforzada 1/2 pulgada (20 m)', 'descripcion' => 'Con conexiones metálicas listas para jardín o patio.', 'precio' => 235.00],
                    ['codigo' => 'FERR-004', 'categoria' => 'Plomería y electricidad', 'nombre' => 'Paquete de 3 focos LED ahorradores 12W luz blanca', 'descripcion' => 'Iluminación equivalente a 75W con bajo consumo.', 'precio' => 85.00],
                    ['codigo' => 'FERR-005', 'categoria' => 'Plomería y electricidad', 'nombre' => 'Kit básico de reparación PVC (pegamento 125 ml + cinta teflón + lija)', 'descripcion' => 'Para reparaciones domésticas rápidas de tubería hidráulica.', 'precio' => 78.00],
                    ['codigo' => 'FERR-006', 'categoria' => 'Herramientas y pintura', 'nombre' => 'Galón de pintura vinílica lavable blanca (4 L)', 'descripcion' => 'Para interiores y exteriores, buen rendimiento y secado rápido.', 'precio' => 295.00],
                ],
                'resenas' => [
                    ['cliente' => 'luismendoza', 'calificacion' => 5, 'comentario' => 'Tienen de todo para el campo y la casa sin tener que bajar hasta Tlapacoyan.', 'hace_dias' => 15],
                ],
            ],
            [
                'slug' => 'farmacia-y-botica-san-jose',
                'nombre' => 'Farmacia y Botica San José',
                'tipo' => 'Comercio local',
                'descripcion' => 'Medicamentos genéricos y de patente de venta libre, material de curación, cuidado del bebé, sueros orales y servicio de toma de presión arterial y glucosa.',
                'provider' => [
                    'usuario' => 'silviatrejo',
                    'nombre' => 'Silvia',
                    'apellido_paterno' => 'Trejo Cano',
                    'telefono' => '2261084110',
                    'correo' => 'farmacia.sanjose@mercadiyos.local',
                ],
                'formas_pago' => ['EFECTIVO', 'TRANSFERENCIA'],
                'sucursal' => [
                    'nombre' => 'Sucursal Centro',
                    'horario' => 'Lun - Dom, 07:30 - 22:00',
                    'direccion' => 'Calle Benito Juárez 7, junto a la parada principal, Plan de Arroyos, Ver.',
                    'telefono' => '2261084110',
                    'latitud' => 19.893310,
                    'longitud' => -97.109210,
                    'codigo_postal' => '93695',
                ],
                'configuracion' => [
                    'acepta_pedidos' => true,
                    'entrega_domicilio' => true,
                    'acepta_devoluciones' => false,
                    'costo_envio' => 15.00,
                    'pedido_minimo' => 50.00,
                    'autoriza_pedidos_automaticamente' => true,
                    'acepta_pedidos_programados' => false,
                ],
                'categorias' => ['Botiquín y curación', 'Hidratación y bienestar', 'Servicios básicos de salud'],
                'productos' => [
                    ['codigo' => 'FARM-001', 'categoria' => 'Botiquín y curación', 'nombre' => 'Kit de curación familiar (alcohol, gasas estériles, venda y cinta)', 'descripcion' => 'Indispensable para primeros auxilios en el hogar.', 'precio' => 98.00],
                    ['codigo' => 'FARM-002', 'categoria' => 'Botiquín y curación', 'nombre' => 'Termómetro digital clínico de punta flexible', 'descripcion' => 'Lectura rápida con alarma sonora y estuche protector.', 'precio' => 85.00],
                    ['codigo' => 'FARM-003', 'categoria' => 'Hidratación y bienestar', 'nombre' => 'Suero rehidratante oral (botella 625 ml, sabores surtidos)', 'descripcion' => 'Coco, manzana, fresa o uva para hidratación inmediata.', 'precio' => 26.00],
                    ['codigo' => 'FARM-004', 'categoria' => 'Hidratación y bienestar', 'nombre' => 'Paquete de pañales infantiles etapa mediana (14 pzas)', 'descripcion' => 'Suaves y absorbentes con cintas elásticas.', 'precio' => 76.00],
                    ['codigo' => 'FARM-005', 'categoria' => 'Servicios básicos de salud', 'nombre' => 'Toma de presión arterial y oximetría en mostrador', 'descripcion' => 'Con registro en tarjeta de control personal.', 'precio' => 20.00],
                    ['codigo' => 'FARM-006', 'categoria' => 'Servicios básicos de salud', 'nombre' => 'Prueba capilar de glucosa con tira reactiva nueva', 'descripcion' => 'Material estéril desechable y entrega inmediata del resultado.', 'precio' => 35.00],
                ],
                'resenas' => [
                    ['cliente' => 'valeriacruz', 'calificacion' => 5, 'comentario' => 'Abren hasta tarde y te llevan sueros o cosas de farmacia a domicilio cuando tienes a alguien enfermo en casa.', 'hace_dias' => 5],
                ],
            ],
        ];
    }
}
