@extends('layouts.app')
@section('title', 'Carrito')
@section('content')
<h1 class="h3 mb-3">Carrito</h1>
@if ($lineas->isEmpty())
    <div class="alert alert-secondary">Tu carrito está vacío. <a href="{{ route('catalogo.index') }}">Ver el catálogo</a></div>
@else
    <div class="card shadow-sm">
        <table class="table mb-0">
            <thead class="table-light">
                <tr><th>Producto</th><th class="text-end">Precio de lista</th><th class="text-end">Tu precio</th><th style="width:150px">Cantidad</th><th class="text-end">Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach ($lineas as $linea)
                    <tr>
                        <td>{{ $linea['producto']->name }}<div class="small text-secondary">{{ $linea['precio']->descripcion }}</div></td>
                        <td class="text-end text-secondary">{{ \App\Precios\Formato::moneda($linea['precio']->lista) }}</td>
                        <td class="text-end {{ $linea['precio']->esEspecial() ? 'text-success fw-semibold' : '' }}">{{ \App\Precios\Formato::moneda($linea['precio']->precio) }}</td>
                        <td>
                            <form method="POST" action="{{ route('carrito.actualizar', $linea['producto']) }}" class="d-flex gap-1">
                                @csrf @method('PATCH')
                                <input type="number" name="cantidad" value="{{ $linea['cantidad'] }}" min="0" max="9999" class="form-control form-control-sm" aria-label="Cantidad">
                                <button class="btn btn-sm btn-outline-secondary" title="Actualizar"><i class="bi bi-arrow-repeat"></i></button>
                            </form>
                        </td>
                        <td class="text-end fw-semibold">{{ \App\Precios\Formato::moneda($linea['subtotal']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="4" class="text-end">Total a precio de lista</td><td class="text-end text-secondary">{{ \App\Precios\Formato::moneda($lista) }}</td></tr>
                @if ($ahorro->isPositive())
                    <tr><td colspan="4" class="text-end text-success">Tu ahorro</td><td class="text-end text-success">-{{ \App\Precios\Formato::moneda($ahorro) }}</td></tr>
                @endif
                <tr><th colspan="4" class="text-end">Total</th><th class="text-end fs-5">{{ \App\Precios\Formato::moneda($total) }}</th></tr>
            </tfoot>
        </table>
    </div>
    <div class="text-end mt-3">
        @auth
            <form method="POST" action="{{ route('pedidos.store') }}">@csrf<button class="btn btn-primary btn-lg">Confirmar pedido</button></form>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary btn-lg">Inicia sesión para ver tu precio y pedir</a>
        @endauth
    </div>
@endif
@endsection
