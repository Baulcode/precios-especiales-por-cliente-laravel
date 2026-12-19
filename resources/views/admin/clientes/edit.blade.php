@extends('layouts.app')
@section('title', $cliente->company ?? $cliente->name)
@section('content')
<a href="{{ route('admin.clientes.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Clientes</a>
<h1 class="h3 mt-2">{{ $cliente->company ?? $cliente->name }} <small class="text-secondary fs-6">{{ $cliente->email }}</small></h1>

<div class="row g-4">
    <div class="col-lg-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6">Grupo de clientes</h2>
                <form method="POST" action="{{ route('admin.clientes.update', $cliente) }}">
                    @csrf @method('PUT')
                    <select name="customer_group_id" class="form-select mb-2" aria-label="Grupo">
                        <option value="">Sin grupo (precio de lista)</option>
                        @foreach ($grupos as $grupo)
                            <option value="{{ $grupo->id }}" @selected($cliente->customer_group_id === $grupo->id)>{{ $grupo->name }} (-{{ rtrim(rtrim($grupo->discount_percent, '0'), '.') }} %)</option>
                        @endforeach
                    </select>
                    <button class="btn btn-sm btn-primary">Guardar grupo</button>
                </form>
                <p class="small text-secondary mt-3 mb-0">Los precios propios del cliente tienen prioridad sobre los de su grupo.</p>
            </div>
        </div>
    </div>
    <div class="col-lg-9">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6">Precios especiales de este cliente</h2>
                @include('partials.reglas', ['reglas' => $cliente->specialPrices, 'accion' => route('admin.clientes.precios.store', $cliente)])
            </div>
        </div>
    </div>
</div>
@endsection
