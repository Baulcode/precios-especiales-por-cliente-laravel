<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Precios\ResolutorPrecios;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SimuladorController extends Controller
{
    public function __invoke(Request $request, ResolutorPrecios $resolutor): View
    {
        $datos = $request->validate([
            'cliente' => ['nullable', 'exists:users,id'],
            'producto' => ['nullable', 'exists:products,id'],
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'fecha' => ['nullable', 'date'],
        ]);

        $explicacion = null;

        if (! empty($datos['cliente']) && ! empty($datos['producto'])) {
            $explicacion = $resolutor->explicar(
                Product::findOrFail($datos['producto']),
                User::with('group')->findOrFail($datos['cliente']),
                (int) ($datos['cantidad'] ?? 1),
                isset($datos['fecha']) ? Carbon::parse($datos['fecha']) : now(),
            );
        }

        return view('admin.simulador', [
            'clientes' => User::where('is_admin', false)->with('group')->orderBy('name')->get(),
            'productos' => Product::orderBy('name')->get(),
            'datos' => $datos,
            'explicacion' => $explicacion,
            'estrategia' => $resolutor->estrategia(),
        ]);
    }
}
