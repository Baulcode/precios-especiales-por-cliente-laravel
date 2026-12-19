<?php

namespace App\Precios;

use App\Models\Product;
use App\Models\SpecialPrice;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Decide qué precio paga cada cliente.
 *
 * Reglas posibles, de la más específica a la más general:
 *   1. Precio especial del cliente para ese producto.
 *   2. Precio especial del grupo del cliente para ese producto.
 *   3. Descuento general del grupo en todo el catálogo.
 *   4. Precio de lista.
 *
 * Cada regla de los niveles 1 y 2 puede exigir una cantidad mínima (escalas)
 * y tener fechas de vigencia.
 */
class ResolutorPrecios
{
    public function resolver(Product $producto, ?User $cliente, int $cantidad = 1, ?CarbonInterface $fecha = null): PrecioResuelto
    {
        $reglas = $cliente ? $this->reglas($cliente, [$producto->id], $fecha ?? now())->get($producto->id, collect()) : collect();

        return $this->elegir($producto, $cliente, $cantidad, $reglas);
    }

    /**
     * Resuelve muchos productos con una sola consulta (para el catálogo y el carrito).
     *
     * @param  array<int, int>  $cantidades  [product_id => cantidad]; por defecto 1
     * @return Collection<int, PrecioResuelto> indexada por product_id
     */
    public function paraProductos(Collection $productos, ?User $cliente, array $cantidades = []): Collection
    {
        $reglas = $cliente ? $this->reglas($cliente, $productos->modelKeys(), now()) : collect();

        return $productos->mapWithKeys(fn (Product $p) => [
            $p->id => $this->elegir($p, $cliente, $cantidades[$p->id] ?? 1, $reglas->get($p->id, collect())),
        ]);
    }

    /**
     * Escalas por cantidad que mejoran el precio unitario.
     *
     * @return Collection<int, PrecioResuelto> indexada por cantidad mínima
     */
    public function escalas(Product $producto, ?User $cliente): Collection
    {
        if (! $cliente) {
            return collect();
        }

        $reglas = $this->reglas($cliente, [$producto->id], now())->get($producto->id, collect());
        $base = $this->elegir($producto, $cliente, 1, $reglas);

        return $reglas->pluck('min_quantity')->filter(fn ($c) => $c > 1)->unique()->sort()->values()
            ->mapWithKeys(fn ($c) => [$c => $this->elegir($producto, $cliente, $c, $reglas)])
            ->filter(fn (PrecioResuelto $p) => $p->precio->isLessThan($base->precio));
    }

    /**
     * Explica, regla por regla, por qué se aplica o se descarta (para el simulador).
     *
     * @return array{resultado: PrecioResuelto, reglas: list<array{descripcion: string, precio: ?BigDecimal, estado: string}>}
     */
    public function explicar(Product $producto, User $cliente, int $cantidad, CarbonInterface $fecha): array
    {
        $resultado = $this->resolver($producto, $cliente, $cantidad, $fecha);
        $lista = BigDecimal::of($producto->price);
        $filas = [];

        $todas = SpecialPrice::with('group')->where('product_id', $producto->id)->paraCliente($cliente)
            ->orderByRaw('user_id is null')->orderByDesc('min_quantity')->get();

        foreach ($todas as $regla) {
            $precio = $regla->aplicarA($lista);

            $estado = match (true) {
                $regla->starts_at && $regla->starts_at->gt($fecha->copy()->startOfDay()) => 'Descartada: todavía no está vigente (desde '.$regla->starts_at->format('d/m/Y').')',
                $regla->ends_at && $regla->ends_at->lt($fecha->copy()->startOfDay()) => 'Descartada: vencida el '.$regla->ends_at->format('d/m/Y'),
                $regla->min_quantity > $cantidad => "Descartada: exige al menos {$regla->min_quantity} unidades",
                $resultado->regla?->is($regla) => 'Aplicada',
                default => $this->estrategia() === 'mejor_precio'
                    ? 'Descartada: hay un precio mejor'
                    : 'Descartada: hay una regla con más prioridad',
            };

            $filas[] = ['descripcion' => $regla->descripcion(), 'precio' => $precio, 'estado' => $estado];
        }

        if ($cliente->group && BigDecimal::of($cliente->group->discount_percent)->isPositive()) {
            $general = $this->descuentoGrupo($cliente, $lista);
            $filas[] = [
                'descripcion' => $general->descripcion,
                'precio' => $general->precio,
                'estado' => $resultado->origen === PrecioResuelto::DESCUENTO_GRUPO ? 'Aplicada' : 'Descartada: hay una regla con más prioridad o mejor precio',
            ];
        }

        return ['resultado' => $resultado, 'reglas' => $filas];
    }

