<?php

namespace App\Precios;

use App\Models\SpecialPrice;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/** Resultado de calcular el precio de un producto para un cliente y una cantidad. */
final readonly class PrecioResuelto
{
    public const LISTA = 'lista';

    public const CLIENTE = 'cliente';

    public const GRUPO = 'grupo';

    public const DESCUENTO_GRUPO = 'descuento_grupo';

    /** Orden de prioridad: cuanto menor, más específica es la regla. */
    public const NIVELES = [self::CLIENTE => 1, self::GRUPO => 2, self::DESCUENTO_GRUPO => 3, self::LISTA => 4];

    public function __construct(
        public BigDecimal $lista,
        public BigDecimal $precio,
        public string $origen,
        public string $descripcion,
        public ?SpecialPrice $regla = null,
    ) {}

    public static function deLista(BigDecimal $lista): self
    {
        return new self($lista, $lista, self::LISTA, 'Precio de lista');
    }

    public function nivel(): int
    {
        return self::NIVELES[$this->origen];
    }

    public function esEspecial(): bool
    {
        return $this->origen !== self::LISTA && $this->precio->isLessThan($this->lista);
    }

    public function ahorro(): BigDecimal
    {
        return $this->lista->minus($this->precio);
    }

    public function porcentajeAhorro(): string
    {
        if ($this->lista->isZero()) {
            return '0';
        }

        return (string) $this->ahorro()->multipliedBy(100)->dividedBy($this->lista, 0, RoundingMode::HalfUp);
    }

    public function total(int $cantidad): BigDecimal
    {
        return $this->precio->multipliedBy($cantidad);
    }
}
