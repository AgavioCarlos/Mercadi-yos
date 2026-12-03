<?php

namespace App\Http\Controllers\Provider;

use App\Domain\Plans\BusinessPlan;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(private readonly BusinessPlan $plan) {}

    public function createProduct(Request $request): Response
    {
        $userId = $request->session()->get('id_usuario');
        $businesses = DB::table('sistem_negocios_usuarios as memberships')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'memberships.id_negocio')
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->where('negocios.estatus', 'A')
            ->get(['negocios.id_negocio as id', 'negocios.nombre']);

        $businesses = $businesses->map(function (object $business): object {
            $limits = $this->plan->limits((int) $business->id);
            $business->max_productos = $limits['max_productos'];
            $business->productos_usados = DB::table('produc_productos')
                ->where('id_negocio', $business->id)
                ->where('estatus', 'A')
                ->where('oculto_por_plan', false)
                ->count();

            return $business;
        });

        return Inertia::render('provider/products/create', [
            'businesses' => $businesses,
            'branches' => DB::table('sistem_sucursales as sucursales')
                ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'sucursales.id_negocio')
                ->where('memberships.id_usuario', $userId)
                ->where('memberships.estatus', 'A')
                ->where('sucursales.estatus', 'A')
                ->get(['sucursales.id_sucursal as id', 'sucursales.id_negocio as business_id', 'sucursales.nombre']),
            'categories' => DB::table('produc_categorias as categorias')
                ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'categorias.id_negocio')
                ->where('memberships.id_usuario', $userId)
                ->where('memberships.estatus', 'A')
                ->where('categorias.estatus', 'A')
                ->get(['categorias.id_categoria as id', 'categorias.id_negocio as business_id', 'categorias.nombre']),
        ]);
    }

    public function products(Request $request): Response
    {
        $userId = $request->session()->get('id_usuario');

        $products = DB::table('produc_productos as productos')
            ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'productos.id_negocio')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'productos.id_negocio')
            ->leftJoin('produc_categorias as categorias', 'categorias.id_categoria', '=', 'productos.id_categoria')
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->where('productos.estatus', 'A')
            ->orderBy('productos.nombre')
            ->get([
                'productos.id_producto as id',
                'productos.nombre',
                'productos.descripcion',
                'productos.codigo',
                'negocios.id_negocio as negocio_id',
                'negocios.nombre as negocio',
                'categorias.nombre as categoria',
                'productos.agotado_hasta',
                'productos.oculto_por_plan',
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
            $product->oculto_por_plan = (bool) $product->oculto_por_plan;
            unset($product->agotado_hasta);

            return $product;
        });

        $businesses = DB::table('sistem_negocios_usuarios as memberships')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'memberships.id_negocio')
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->orderBy('negocios.nombre')
            ->get(['negocios.id_negocio as id', 'negocios.nombre'])
            ->map(function (object $business) use ($products): object {
                $limits = $this->plan->limits((int) $business->id);
                $business->plan = $limits['plan'];
                $business->max_productos = $limits['max_productos'];
                $business->max_imagenes_producto = $limits['max_imagenes_producto'];
                $business->productos_usados = $products
                    ->where('negocio_id', $business->id)
                    ->where('oculto_por_plan', false)
                    ->count();

                return $business;
            });

        return Inertia::render('provider/products/index', [
            'products' => $products,
            'businesses' => $businesses,
        ]);
    }

    public function productDetail(Request $request, int $producto): JsonResponse
    {
        $userId = $request->session()->get('id_usuario');

        $product = DB::table('produc_productos as productos')
            ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'productos.id_negocio')
            ->where('productos.id_producto', $producto)
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->first([
                'productos.id_producto as id',
                'productos.id_negocio',
                'productos.id_categoria',
                'productos.nombre',
                'productos.descripcion',
                'productos.codigo',
            ]);

        abort_unless($product !== null, 404);

        $categories = DB::table('produc_categorias')
            ->where('id_negocio', $product->id_negocio)
            ->where('estatus', 'A')
            ->orderBy('nombre')
            ->get(['id_categoria as id', 'nombre']);

        $branches = DB::table('sistem_sucursales as sucursales')
            ->leftJoin('produc_sucursal_productos as sp', function ($join) use ($producto): void {
                $join->on('sp.id_sucursal', '=', 'sucursales.id_sucursal')
                    ->where('sp.id_producto', $producto);
            })
            ->where('sucursales.id_negocio', $product->id_negocio)
            ->where('sucursales.estatus', 'A')
            ->orderBy('sucursales.nombre')
            ->get([
                'sucursales.id_sucursal as id',
                'sucursales.nombre',
                'sp.precio',
                'sp.disponible',
            ]);

        $images = DB::table('produc_imagenes')
            ->where('id_producto', $producto)
            ->orderBy('orden')
            ->get(['id_imagen as id', 'url', 'orden']);

        return response()->json([
            'product' => $product,
            'maxImages' => $this->plan->limits((int) $product->id_negocio)['max_imagenes_producto'],
            'categories' => $categories,
            'branches' => $branches,
            'images' => $images,
        ]);
    }

    public function updateProduct(Request $request, int $producto): JsonResponse
    {
        $userId = $request->session()->get('id_usuario');

        $product = DB::table('produc_productos as productos')
            ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'productos.id_negocio')
            ->where('productos.id_producto', $producto)
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->first(['productos.id_producto', 'productos.id_negocio']);

        abort_unless($product !== null, 404);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'codigo' => ['required', 'string', 'max:50'],
            'id_categoria' => ['nullable', 'integer'],
            'branches' => ['required', 'array', 'min:1'],
            'branches.*.id' => ['required', 'integer'],
            'branches.*.precio' => ['required', 'numeric', 'min:0'],
            'branches.*.disponible' => ['required', 'boolean'],
        ]);

        if (! empty($validated['id_categoria'])) {
            $validCategory = DB::table('produc_categorias')
                ->where('id_categoria', $validated['id_categoria'])
                ->where('id_negocio', $product->id_negocio)
                ->where('estatus', 'A')
                ->exists();

            abort_unless($validCategory, 422, 'Categoría inválida.');
        }

        DB::transaction(function () use ($producto, $product, $validated): void {
            DB::table('produc_productos')->where('id_producto', $producto)->update([
                'nombre' => $validated['nombre'],
                'descripcion' => $validated['descripcion'] ?? null,
                'codigo' => $validated['codigo'],
                'id_categoria' => $validated['id_categoria'] ?: null,
                'fecha_actualizacion' => now(),
            ]);

            foreach ($validated['branches'] as $branch) {
                $ownsBranch = DB::table('sistem_sucursales')
                    ->where('id_sucursal', $branch['id'])
                    ->where('id_negocio', $product->id_negocio)
                    ->exists();

                if (! $ownsBranch) {
                    continue;
                }

                DB::table('produc_sucursal_productos')->updateOrInsert(
                    ['id_sucursal' => $branch['id'], 'id_producto' => $producto],
                    ['precio' => $branch['precio'], 'disponible' => $branch['disponible']],
                );
            }
        });

        return response()->json(['success' => true]);
    }

    public function storeProductImage(Request $request, int $producto): JsonResponse
    {
        $userId = $request->session()->get('id_usuario');

        $owns = DB::table('produc_productos as productos')
            ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'productos.id_negocio')
            ->where('productos.id_producto', $producto)
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->exists();

        abort_unless($owns, 404);

        $validated = $request->validate([
            'imagen' => ['required', 'image', 'max:4096'],
        ]);

        $businessId = (int) DB::table('produc_productos')->where('id_producto', $producto)->value('id_negocio');
        $maxImages = $this->plan->limits($businessId)['max_imagenes_producto'];

        if (DB::table('produc_imagenes')->where('id_producto', $producto)->count() >= $maxImages) {
            return response()->json([
                'message' => $maxImages === 1
                    ? 'Con el catálogo básico cada producto lleva 1 foto. Elimina la actual para subir otra.'
                    : "Este producto ya tiene {$maxImages} fotos, el máximo de tu plan.",
            ], 422);
        }

        $path = $validated['imagen']->store('productos', 'public');
        $url = '/storage/'.$path;

        $nextOrder = (int) DB::table('produc_imagenes')->where('id_producto', $producto)->max('orden');

        $imageId = DB::table('produc_imagenes')->insertGetId([
            'id_producto' => $producto,
            'url' => $url,
            'orden' => $nextOrder + 1,
            'fecha_creacion' => now(),
        ], 'id_imagen');

        return response()->json([
            'image' => ['id' => $imageId, 'url' => $url, 'orden' => $nextOrder + 1],
        ]);
    }

    public function deleteProductImage(Request $request, int $producto, int $imagen): JsonResponse
    {
        $userId = $request->session()->get('id_usuario');

        $image = DB::table('produc_imagenes as imagenes')
            ->join('produc_productos as productos', 'productos.id_producto', '=', 'imagenes.id_producto')
            ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'productos.id_negocio')
            ->where('imagenes.id_imagen', $imagen)
            ->where('imagenes.id_producto', $producto)
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->first(['imagenes.id_imagen', 'imagenes.url']);

        abort_unless($image !== null, 404);

        if (str_starts_with($image->url, '/storage/')) {
            Storage::disk('public')->delete(substr($image->url, strlen('/storage/')));
        } else {
            $legacyPublicUrl = rtrim((string) Storage::disk('public')->url(''), '/');
            if (str_starts_with($image->url, $legacyPublicUrl.'/')) {
                Storage::disk('public')->delete(substr($image->url, strlen($legacyPublicUrl) + 1));
            }
        }

        DB::table('produc_imagenes')->where('id_imagen', $imagen)->delete();

        return response()->json(['success' => true]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('id_usuario');
        $validated = $request->validate([
            'business_id' => ['required', 'integer'],
            'branch_id' => ['required', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'code' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $ownsBusiness = DB::table('sistem_negocios_usuarios')
            ->where('id_usuario', $userId)
            ->where('id_negocio', $validated['business_id'])
            ->where('estatus', 'A')
            ->exists();
        $ownsBranch = DB::table('sistem_sucursales')
            ->where('id_sucursal', $validated['branch_id'])
            ->where('id_negocio', $validated['business_id'])
            ->where('estatus', 'A')
            ->exists();
        $validCategory = empty($validated['category_id']) || DB::table('produc_categorias')
            ->where('id_categoria', $validated['category_id'])
            ->where('id_negocio', $validated['business_id'])
            ->where('estatus', 'A')
            ->exists();

        if (! $ownsBusiness || ! $ownsBranch || ! $validCategory) {
            return back()->withErrors(['business_id' => 'La combinación de negocio, sucursal y categoría no es válida.'])->withInput();
        }

        $limits = $this->plan->limits((int) $validated['business_id']);
        $activeProducts = DB::table('produc_productos')
            ->where('id_negocio', $validated['business_id'])
            ->where('estatus', 'A')
            ->where('oculto_por_plan', false)
            ->count();

        if ($activeProducts >= $limits['max_productos']) {
            $message = $limits['plan'] === 'gratis'
                ? "Llegaste a {$limits['max_productos']} productos, el límite del catálogo básico. Retira alguno del catálogo para agregar otro."
                : "Llegaste a {$limits['max_productos']} productos, el límite de tu plan.";

            return back()->withErrors(['name' => $message])->withInput();
        }

        DB::transaction(function () use ($validated): void {
            $productId = DB::table('produc_productos')->insertGetId([
                'id_negocio' => $validated['business_id'],
                'id_categoria' => $validated['category_id'] ?: null,
                'nombre' => $validated['name'],
                'descripcion' => $validated['description'] ?? null,
                'codigo' => $validated['code'],
                'fecha_creacion' => now(),
                'estatus' => 'A',
            ], 'id_producto');

            DB::table('produc_sucursal_productos')->insert([
                'id_sucursal' => $validated['branch_id'],
                'id_producto' => $productId,
                'precio' => $validated['price'],
                'disponible' => true,
            ]);
        });

        return to_route('provider.products')->with('success', 'Producto creado y publicado en la sucursal.');
    }

    /** Marca el producto como agotado hasta el fin del día, o lo vuelve a habilitar. */
    public function toggleSoldOut(Request $request, int $producto): JsonResponse
    {
        $userId = $request->session()->get('id_usuario');

        $owns = DB::table('produc_productos as productos')
            ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'productos.id_negocio')
            ->where('productos.id_producto', $producto)
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->exists();

        abort_unless($owns, 404);

        $validated = $request->validate(['agotado' => ['required', 'boolean']]);
        $until = $validated['agotado'] ? now(config('modulos.zona_horaria'))->endOfDay() : null;

        DB::table('produc_productos')->where('id_producto', $producto)->update([
            'agotado_hasta' => $until,
            'fecha_actualizacion' => now(),
        ]);

        return response()->json(['agotado' => $until !== null]);
    }

    /** Retira el producto del catálogo público (libera un lugar del plan). */
    public function retireProduct(Request $request, int $producto): JsonResponse
    {
        $userId = $request->session()->get('id_usuario');

        $owns = DB::table('produc_productos as productos')
            ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'productos.id_negocio')
            ->where('productos.id_producto', $producto)
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->exists();

        abort_unless($owns, 404);

        DB::table('produc_productos')->where('id_producto', $producto)->update([
            'estatus' => 'I',
            'fecha_actualizacion' => now(),
        ]);

        return response()->json(['success' => true]);
    }
}
