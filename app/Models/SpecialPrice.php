<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecialPrice extends Model
{
    public const FIJO = 'fixed';

    public const PORCENTAJE = 'percent';

    protected $fillable = [
        'product_id', 'user_id', 'customer_group_id', 'type', 'value', 'min_quantity', 'starts_at', 'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_quantity' => 'integer',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }

    /** Reglas que pueden aplicarse a este cliente: las suyas y las de su grupo. */
    public function scopeParaCliente(Builder $query, User $cliente): Builder
    {
        return $query->where(function (Builder $q) use ($cliente) {
            $q->where('user_id', $cliente->id);

            if ($cliente->customer_group_id) {
                $q->orWhere('customer_group_id', $cliente->customer_group_id);
            }
        });
    }

    /** Reglas vigentes en una fecha (sin fechas = siempre vigente). */
    public function scopeVigentes(Builder $query, CarbonInterface $fecha): Builder
    {
        $dia = $fecha->toDateString();

        return $query
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhereDate('starts_at', '<=', $dia))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $dia));
    }

    /** Precio que resulta de aplicar esta regla a un precio de lista. Nunca negativo. */
    public function aplicarA(BigDecimal|string $lista): BigDecimal
    {
        $precio = $this->type === self::PORCENTAJE
            ? BigDecimal::of($lista)->multipliedBy(BigDecimal::of(100)->minus($this->value))->dividedBy(100, 2, RoundingMode::HalfUp)
            : BigDecimal::of($this->value)->toScale(2, RoundingMode::HalfUp);

        return BigDecimal::max($precio, BigDecimal::zero());
    }

    public function esDeCliente(): bool
    {
        return $this->user_id !== null;
    }

    public function descripcion(): string
    {
        $ambito = $this->esDeCliente() ? 'Precio especial del cliente' : 'Precio del grupo '.($this->group?->name ?? '');
        $valor = $this->type === self::PORCENTAJE ? '-'.rtrim(rtrim($this->value, '0'), '.').' %' : 'fijo';
        $cantidad = $this->min_quantity > 1 ? " desde {$this->min_quantity} uds." : '';

        return trim("{$ambito} ({$valor}){$cantidad}");
    }
}
