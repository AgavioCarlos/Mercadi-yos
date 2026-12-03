<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Client\BusinessController as ClientBusinessController;
use App\Http\Controllers\Client\OrderController as ClientOrderController;
use App\Http\Controllers\Guide\GuideEditorController;
use App\Http\Controllers\Guide\PublicGuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Provider\BusinessNoticeController;
use App\Http\Controllers\Provider\BusinessSettingsController;
use App\Http\Controllers\Provider\OrderController as ProviderOrderController;
use App\Http\Controllers\Provider\ProductController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicGuideController::class, 'home'])->name('home');
Route::get('/home', [PublicGuideController::class, 'home'])->name('home.catalog');
Route::get('/hoy', [PublicGuideController::class, 'today'])->name('guide.today');
Route::get('/visita', [PublicGuideController::class, 'visit'])->name('guide.visit');
Route::get('/cultura', [PublicGuideController::class, 'culture'])->name('guide.culture');
Route::get('/tablon', [PublicGuideController::class, 'board'])->name('guide.board');
Route::post('/tablon', [PublicGuideController::class, 'submitToBoard'])
    ->middleware('throttle:5,60')
    ->name('guide.board.submit');
Route::get('/guia/{slug}', [PublicGuideController::class, 'show'])->name('guide.show');
Route::get('/buscar', [SearchController::class, 'search'])->middleware('throttle:60,1')->name('search');
Route::post('/negocios/{slug}/interaccion', [InteractionController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('businesses.interaction');
Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::get('/registro', [AuthController::class, 'registration'])->name('registration');
Route::get('/registro/proveedor', [RegistrationController::class, 'create'])->name('businesses.create');
Route::post('/registro/proveedor', [RegistrationController::class, 'store'])->name('businesses.create.store');
Route::get('/registro/cliente', [RegistrationController::class, 'createClient'])->name('clients.create');
Route::post('/registro/cliente', [RegistrationController::class, 'storeClient'])->name('clients.create.store');
Route::get('/dashboard', [HomeController::class, 'index'])->middleware(['session.auth', 'provider.auth'])->name('dashboard');
Route::post('/negocios', [RegistrationController::class, 'store'])->name('businesses.store');
Route::post('/clientes', [RegistrationController::class, 'storeClient'])->name('clients.store');
Route::post('/login', [AuthController::class, 'authenticate'])->name('login.authenticate');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/admin', [AdminController::class, 'index'])
    ->middleware(['session.auth', 'admin.auth'])
    ->name('admin.index');

Route::middleware(['session.auth'])->group(function (): void {
    Route::get('/perfil', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/perfil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/perfil/direcciones', [ProfileController::class, 'storeAddress'])->name('profile.address.store');
    Route::post('/perfil/direcciones/{direccion}/principal', [ProfileController::class, 'setDefaultAddress'])->name('profile.address.default');
    Route::post('/perfil/direcciones/{direccion}/eliminar', [ProfileController::class, 'deleteAddress'])->name('profile.address.delete');
});

Route::middleware(['session.auth', 'client.auth'])->group(function (): void {
    Route::post('/negocios/{slug}/pedidos', [ClientBusinessController::class, 'storePedido'])->middleware('module.pedidos')->name('pedidos.store');
    Route::post('/negocios/{slug}/resenas', [ClientBusinessController::class, 'storeResena'])->name('negocios.resenas.store');
    Route::get('/pedidos', [ClientOrderController::class, 'misPedidos'])->middleware('module.pedidos')->name('client.orders');
});

Route::get('/negocios/{slug}', [ClientBusinessController::class, 'showBusiness'])->name('businesses.show');

Route::prefix('dashboard')->middleware(['session.auth', 'provider.auth'])->group(function (): void {
    Route::get('/productos', [ProductController::class, 'products'])->name('provider.products');
    Route::get('/productos/crear', [ProductController::class, 'createProduct'])->name('provider.products.create');
    Route::post('/productos', [ProductController::class, 'storeProduct'])->name('provider.products.store');
    Route::get('/productos/{producto}/detalle', [ProductController::class, 'productDetail'])->name('provider.products.detail');
    Route::post('/productos/{producto}', [ProductController::class, 'updateProduct'])->name('provider.products.update');
    Route::post('/productos/{producto}/imagenes', [ProductController::class, 'storeProductImage'])->name('provider.products.images.store');
    Route::post('/productos/{producto}/imagenes/{imagen}/eliminar', [ProductController::class, 'deleteProductImage'])->name('provider.products.images.delete');
    Route::post('/productos/{producto}/agotado', [ProductController::class, 'toggleSoldOut'])->name('provider.products.soldout');
    Route::post('/productos/{producto}/retirar', [ProductController::class, 'retireProduct'])->name('provider.products.retire');
    Route::middleware('module.pedidos:provider')->group(function (): void {
        Route::get('/pedidos', [ProviderOrderController::class, 'index'])->name('provider.orders');
        Route::post('/pedidos', [ProviderOrderController::class, 'pendingOrders'])->name('provider.pedidos.pending');
        Route::post('/pedidos/{pedido}/confirmar', [ProviderOrderController::class, 'confirmarPedido'])->name('provider.pedidos.confirm');
        Route::post('/pedidos/{pedido}/rechazar', [ProviderOrderController::class, 'rechazarPedido'])->name('provider.pedidos.reject');
        Route::post('/pedidos/{pedido}/estado', [ProviderOrderController::class, 'updateStatus'])->name('provider.pedidos.status');
    });
    Route::get('/sucursales', [BusinessSettingsController::class, 'branchSettings'])->name('provider.branches');
    Route::post('/sucursales/{sucursal}', [BusinessSettingsController::class, 'updateBranchSettings'])->name('provider.branches.update');
    Route::post('/negocios/{negocio}', [BusinessSettingsController::class, 'updateBusiness'])->name('provider.businesses.update');
    Route::post('/negocios/{negocio}/menu', [BusinessSettingsController::class, 'updateMenuImage'])->name('provider.businesses.menu');
    Route::post('/negocios/{negocio}/menu/eliminar', [BusinessSettingsController::class, 'deleteMenuImage'])->name('provider.businesses.menu.delete');
    Route::get('/negocios/{negocio}/cartel', [BusinessSettingsController::class, 'poster'])->name('provider.businesses.poster');
    Route::post('/negocios/{negocio}/aviso', [BusinessNoticeController::class, 'store'])->name('provider.businesses.notice');
    Route::post('/negocios/{negocio}/aviso/eliminar', [BusinessNoticeController::class, 'destroy'])->name('provider.businesses.notice.delete');
});

Route::prefix('editor')->name('guide.editor.')->middleware(['session.auth', 'guide.editor'])->group(function (): void {
    Route::get('/', [GuideEditorController::class, 'index'])->name('index');
    Route::get('/contenidos/crear', [GuideEditorController::class, 'create'])->name('contents.create');
    Route::post('/contenidos', [GuideEditorController::class, 'store'])->name('contents.store');
    Route::get('/contenidos/{contenido}/editar', [GuideEditorController::class, 'edit'])->name('contents.edit');
    Route::post('/contenidos/{contenido}', [GuideEditorController::class, 'update'])->name('contents.update');
    Route::post('/envios/{envio}/aprobar', [GuideEditorController::class, 'approveSubmission'])->name('submissions.approve');
    Route::post('/envios/{envio}/rechazar', [GuideEditorController::class, 'rejectSubmission'])->name('submissions.reject');
});
