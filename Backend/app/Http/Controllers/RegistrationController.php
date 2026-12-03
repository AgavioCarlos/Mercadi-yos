<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('businesses/register', [
            'businessTypes' => DB::table('catalo_tipos_negocio')
                ->where('estatus', 'A')
                ->orderBy('nombre')
                ->get(['id_tipo_negocio as id', 'nombre']),
        ]);
    }

    public function createClient(): Response
    {
        return Inertia::render('clients/register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'account.name' => ['required', 'string', 'max:100'],
            'account.last_name' => ['nullable', 'string', 'max:100'],
            'account.email' => ['required', 'email', 'max:150', 'unique:sistem_personas,correo'],
            'account.phone' => ['nullable', 'string', 'max:15', 'unique:sistem_personas,telefono'],
            'account.password' => ['required', 'string', 'min:8', 'confirmed'],
            'business.name' => ['required', 'string', 'max:150'],
            'business.type_id' => ['required', 'integer', 'exists:catalo_tipos_negocio,id_tipo_negocio'],
            'business.description' => ['nullable', 'string'],
            'business.logo_url' => ['nullable', 'url', 'max:2048'],
            'branches' => ['required', 'array', 'min:1'],
            'branches.*.name' => ['required', 'string', 'max:150'],
            'branches.*.address' => ['required', 'string'],
            'branches.*.postal_code' => ['nullable', 'string', 'max:10'],
            'branches.*.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'branches.*.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'branches.*.schedule' => ['nullable', 'string', 'max:500'],
        ], [
            'account.name.required' => 'El nombre es obligatorio.',
            'account.name.max' => 'El nombre no puede tener más de 100 caracteres.',
            'account.last_name.max' => 'El apellido no puede tener más de 100 caracteres.',
            'account.email.required' => 'El correo electrónico es obligatorio.',
            'account.email.email' => 'El correo electrónico no es válido.',
            'account.email.unique' => 'Este correo electrónico ya ha sido registrado.',
            'account.phone.unique' => 'Este teléfono ya ha sido registrado.',
            'account.phone.max' => 'El teléfono no puede tener más de 15 caracteres.',
            'account.password.required' => 'La contraseña es obligatoria.',
            'account.password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'account.password.confirmed' => 'La confirmación de contraseña no coincide.',
            'business.name.required' => 'El nombre del negocio es obligatorio.',
            'business.name.max' => 'El nombre del negocio no puede tener más de 150 caracteres.',
            'business.type_id.required' => 'Debes seleccionar un tipo de negocio.',
            'business.type_id.exists' => 'El tipo de negocio seleccionado no es válido.',
            'business.logo_url.url' => 'La URL del logo no es válida.',
            'branches.required' => 'Debes registrar al menos una sucursal.',
            'branches.min' => 'Debes registrar al menos una sucursal.',
            'branches.*.name.required' => 'El nombre de la sucursal es obligatorio.',
            'branches.*.address.required' => 'La dirección es obligatoria.',
            'branches.*.postal_code.max' => 'El código postal no puede tener más de 10 caracteres.',
        ]);

        DB::transaction(function () use ($validated): void {
            $personId = DB::table('sistem_personas')->insertGetId([
                'nombre' => $validated['account']['name'],
                'apellido_paterno' => $validated['account']['last_name'] ?? null,
                'telefono' => $validated['account']['phone'] ?? null,
                'correo' => $validated['account']['email'],
                'fecha_creacion' => now(),
                'estatus' => 'A',
            ], 'id_persona');

            $userId = DB::table('auth_usuarios')->insertGetId([
                'id_persona' => $personId,
                'contrasena' => Hash::make($validated['account']['password']),
                'verificado' => false,
                'fecha_creacion' => now(),
                'estatus' => 'A',
            ], 'id_usuario');

            $providerRoleId = DB::table('auth_roles')->where('codigo', 'PROVEEDOR')->value('id_rol');

            if (! $providerRoleId) {
                throw new \RuntimeException('El rol PROVEEDOR no está configurado.');
            }

            DB::table('auth_usuario_roles')->insert([
                'id_usuario' => $userId,
                'id_rol' => $providerRoleId,
            ]);

            $businessId = DB::table('sistem_negocios')->insertGetId([
                'nombre' => $validated['business']['name'],
                'id_tipo_negocio' => $validated['business']['type_id'],
                'descripcion' => $validated['business']['description'] ?? null,
                'slug' => $this->uniqueSlug($validated['business']['name']),
                'logo_url' => $validated['business']['logo_url'] ?? null,
                'fecha_creacion' => now(),
                'estatus' => 'A',
            ], 'id_negocio');

            DB::table('sistem_negocios_usuarios')->insert([
                'id_negocio' => $businessId,
                'id_usuario' => $userId,
                'id_rol' => $providerRoleId,
                'fecha_creacion' => now(),
                'estatus' => 'A',
            ]);

            foreach ($validated['branches'] as $branch) {
                $schedule = $branch['schedule'] ?? null;

                DB::table('sistem_sucursales')->insert([
                    'id_negocio' => $businessId,
                    'nombre' => $branch['name'],
                    'horario' => $schedule ? json_encode(['texto' => $schedule], JSON_THROW_ON_ERROR) : null,
                    'direccion' => $branch['address'],
                    'codigo_postal' => $branch['postal_code'] ?? null,
                    'latitud' => $branch['latitude'] ?? null,
                    'longitud' => $branch['longitude'] ?? null,
                    'fecha_creacion' => now(),
                    'estatus' => 'A',
                ]);
            }
        });

        return to_route('login')->with('success', 'Registro completado. Ahora inicia sesión.');
    }

    public function storeClient(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:sistem_personas,correo'],
            'phone' => ['nullable', 'string', 'max:15', 'unique:sistem_personas,telefono'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no puede tener más de 100 caracteres.',
            'last_name.max' => 'El apellido no puede tener más de 100 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico no es válido.',
            'email.unique' => 'Este correo electrónico ya ha sido registrado.',
            'phone.unique' => 'Este teléfono ya ha sido registrado.',
            'phone.max' => 'El teléfono no puede tener más de 15 caracteres.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        DB::transaction(function () use ($validated): void {
            $personId = DB::table('sistem_personas')->insertGetId([
                'nombre' => $validated['name'],
                'apellido_paterno' => $validated['last_name'] ?? null,
                'telefono' => $validated['phone'] ?? null,
                'correo' => $validated['email'],
                'fecha_creacion' => now(),
                'estatus' => 'A',
            ], 'id_persona');

            $userId = DB::table('auth_usuarios')->insertGetId([
                'id_persona' => $personId,
                'contrasena' => Hash::make($validated['password']),
                'verificado' => false,
                'fecha_creacion' => now(),
                'estatus' => 'A',
            ], 'id_usuario');

            $clientRoleId = DB::table('auth_roles')->where('codigo', 'CLIENTE')->value('id_rol');

            if (! $clientRoleId) {
                throw new \RuntimeException('El rol CLIENTE no está configurado.');
            }

            DB::table('auth_usuario_roles')->insert([
                'id_usuario' => $userId,
                'id_rol' => $clientRoleId,
            ]);
        });

        return to_route('login')->with('success', 'Tu cuenta de cliente fue registrada. Ahora inicia sesión.');
    }

    private function uniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 2;

        while (DB::table('sistem_negocios')->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
