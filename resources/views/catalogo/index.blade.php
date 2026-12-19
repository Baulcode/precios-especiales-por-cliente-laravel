@extends('layouts.app')
@section('title', 'Catálogo')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0">Catálogo</h1>
        @auth
            <p class="text-secondary mb-0">Precios para <strong>{{ auth()->user()->company ?? auth()->user()->name }}</strong>{{ auth()->user()->group ? ' · grupo '.auth()->user()->group->name : '' }}.</p>
        @else
            <p class="text-secondary mb-0">Precios de lista. <a href="{{ route('login') }}">Inicia sesión</a> para ver tus precios especiales.</p>
        @endauth
    </div>
</div>
<div class="row g-4">
    @foreach ($productos as $producto)
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex flex-column">
                    <i class="bi bi-{{ $producto->icon }} producto-icono mb-2"></i>
                    <div class="small text-secondary">{{ $producto->sku }}</div>
                    <h2 class="h6"><a href="{{ route('catalogo.show', $producto) }}" class="stretched-link text-decoration-none text-dark">{{ $producto->name }}</a></h2>
                    <div class="mt-auto pt-2"><x-precio :precio="$precios[$producto->id]" /></div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
