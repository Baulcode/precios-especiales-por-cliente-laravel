@extends('layouts.app')
@section('title', 'Pedido '.$order->number)
@section('content')
<h1 class="h3">Pedido {{ $order->number }}</h1>
<p class="text-secondary">{{ $order->user->company ?? $order->user->name }}{{ $order->user->group ? ' · '.$order->user->group->name : '' }} · {{ $order->created_at->format('d/m/Y H:i') }}</p>
<div class="card shadow-sm">
    <table class="table mb-0">
        <thead class="table-light">
            <tr><th>Producto</th><th class="text-center">Cant.</th><th class="text-end">Lista</th><th class="text-end">Precio aplicado</th><th>Regla</th><th class="text-end">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }} <small class="text-secondary">{{ $item->sku }}</small></td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-end text-secondary">{{ \App\Precios\Formato::moneda($item->list_price) }}</td>
                    <td class="text-end fw-semibold">{{ \App\Precios\Formato::moneda($item->unit_price) }}</td>
                    <td class="small">{{ $item->price_source }}</td>
                    <td class="text-end">{{ \App\Precios\Formato::moneda($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="5" class="text-end">Total a precio de lista</td><td class="text-end text-secondary">{{ \App\Precios\Formato::moneda($order->subtotal_list) }}</td></tr>
            <tr><td colspan="5" class="text-end text-success">Ahorro</td><td class="text-end text-success">-{{ \App\Precios\Formato::moneda($order->discount) }}</td></tr>
            <tr><th colspan="5" class="text-end">Total</th><th class="text-end fs-5">{{ \App\Precios\Formato::moneda($order->total) }}</th></tr>
        </tfoot>
    </table>
</div>
@endsection
