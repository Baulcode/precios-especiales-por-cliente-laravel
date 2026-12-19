<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerGroup;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GrupoController extends Controller
{
    public function index(): View
    {
        return view('admin.grupos.index', [
            'grupos' => CustomerGroup::withCount(['users', 'specialPrices'])->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.grupos.form', ['grupo' => new CustomerGroup]);
    }

    public function store(Request $request): RedirectResponse
    {
        $grupo = CustomerGroup::create($this->validar($request) + ['slug' => Str::slug($request->input('name'))]);

        return redirect()->route('admin.grupos.edit', $grupo)->with('success', 'Grupo creado.');
    }

    public function edit(CustomerGroup $grupo): View
    {
        return view('admin.grupos.form', [
            'grupo' => $grupo->load('specialPrices.product', 'users'),
            'productos' => Product::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, CustomerGroup $grupo): RedirectResponse
    {
        $grupo->update($this->validar($request, $grupo));

        return redirect()->route('admin.grupos.edit', $grupo)->with('success', 'Grupo guardado.');
    }

    private function validar(Request $request, ?CustomerGroup $grupo = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:customer_groups,name'.($grupo ? ','.$grupo->id : '')],
            'discount_percent' => ['required', 'numeric', 'between:0,100'],
        ]);
    }
}
