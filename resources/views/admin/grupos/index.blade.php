@extends('layouts.app')
@section('title', 'Grupos de clientes')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Grupos de clientes</h1>
    <a href="{{ route('admin.grupos.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo grupo</a>
</div>
<div class="card shadow-sm">
    <table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>Grupo</th><th class="text-end">Descuento general</th><th class="text-center">Clientes</th><th class="text-center">Precios por producto</th><th></th></tr></thead>
        <tbody>
            @forelse ($grupos as $grupo)
                <tr>
                    <td><strong>{{ $grupo->name }}</strong></td>
                    <td class="text-end">{{ rtrim(rtrim($grupo->discount_percent, '0'), '.') }} %</td>
                    <td class="text-center">{{ $grupo->users_count }}</td>
                    <td class="text-center">{{ $grupo->special_prices_count }}</td>
                    <td class="text-end"><a href="{{ route('admin.grupos.edit', $grupo) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-secondary">No hay grupos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
