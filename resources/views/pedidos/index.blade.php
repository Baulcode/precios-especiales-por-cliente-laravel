@extends('layouts.app')
@section('title', 'Mis pedidos')
@section('content')
<h1 class="h3 mb-3">Mis pedidos</h1>
<div class="card shadow-sm">
    <table class="table mb-0">
        <thead class="table-light"><tr><th>Número</th><th>Fecha</th><th class="text-center">Productos</th><th class="text-end">Ahorro</th><th class="text-end">Total</th></tr></thead>
        <tbody>
            @forelse ($pedidos as $pedido)
                <tr>
                    <td><a href="{{ route('pedidos.show', $pedido) }}">{{ $pedido->number }}</a></td>
                    <td>{{ $pedido->created_at->format('d/m/Y H:i') }}</td>
                    <td class="text-center">{{ $pedido->items_count }}</td>
                    <td class="text-end text-success">{{ \App\Precios\Formato::moneda($pedido->discount) }}</td>
                    <td class="text-end fw-semibold">{{ \App\Precios\Formato::moneda($pedido->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-secondary">Todavía no tienes pedidos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
