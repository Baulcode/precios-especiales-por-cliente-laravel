<?php

namespace App\Tienda;

use App\Models\Product;
use App\Models\User;
use App\Precios\PrecioResuelto;
use App\Precios\ResolutorPrecios;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Carrito en sesión: solo guarda [product_id => cantidad]. El precio se
 * recalcula en el servidor en cada petición, así que las escalas por cantidad
 * se aplican solas al cambiar las unidades.
 */
class Carrito
{
    private const CLAVE = 'carrito';

    public function __construct(
        private Session $session,
        private ResolutorPrecios $resolutor,
    ) {}

    public function agregar(Product $producto, int $cantidad = 1): void
    {
        $items = $this->items();
        $items[$producto->id] = min(9999, ($items[$producto->id] ?? 0) + $cantidad);
        $this->session->put(self::CLAVE, $items);
    }

    public function actualizar(Product $producto, int $cantidad): void
    {
        $items = $this->items();

        if ($cantidad < 1) {
            unset($items[$producto->id]);
        } else {
            $items[$producto->id] = min(9999, $cantidad);
        }

        $this->session->put(self::CLAVE, $items);
    }

    public function vaciar(): void
    {
        $this->session->forget(self::CLAVE);
    }

    /** @return array<int, int> */
    public function items(): array
    {
        return $this->session->get(self::CLAVE, []);
    }

    public function cantidad(): int
    {
        return array_sum($this->items());
    }

    /** @return Collection<int, array{producto: Product, cantidad: int, precio: PrecioResuelto, subtotal: BigDecimal}> */
    public function lineas(?User $cliente): Collection
    {
        $items = $this->items();
        $productos = Product::where('active', true)->whereIn('id', array_keys($items))->orderBy('name')->get();
        $precios = $this->resolutor->paraProductos($productos, $cliente, $items);

        return $productos->map(fn (Product $p) => [
            'producto' => $p,
            'cantidad' => $items[$p->id],
            'precio' => $precios[$p->id],
            'subtotal' => $precios[$p->id]->total($items[$p->id]),
        ])->values();
    }

    /** @return array{lista: BigDecimal, total: BigDecimal, ahorro: BigDecimal} */
    public function totales(Collection $lineas): array
    {
        $lista = $lineas->reduce(fn (BigDecimal $s, $l) => $s->plus($l['precio']->lista->multipliedBy($l['cantidad'])), BigDecimal::zero());
        $total = $lineas->reduce(fn (BigDecimal $s, $l) => $s->plus($l['subtotal']), BigDecimal::zero());

        return ['lista' => $lista, 'total' => $total, 'ahorro' => $lista->minus($total)];
    }
}
