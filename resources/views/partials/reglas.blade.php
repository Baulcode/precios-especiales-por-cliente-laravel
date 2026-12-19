{{-- Tabla de reglas de precio + formulario para añadir una. Variables: $reglas, $accion --}}
<div class="table-responsive">
<table class="table table-sm mb-3">
    <thead class="table-light">
        <tr><th>Producto</th><th>Tipo</th><th class="text-end">Valor</th><th class="text-end">Precio resultante</th><th class="text-center">Desde</th><th>Vigencia</th><th></th></tr>
    </thead>
    <tbody>
        @forelse ($reglas->sortBy(['product.name', 'min_quantity']) as $regla)
            <tr>
                <td>{{ $regla->product->name }} <small class="text-secondary d-block">{{ $regla->product->sku }}</small></td>
                <td>{{ $regla->type === 'fixed' ? 'Precio fijo' : 'Descuento' }}</td>
                <td class="text-end text-nowrap">{{ $regla->type === 'fixed' ? \App\Precios\Formato::moneda($regla->value) : '-'.rtrim(rtrim($regla->value, '0'), '.').' %' }}</td>
                <td class="text-end text-nowrap">
                    {{ \App\Precios\Formato::moneda($regla->aplicarA($regla->product->price)) }}
                    <small class="text-secondary d-block">lista {{ \App\Precios\Formato::moneda($regla->product->price) }}</small>
                </td>
                <td class="text-center text-nowrap">{{ $regla->min_quantity }} uds.</td>
                <td class="small">
                    @if ($regla->starts_at || $regla->ends_at)
                        {{ $regla->starts_at?->format('d/m/Y') ?? '…' }} – {{ $regla->ends_at?->format('d/m/Y') ?? '…' }}
                        @if ($regla->ends_at && $regla->ends_at->lt(today()))<span class="badge text-bg-secondary">vencida</span>@endif
                    @else
                        <span class="text-secondary">Siempre</span>
                    @endif
                </td>
                <td class="text-end">
                    <form method="POST" action="{{ route('admin.precios.destroy', $regla) }}" onsubmit="return confirm('¿Eliminar esta regla?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-secondary">Sin precios especiales.</td></tr>
        @endforelse
    </tbody>
</table>
</div>

<form method="POST" action="{{ $accion }}" class="row g-2 align-items-end border-top pt-3">
    @csrf
    <div class="col-md-4">
        <label class="form-label small" for="product_id">Producto</label>
        <select name="product_id" id="product_id" class="form-select form-select-sm" required>
            @foreach ($productos as $p)
                <option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->name }} ({{ \App\Precios\Formato::moneda($p->price) }})</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label small" for="type">Tipo</label>
        <select name="type" id="type" class="form-select form-select-sm">
            <option value="percent" @selected(old('type') === 'percent')>% descuento</option>
            <option value="fixed" @selected(old('type') === 'fixed')>Precio fijo</option>
        </select>
    </div>
    <div class="col-md-1">
        <label class="form-label small" for="value">Valor</label>
        <input name="value" id="value" class="form-control form-control-sm" inputmode="decimal" value="{{ old('value') }}" required>
    </div>
    <div class="col-md-1">
        <label class="form-label small" for="min_quantity">Desde uds.</label>
        <input type="number" name="min_quantity" id="min_quantity" class="form-control form-control-sm" min="1" value="{{ old('min_quantity', 1) }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label small">Vigencia (opcional)</label>
        <div class="input-group input-group-sm">
            <input type="date" name="starts_at" class="form-control" value="{{ old('starts_at') }}" aria-label="Desde">
            <input type="date" name="ends_at" class="form-control" value="{{ old('ends_at') }}" aria-label="Hasta">
        </div>
    </div>
    <div class="col-md-1"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg"></i></button></div>
</form>
