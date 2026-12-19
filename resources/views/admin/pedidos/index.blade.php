@extends('layouts.app')
@section('title', 'Pedidos')
@section('content')
<h1 class="h3 mb-3">Pedidos</h1>
<div class="card shadow-sm">
    <table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>Número</th><th>Cliente</th><th>Fecha</th><th class="text-center">Productos</th><th class="text-end">Lista</th><th class="text-end">Descuento</th><th class="text-end">Total</th></tr></thead>
        <tbody>
            @forelse ($pedidos as $pedido)
                <tr>
                    <td><a href="{{ route('pedidos.show', $pedido) }}">{{ $pedido->number }}</a></td>
                    <td>{{ $pedido->user->company ?? $pedido->user->name }} @if ($pedido->user->group)<span class="badge text-bg-primary">{{ $pedido->user->group->name }}</span>@endif</td>
                    <td>{{ $pedido->created_at->format('d/m/Y H:i') }}</td>
                    <td class="text-center">{{ $pedido->items_count }}</td>
                    <td class="text-end text-secondary">{{ \App\Precios\Formato::moneda($pedido->subtotal_list) }}</td>
                    <td class="text-end text-success">-{{ \App\Precios\Formato::moneda($pedido->discount) }}</td>
                    <td class="text-end fw-semibold">{{ \App\Precios\Formato::moneda($pedido->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-secondary">Todavía no hay pedidos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $pedidos->links() }}</div>
@endsection
