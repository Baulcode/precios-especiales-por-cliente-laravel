@extends('layouts.app')
@section('title', $producto->name)
@section('content')
<a href="{{ route('catalogo.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Volver al catálogo</a>
<div class="card shadow-sm mt-3">
    <div class="card-body p-4 row g-4">
        <div class="col-md-2 text-center"><i class="bi bi-{{ $producto->icon }} producto-icono" style="font-size:5rem"></i></div>
        <div class="col-md-6">
            <div class="small text-secondary">{{ $producto->sku }}</div>
            <h1 class="h3">{{ $producto->name }}</h1>
            <p class="text-secondary">{{ $producto->description }}</p>
            @if ($escalas->isNotEmpty())
                <h2 class="h6 mt-4">Precios por volumen para ti</h2>
                <table class="table table-sm w-auto">
                    <thead class="table-light"><tr><th>Cantidad</th><th class="text-end">Precio unitario</th><th class="text-end">Ahorro</th></tr></thead>
                    <tbody>
                        <tr><td>1 o más</td><td class="text-end">{{ \App\Precios\Formato::moneda($precio->precio) }}</td><td class="text-end">{{ $precio->porcentajeAhorro() }} %</td></tr>
                        @foreach ($escalas as $cantidad => $escala)
                            <tr><td>{{ $cantidad }} o más</td><td class="text-end fw-semibold">{{ \App\Precios\Formato::moneda($escala->precio) }}</td><td class="text-end text-success">{{ $escala->porcentajeAhorro() }} %</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
        <div class="col-md-4">
            <div class="fs-4"><x-precio :precio="$precio" /></div>
            <form method="POST" action="{{ route('carrito.agregar', $producto) }}" class="d-flex gap-2 mt-3">
                @csrf
                <input type="number" name="cantidad" value="1" min="1" max="9999" class="form-control" style="max-width:100px" aria-label="Cantidad">
                <button class="btn btn-primary"><i class="bi bi-cart-plus"></i> Añadir</button>
            </form>
        </div>
    </div>
</div>
@endsection
