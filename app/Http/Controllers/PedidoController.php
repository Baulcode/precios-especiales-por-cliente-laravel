<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Tienda\Carrito;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PedidoController extends Controller
{
    public function index(Request $request): View
    {
        return view('pedidos.index', [
            'pedidos' => $request->user()->orders()->withCount('items')->latest()->get(),
        ]);
    }

    public function store(Request $request, Carrito $carrito): RedirectResponse
    {
        $cliente = $request->user()->loadMissing('group');
        $lineas = $carrito->lineas($cliente);

        if ($lineas->isEmpty()) {
            return redirect()->route('carrito.index')->with('error', 'Tu carrito está vacío.');
        }

        $totales = $carrito->totales($lineas);

        // El pedido guarda el precio aplicado y la regla que lo dio: si mañana
        // cambias las reglas, los pedidos antiguos no se modifican.
        $order = DB::transaction(function () use ($cliente, $lineas, $totales) {
            $order = Order::create([
                'number' => 'PED-'.Str::upper(Str::random(8)),
                'user_id' => $cliente->id,
                'subtotal_list' => (string) $totales['lista'],
                'discount' => (string) $totales['ahorro'],
                'total' => (string) $totales['total'],
            ]);

            foreach ($lineas as $linea) {
                $order->items()->create([
                    'product_id' => $linea['producto']->id,
                    'special_price_id' => $linea['precio']->regla?->id,
                    'sku' => $linea['producto']->sku,
                    'name' => $linea['producto']->name,
                    'quantity' => $linea['cantidad'],
                    'list_price' => (string) $linea['precio']->lista,
                    'unit_price' => (string) $linea['precio']->precio,
                    'line_total' => (string) $linea['subtotal'],
                    'price_source' => $linea['precio']->descripcion,
                ]);
            }

            return $order;
        });

        $carrito->vaciar();

        return redirect()->route('pedidos.show', $order)->with('success', 'Pedido registrado correctamente.');
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($request->user()->id === $order->user_id || $request->user()->is_admin, 404);

        return view('pedidos.show', ['order' => $order->load('items', 'user.group')]);
    }
}
