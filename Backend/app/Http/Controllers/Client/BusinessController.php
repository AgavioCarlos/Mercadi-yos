<?php

namespace App\Http\Controllers\Client;

use App\Domain\Businesses\BusinessNotices;
use App\Domain\Insights\BusinessInsights;
use App\Domain\Orders\Actions\CreateOrder;
use App\Domain\Plans\BusinessPlan;
use App\Events\PedidoSolicitado;
use App\Http\Controllers\Controller;
use App\Support\WeeklySchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BusinessController extends Controller
{
    public function showBusiness(Request $request, string $slug, BusinessPlan $plan, BusinessInsights $insights, BusinessNotices $notices): Response
    {
        $business = DB::table('sistem_negocios as negocios')
            ->join('catalo_tipos_negocio as tipos', 'tipos.id_tipo_negocio', '=', 'negocios.id_tipo_negocio')
            ->where('negocios.slug', $slug)
            ->where('negocios.estatus', 'A')
            ->select(['negocios.id_negocio as id', 'negocios.nombre', 'negocios.descripcion', 'negocios.logo_url', 'negocios.menu_imagen_url', 'negocios.slug', 'tipos.nombre as tipo'])
            ->first();

        abort_unless($business !== null, 404);

        $insights->recordView((int) $business->id, $request);

        $zones = DB::table('negocio_sucursal_zonas as sz')
            ->join('catalo_zonas as zonas', 'zonas.id_zona', '=', 'sz.id_zona')
            ->join('sistem_sucursales as sucursales', 'sucursales.id_sucursal', '=', 'sz.id_sucursal')
            ->where('sucursales.id_negocio', $business->id)
            ->orderBy('zonas.nombre')
            ->get(['sz.id_sucursal', 'zonas.nombre'])
            ->groupBy('id_sucursal')
            ->map(fn ($rows) => $rows->pluck('nombre')->unique()->values());

        $branches = DB::table('sistem_sucursales as sucursales')
            ->leftJoin('negocio_sucursal_configuracion as config', 'config.id_sucursal', '=', 'sucursales.id_sucursal')
            ->where('sucursales.id_negocio', $business->id)
            ->where('sucursales.estatus', 'A')
            ->orderBy('sucursales.nombre')
            ->get([
                'sucursales.id_sucursal as id',
                'sucursales.nombre',
                'sucursales.horario',
                'sucursales.direccion',
                'sucursales.codigo_postal',
                'sucursales.telefono',
                'sucursales.latitud',
                'sucursales.longitud',
                DB::raw('COALESCE(config.entrega_domicilio, false) as entrega_domicilio'),
                DB::raw('COALESCE(config.costo_envio, 0) as costo_envio'),
                DB::raw('COALESCE(config.pedido_minimo, 0) as pedido_minimo'),
            ])
            ->map(function (object $branch) use ($zones): object {
                $schedule = WeeklySchedule::fromStored($branch->horario);
                $branch->horario = $schedule['texto'];
                $branch->horario_dias = $schedule['dias'];
                $branch->entrega_domicilio = (bool) $branch->entrega_domicilio;
                $branch->costo_envio = (float) $branch->costo_envio;
                $branch->pedido_minimo = (float) $branch->pedido_minimo;
                $branch->latitud = $branch->latitud !== null ? (float) $branch->latitud : null;
                $branch->longitud = $branch->longitud !== null ? (float) $branch->longitud : null;
                $branch->zonas = $zones[$branch->id] ?? [];

                return $branch;
            });

        $products = DB::table('produc_sucursal_productos as sp')
            ->join('produc_productos as productos', 'productos.id_producto', '=', 'sp.id_producto')
            ->leftJoin('produc_categorias as categorias', 'categorias.id_categoria', '=', 'productos.id_categoria')
            ->where('productos.id_negocio', $business->id)
            ->where('productos.estatus', 'A')
            ->where('productos.oculto_por_plan', false)
            ->where('sp.disponible', true)
            ->orderBy('categorias.orden')
            ->orderBy('productos.nombre')
            ->get([
                'sp.id_sucursal as branch_id',
                'productos.id_producto as id',
                'productos.nombre',
                'productos.descripcion',
                'productos.agotado_hasta',
                'sp.precio',
                DB::raw("COALESCE(categorias.nombre, 'General') as categoria"),
            ]);

        $primaryImages = DB::table('produc_imagenes')
            ->whereIn('id_producto', $products->pluck('id')->unique())
            ->orderBy('orden')
            ->get(['id_producto', 'url'])
            ->groupBy('id_producto')
            ->map(fn ($images) => $images->first()->url);

        $products = $products->map(function ($product) use ($primaryImages) {
            $product->imagen = $primaryImages[$product->id] ?? null;
            $product->agotado = $product->agotado_hasta !== null && now()->lt($product->agotado_hasta);
            unset($product->agotado_hasta);

            return $product;
        });

        $reviews = DB::table('negocio_resenas as resenas')
            ->join('auth_usuarios as usuarios', 'usuarios.id_usuario', '=', 'resenas.id_usuario')
            ->leftJoin('sistem_personas as personas', 'personas.id_persona', '=', 'usuarios.id_persona')
            ->where('resenas.id_negocio', $business->id)
            ->orderByDesc('resenas.fecha_creacion')
            ->get([
                'resenas.id_resena as id',
                'resenas.calificacion',
                'resenas.comentario',
                'resenas.fecha_creacion as fecha',
                DB::raw("COALESCE(NULLIF(TRIM(CONCAT(personas.nombre, ' ', COALESCE(personas.apellido_paterno, ''))), ''), usuarios.usuario, 'Cliente') as usuario"),
            ]);

        $paymentMethods = DB::table('negocio_formas_pago as nfp')
            ->join('catalo_formas_pago as formas', 'formas.id_forma_pago', '=', 'nfp.id_forma_pago')
            ->where('nfp.id_negocio', $business->id)
            ->where('formas.estatus', 'A')
            ->orderBy('formas.nombre')
            ->pluck('formas.nombre');

        $userId = $request->session()->get('id_usuario');
        $isClient = $userId !== null && DB::table('auth_usuario_roles as usuario_roles')
            ->join('auth_roles as roles', 'roles.id_rol', '=', 'usuario_roles.id_rol')
            ->where('usuario_roles.id_usuario', $userId)
            ->where('roles.codigo', 'CLIENTE')
            ->where('roles.estatus', 'A')
            ->exists();
        $ordersEnabled = $plan->ordersEnabled((int) $business->id);

        $description = $business->descripcion
            ? Str::limit(trim((string) $business->descripcion), 180)
            : "{$business->nombre} ({$business->tipo}) en la guía comunitaria Mercadi-yos.";

        return Inertia::render('business/show', [
            'business' => $business,
            'branches' => $branches,
            'products' => $products,
            'reviews' => $reviews,
            'paymentMethods' => $paymentMethods,
            'notice' => $notices->current([(int) $business->id])->first(),
            'ordersEnabled' => $ordersEnabled,
            'canOrder' => $ordersEnabled && $isClient,
            'canReview' => $isClient,
            'success' => session('success'),
        ])->withViewData(['meta' => [
            'title' => "{$business->nombre} · Mercadi-yos",
            'description' => $description,
            // WhatsApp y Facebook no muestran SVG en la vista previa.
            'image' => $business->logo_url && ! str_ends_with(strtolower((string) $business->logo_url), '.svg')
                ? url($business->logo_url)
                : url('/portada-facebook.png'),
            'url' => url("/negocios/{$business->slug}"),
        ]]);
    }

    public function storeResena(Request $request, string $slug): RedirectResponse
    {
        $userId = $request->session()->get('id_usuario');

        $business = DB::table('sistem_negocios')
            ->where('slug', $slug)
            ->where('estatus', 'A')
            ->first(['id_negocio as id']);

        abort_unless($business !== null, 404);

        $validated = $request->validate([
            'calificacion' => ['required', 'integer', 'between:1,5'],
            'comentario' => ['required', 'string', 'max:1000'],
        ]);

        $orderId = DB::table('pedido_pedidos')
            ->where('id_negocio', $business->id)
            ->where('id_usuario', $userId)
            ->whereNotIn('id_pedido', DB::table('negocio_resenas')->whereNotNull('id_pedido')->pluck('id_pedido'))
            ->orderByDesc('fecha_creacion')
            ->value('id_pedido');

        DB::table('negocio_resenas')->insert([
            'id_negocio' => $business->id,
            'id_usuario' => $userId,
            'id_pedido' => $orderId,
            'calificacion' => $validated['calificacion'],
            'comentario' => $validated['comentario'],
            'fecha_creacion' => now(),
        ]);

        return back()->with('success', '¡Gracias por tu opinión! Tu comentario y calificación han sido publicados.');
    }

    public function storePedido(Request $request, string $slug, CreateOrder $createOrder, BusinessPlan $plan): RedirectResponse
    {
        $userId = $request->session()->get('id_usuario');

        $business = DB::table('sistem_negocios')
            ->where('slug', $slug)
            ->where('estatus', 'A')
            ->first(['id_negocio as id']);

        abort_unless($business !== null, 404);

        if (! $plan->ordersEnabled((int) $business->id)) {
            return back()->with('error', 'Este negocio aún no recibe pedidos en línea. Puedes enviarle tu lista por WhatsApp.');
        }

        $validated = $request->validate([
            'branch_id' => ['required', 'integer'],
            'tipo_entrega' => ['required', 'in:D,R'],
            'direccion_entrega' => ['required_if:tipo_entrega,D', 'nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $branch = DB::table('sistem_sucursales')
            ->where('id_sucursal', $validated['branch_id'])
            ->where('id_negocio', $business->id)
            ->where('estatus', 'A')
            ->first();

        if (! $branch) {
            return back()->withErrors(['branch_id' => 'La sucursal seleccionada no es válida.'])->withInput();
        }

        $items = collect($this->validatedOrderItems($validated['items'] ?? null));
        $productIds = $items->pluck('producto_id')->unique();

        $catalog = DB::table('produc_sucursal_productos as sp')
            ->join('produc_productos as productos', 'productos.id_producto', '=', 'sp.id_producto')
            ->where('sp.id_sucursal', $branch->id_sucursal)
            ->where('sp.disponible', true)
            ->where('productos.id_negocio', $business->id)
            ->where('productos.estatus', 'A')
            ->whereIn('sp.id_producto', $productIds)
            ->get(['sp.id_producto', 'sp.precio', 'productos.nombre'])
            ->keyBy('id_producto');

        if ($catalog->count() !== $productIds->count()) {
            return back()->withErrors(['items' => 'Alguno de los productos ya no está disponible.'])->withInput();
        }

        $lines = $items->map(function (array $item) use ($catalog): array {
            $product = $catalog[$item['producto_id']];

            return [
                'id_producto' => $item['producto_id'],
                'nombre' => $product->nombre,
                'cantidad' => $item['cantidad'],
                'precio_unitario' => (float) $product->precio,
                'subtotal' => round($product->precio * $item['cantidad'], 2),
            ];
        });

        $total = round($lines->sum('subtotal'), 2);
        $direccion = $validated['tipo_entrega'] === 'D' ? $validated['direccion_entrega'] : null;

        $pedidoId = $createOrder->execute(
            (int) $business->id,
            (int) $branch->id_sucursal,
            (int) $userId,
            $validated['tipo_entrega'],
            $direccion,
            $total,
            $lines->values()->all(),
        );

        $cliente = DB::table('sistem_personas as personas')
            ->join('auth_usuarios as usuarios', 'usuarios.id_persona', '=', 'personas.id_persona')
            ->where('usuarios.id_usuario', $userId)
            ->first(['personas.nombre', 'personas.apellido_paterno', 'personas.telefono']);

        try {
            broadcast(new PedidoSolicitado($business->id, [
                'id' => $pedidoId,
                'negocio_id' => $business->id,
                'cliente' => trim(($cliente->nombre ?? '').' '.($cliente->apellido_paterno ?? '')),
                'telefono' => $cliente->telefono ?? null,
                'sucursal' => $branch->nombre,
                'tipo_entrega' => $validated['tipo_entrega'],
                'direccion_entrega' => $direccion,
                'items' => $lines->map(fn (array $line): array => [
                    'nombre' => $line['nombre'],
                    'cantidad' => $line['cantidad'],
                    'precio_unitario' => $line['precio_unitario'],
                    'subtotal' => $line['subtotal'],
                ])->values()->all(),
                'total' => $total,
                'fecha' => now()->toIso8601String(),
            ]));
        } catch (\Throwable $exception) {
            Log::warning('No se pudo transmitir la notificación en tiempo real del pedido: '.$exception->getMessage(), [
                'pedido_id' => $pedidoId,
                'negocio_id' => $business->id,
            ]);
        }

        return redirect()
            ->route('client.orders')
            ->with('success', "¡Tu pedido fue recibido con éxito! Folio #{$pedidoId}. Espera la confirmación del negocio.")
            ->with('pedido_id', $pedidoId);
    }

    /**
     * @return list<array{producto_id: int, cantidad: int}>
     */
    private function validatedOrderItems(mixed $items): array
    {
        if (! is_array($items)) {
            abort(422, 'La lista de productos no es válida.');
        }

        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                abort(422, 'La lista de productos no es válida.');
            }

            $productId = filter_var($item['producto_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['cantidad'] ?? null, FILTER_VALIDATE_INT);

            if ($productId === false || $quantity === false) {
                abort(422, 'La lista de productos no es válida.');
            }

            $normalized[] = [
                'producto_id' => $productId,
                'cantidad' => $quantity,
            ];
        }

        return $normalized;
    }
}
