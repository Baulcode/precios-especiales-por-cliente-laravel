<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerGroup;
use App\Models\SpecialPrice;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PrecioEspecialController extends Controller
{
    public function storeCliente(Request $request, User $cliente): RedirectResponse
    {
        abort_if($cliente->is_admin, 404);
        $cliente->specialPrices()->create($this->validar($request));

        return back()->with('success', 'Precio especial añadido.');
    }

    public function storeGrupo(Request $request, CustomerGroup $grupo): RedirectResponse
    {
        $grupo->specialPrices()->create($this->validar($request));

        return back()->with('success', 'Precio del grupo añadido.');
    }

    public function destroy(SpecialPrice $precio): RedirectResponse
    {
        $precio->delete();

        return back()->with('success', 'Regla eliminada.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', Rule::in([SpecialPrice::FIJO, SpecialPrice::PORCENTAJE])],
            'value' => ['required', 'numeric', 'min:0', 'max:9999999', Rule::when($request->input('type') === SpecialPrice::PORCENTAJE, ['max:100'])],
            'min_quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
    }
}
