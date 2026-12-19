<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Tienda\Carrito;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarritoController extends Controller
{
    public function index(Request $request, Carrito $carrito): View
    {
        $lineas = $carrito->lineas($request->user()?->loadMissing('group'));

        return view('carrito.index', ['lineas' => $lineas] + $carrito->totales($lineas));
    }

    public function agregar(Request $request, Product $producto, Carrito $carrito): RedirectResponse
    {
        abort_unless($producto->active, 404);
        $datos = $request->validate(['cantidad' => ['nullable', 'integer', 'min:1', 'max:9999']]);

        $carrito->agregar($producto, (int) ($datos['cantidad'] ?? 1));

        return back()->with('success', "«{$producto->name}» se añadió al carrito.");
    }

    public function actualizar(Request $request, Product $producto, Carrito $carrito): RedirectResponse
    {
        $datos = $request->validate(['cantidad' => ['required', 'integer', 'min:0', 'max:9999']]);

        $carrito->actualizar($producto, (int) $datos['cantidad']);

        return redirect()->route('carrito.index');
    }
}
