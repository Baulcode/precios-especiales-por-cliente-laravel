<?php

namespace App\Precios;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;

class Formato
{
    /** S/ 1,234.50 */
    public static function moneda(BigNumber|string|int $importe): string
    {
        $importe = BigDecimal::of($importe)->toScale(config('precios.moneda.decimales'), RoundingMode::HalfUp);
        [$entero, $decimales] = explode('.', (string) $importe->abs()) + [1 => ''];
        $entero = ltrim(strrev(implode(',', str_split(strrev($entero), 3))), ',');

        return ($importe->isNegative() ? '-' : '').config('precios.moneda.simbolo').' '.$entero.($decimales !== '' ? '.'.$decimales : '');
    }
}
