@extends('layouts.app')
@section('title', 'Clientes')
@section('content')
<h1 class="h3 mb-3">Clientes</h1>
<div class="card shadow-sm">
    <table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>Cliente</th><th>Email</th><th>Grupo</th><th class="text-center">Precios propios</th><th class="text-center">Pedidos</th><th></th></tr></thead>
        <tbody>
            @foreach ($clientes as $cliente)
                <tr>
                    <td><strong>{{ $cliente->company ?? $cliente->name }}</strong><div class="small text-secondary">{{ $cliente->name }}</div></td>
                    <td>{{ $cliente->email }}</td>
                    <td>
                        @if ($cliente->group)
                            <span class="badge text-bg-primary">{{ $cliente->group->name }}</span>
                            <small class="text-secondary">-{{ rtrim(rtrim($cliente->group->discount_percent, '0'), '.') }} %</small>
                        @else
                            <span class="text-secondary">Sin grupo</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $cliente->special_prices_count }}</td>
                    <td class="text-center">{{ $cliente->orders_count }}</td>
                    <td class="text-end"><a href="{{ route('admin.clientes.edit', $cliente) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-tags"></i> Precios</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
