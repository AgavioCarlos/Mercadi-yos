<?php

namespace App\Http\Middleware;

use App\Domain\Plans\BusinessPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $userId = $request->session()->get('id_usuario');
        $user = null;

        if ($userId) {
            $user = DB::table('auth_usuarios as usuarios')
                ->join('sistem_personas as personas', 'personas.id_persona', '=', 'usuarios.id_persona')
                ->where('usuarios.id_usuario', $userId)
                ->first([
                    'usuarios.id_usuario as id',
                    'personas.nombre',
                    'personas.apellido_paterno',
                    'personas.correo',
                ]);
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'error' => session('error'),
            'success' => session('success'),
            'pedido_id' => session('pedido_id'),
            'features' => [
                // Visible para clientes cuando el módulo global está activo;
                // para proveedores, solo si alguno de sus negocios lo tiene.
                'pedidos' => fn (): bool => $this->ordersFeature((int) $userId),
            ],
        ];
    }

    private function ordersFeature(int $userId): bool
    {
        $plan = app(BusinessPlan::class);

        if (! $plan->ordersGloballyEnabled()) {
            return false;
        }

        $isMember = $userId > 0 && DB::table('sistem_negocios_usuarios')
            ->where('id_usuario', $userId)
            ->where('estatus', 'A')
            ->exists();

        return $isMember ? $plan->ordersEnabledForMember($userId) : true;
    }
}
