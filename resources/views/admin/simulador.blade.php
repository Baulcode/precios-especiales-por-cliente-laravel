@extends('layouts.app')
@section('title', 'Simulador de precios')
@section('content')
<h1 class="h3">Simulador de precios</h1>
<p class="text-secondary">Comprueba qué precio pagará un cliente y por qué. Estrategia activa: <strong>{{ $estrategia === 'mejor_precio' ? 'mejor precio' : 'prioridad' }}</strong> (<code>PRECIOS_ESTRATEGIA</code>).</p>

<form method="GET" class="card shadow-sm mb-4">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small" for="cliente">Cliente</label>
            <select name="cliente" id="cliente" class="form-select" required>
                @foreach ($clientes as $c)
                    <option value="{{ $c->id }}" @selected(($datos['cliente'] ?? null) == $c->id)>{{ $c->company ?? $c->name }}{{ $c->group ? ' ('.$c->group->name.')' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small" for="producto">Producto</label>
            <select name="producto" id="producto" class="form-select" required>
                @foreach ($productos as $p)
                    <option value="{{ $p->id }}" @selected(($datos['producto'] ?? null) == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1">
            <label class="form-label small" for="cantidad">Cantidad</label>
            <input type="number" name="cantidad" id="cantidad" class="form-control" min="1" value="{{ $datos['cantidad'] ?? 1 }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small" for="fecha">Fecha</label>
            <input type="date" name="fecha" id="fecha" class="form-control" value="{{ $datos['fecha'] ?? today()->toDateString() }}">
        </div>
        <div class="col-md-1"><button class="btn btn-primary w-100">Calcular</button></div>
    </div>
</form>

@if ($explicacion)
    @php($r = $explicacion['resultado'])
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm border-success h-100">
                <div class="card-body">
                    <div class="small text-secondary">Precio unitario</div>
                    <div class="display-6 fw-bold {{ $r->esEspecial() ? 'text-success' : '' }}">{{ \App\Precios\Formato::moneda($r->precio) }}</div>
                    <div class="text-secondary">Lista: {{ \App\Precios\Formato::moneda($r->lista) }} · ahorro {{ $r->porcentajeAhorro() }} %</div>
                    <hr>
                    <div class="small"><strong>Regla aplicada:</strong> {{ $r->descripcion }}</div>
                    <div class="small"><strong>Total ({{ $datos['cantidad'] ?? 1 }} uds.):</strong> {{ \App\Precios\Formato::moneda($r->total((int) ($datos['cantidad'] ?? 1))) }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <table class="table mb-0">
                    <thead class="table-light"><tr><th>Regla</th><th class="text-end">Precio</th><th>Resultado</th></tr></thead>
                    <tbody>
                        @forelse ($explicacion['reglas'] as $fila)
                            <tr class="{{ $fila['estado'] === 'Aplicada' ? 'table-success' : '' }}">
                                <td>{{ $fila['descripcion'] }}</td>
                                <td class="text-end text-nowrap">{{ \App\Precios\Formato::moneda($fila['precio']) }}</td>
                                <td class="small">{{ $fila['estado'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-secondary">Este cliente no tiene reglas para el producto: paga el precio de lista.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@endsection
