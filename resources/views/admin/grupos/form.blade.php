@extends('layouts.app')
@section('title', $grupo->exists ? $grupo->name : 'Nuevo grupo')
@section('content')
<a href="{{ route('admin.grupos.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Grupos</a>
<h1 class="h3 mt-2">{{ $grupo->exists ? 'Grupo '.$grupo->name : 'Nuevo grupo' }}</h1>
<div class="row g-4">
    <div class="col-lg-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST" action="{{ $grupo->exists ? route('admin.grupos.update', $grupo) : route('admin.grupos.store') }}">
                    @csrf
                    @if ($grupo->exists) @method('PUT') @endif
                    <div class="mb-2">
                        <label class="form-label small" for="name">Nombre</label>
                        <input class="form-control" id="name" name="name" value="{{ old('name', $grupo->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small" for="discount_percent">Descuento general (%)</label>
                        <input class="form-control" id="discount_percent" name="discount_percent" inputmode="decimal" value="{{ old('discount_percent', $grupo->discount_percent ?? 0) }}" required>
                        <div class="form-text">Se aplica a todo el catálogo cuando no hay un precio más específico.</div>
                    </div>
                    <button class="btn btn-primary">Guardar</button>
                </form>
                @if ($grupo->exists && $grupo->users->isNotEmpty())
                    <h2 class="h6 mt-4">Clientes del grupo</h2>
                    <ul class="small mb-0">@foreach ($grupo->users as $u)<li>{{ $u->company ?? $u->name }}</li>@endforeach</ul>
                @endif
            </div>
        </div>
    </div>
    @if ($grupo->exists)
        <div class="col-lg-9">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6">Precios del grupo por producto</h2>
                    @include('partials.reglas', ['reglas' => $grupo->specialPrices, 'accion' => route('admin.grupos.precios.store', $grupo)])
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