    public function estrategia(): string
    {
        return config('precios.estrategia') === 'mejor_precio' ? 'mejor_precio' : 'prioridad';
    }

    /** @param  Collection<int, SpecialPrice>  $reglas  reglas vigentes del producto para el cliente */
    private function elegir(Product $producto, ?User $cliente, int $cantidad, Collection $reglas): PrecioResuelto
    {
        $lista = BigDecimal::of($producto->price);

        if (! $cliente) {
            return PrecioResuelto::deLista($lista);
        }

        $candidatos = $reglas
            ->filter(fn (SpecialPrice $r) => $r->min_quantity <= $cantidad)
            ->map(fn (SpecialPrice $r) => new PrecioResuelto(
                $lista,
                $r->aplicarA($lista),
                $r->esDeCliente() ? PrecioResuelto::CLIENTE : PrecioResuelto::GRUPO,
                $r->descripcion(),
                $r,
            ));

        if ($cliente->group && BigDecimal::of($cliente->group->discount_percent)->isPositive()) {
            $candidatos->push($this->descuentoGrupo($cliente, $lista));
        }

        if ($this->estrategia() === 'mejor_precio') {
            // El precio de lista también compite: un precio especial nunca puede perjudicar al cliente.
            return $candidatos->push(PrecioResuelto::deLista($lista))
                ->sort(fn (PrecioResuelto $a, PrecioResuelto $b) => [$a->precio->compareTo($b->precio), $a->nivel()] <=> [0, $b->nivel()])
                ->first();
        }

        return $candidatos
            ->sort(fn (PrecioResuelto $a, PrecioResuelto $b) => [$a->nivel(), $b->regla?->min_quantity ?? 0, $b->regla?->id ?? 0]
                <=> [$b->nivel(), $a->regla?->min_quantity ?? 0, $a->regla?->id ?? 0])
            ->first() ?? PrecioResuelto::deLista($lista);
    }

    private function descuentoGrupo(User $cliente, BigDecimal $lista): PrecioResuelto
    {
        $porcentaje = BigDecimal::of($cliente->group->discount_percent);

        return new PrecioResuelto(
            $lista,
            $lista->multipliedBy(BigDecimal::of(100)->minus($porcentaje))->dividedBy(100, 2, RoundingMode::HalfUp),
            PrecioResuelto::DESCUENTO_GRUPO,
            'Descuento general del grupo '.$cliente->group->name.' (-'.rtrim(rtrim((string) $porcentaje, '0'), '.').' %)',
        );
    }

    /**
     * Todas las reglas vigentes del cliente (suyas y de su grupo) para varios productos, en una consulta.
     *
     * @return Collection<int, Collection<int, SpecialPrice>> agrupadas por product_id
     */
    private function reglas(User $cliente, array $productos, CarbonInterface $fecha): Collection
    {
        return SpecialPrice::with('group')
            ->whereIn('product_id', $productos)
            ->paraCliente($cliente)
            ->vigentes($fecha)
            ->get()
            ->groupBy('product_id');
    }
}
