<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\PedidoController;
use Illuminate\Support\Facades\Route;

// Tienda
Route::get('/', [CatalogoController::class, 'index'])->name('catalogo.index');
Route::get('/productos/{producto}', [CatalogoController::class, 'show'])->name('catalogo.show');
Route::get('/carrito', [CarritoController::class, 'index'])->name('carrito.index');
Route::post('/carrito/{producto}', [CarritoController::class, 'agregar'])->name('carrito.agregar');
Route::patch('/carrito/{producto}', [CarritoController::class, 'actualizar'])->name('carrito.actualizar');

Route::middleware('auth')->group(function () {
    Route::post('/pedidos', [PedidoController::class, 'store'])->name('pedidos.store');
    Route::get('/mis-pedidos', [PedidoController::class, 'index'])->name('pedidos.index');
    Route::get('/pedidos/{order}', [PedidoController::class, 'show'])->name('pedidos.show');
});

// Acceso
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Panel de administración
Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:admin'])->group(function () {
    Route::get('/clientes', [Admin\ClienteController::class, 'index'])->name('clientes.index');
    Route::get('/clientes/{cliente}/editar', [Admin\ClienteController::class, 'edit'])->name('clientes.edit');
    Route::put('/clientes/{cliente}', [Admin\ClienteController::class, 'update'])->name('clientes.update');
    Route::post('/clientes/{cliente}/precios', [Admin\PrecioEspecialController::class, 'storeCliente'])->name('clientes.precios.store');

    Route::get('/grupos', [Admin\GrupoController::class, 'index'])->name('grupos.index');
    Route::get('/grupos/crear', [Admin\GrupoController::class, 'create'])->name('grupos.create');
    Route::post('/grupos', [Admin\GrupoController::class, 'store'])->name('grupos.store');
    Route::get('/grupos/{grupo}/editar', [Admin\GrupoController::class, 'edit'])->name('grupos.edit');
    Route::put('/grupos/{grupo}', [Admin\GrupoController::class, 'update'])->name('grupos.update');
    Route::post('/grupos/{grupo}/precios', [Admin\PrecioEspecialController::class, 'storeGrupo'])->name('grupos.precios.store');

    Route::delete('/precios/{precio}', [Admin\PrecioEspecialController::class, 'destroy'])->name('precios.destroy');
    Route::get('/simulador', Admin\SimuladorController::class)->name('simulador');
    Route::get('/pedidos', [Admin\PedidoController::class, 'index'])->name('pedidos.index');
});
