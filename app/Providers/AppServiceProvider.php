<?php

namespace App\Providers;

use App\Models\User;
use App\Tienda\Carrito;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->is_admin);

        View::composer('layouts.app', function ($view) {
            $view->with('cantidadCarrito', app(Carrito::class)->cantidad());
        });
    }
}
