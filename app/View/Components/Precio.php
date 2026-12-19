<?php

namespace App\View\Components;

use App\Precios\PrecioResuelto;
use Illuminate\View\Component;

/**
 * <x-precio :precio="$precioResuelto" />
 * Muestra el precio del cliente y, si es especial, el de lista tachado y el ahorro.
 */
class Precio extends Component
{
    public function __construct(public PrecioResuelto $precio) {}

    public function render(): string
    {
        return <<<'BLADE'
            <div {{ $attributes->merge(['class' => 'precio-cliente']) }}>
                @if ($precio->esEspecial())
                    <del class="text-secondary small me-1">{{ \App\Precios\Formato::moneda($precio->lista) }}</del>
                    <span class="precio text-success">{{ \App\Precios\Formato::moneda($precio->precio) }}</span>
                    <span class="badge text-bg-success ms-1">-{{ $precio->porcentajeAhorro() }} %</span>
                    <div class="small text-secondary">{{ $precio->descripcion }}</div>
                @else
                    <span class="precio">{{ \App\Precios\Formato::moneda($precio->precio) }}</span>
                @endif
            </div>
            BLADE;
    }
}
