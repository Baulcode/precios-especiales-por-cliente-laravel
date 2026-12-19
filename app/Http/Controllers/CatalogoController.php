<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Precios\ResolutorPrecios;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    public function index(Request $request, ResolutorPrecios $resolutor): View
    {
        $productos = Product::where('active', true)->orderBy('name')->get();

        return view('catalogo.index', [
            'productos' => $productos,
            // Una sola consulta de reglas para todo el catálogo.
            'precios' => $resolutor->paraProductos($productos, $request->user()?->loadMissing('group')),
        ]);
    }

    public function show(Request $request, Product $producto, ResolutorPrecios $resolutor): View
    {
        abort_unless($producto->active, 404);
        $cliente = $request->user()?->loadMissing('group');

        return view('catalogo.show', [
            'producto' => $producto,
            'precio' => $resolutor->resolver($producto, $cliente),
            'escalas' => $resolutor->escalas($producto, $cliente),
        ]);
    }
}
