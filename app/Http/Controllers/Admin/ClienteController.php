<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerGroup;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(): View
    {
        return view('admin.clientes.index', [
            'clientes' => User::where('is_admin', false)->with('group')->withCount(['specialPrices', 'orders'])->orderBy('name')->get(),
        ]);
    }

    public function edit(User $cliente): View
    {
        abort_if($cliente->is_admin, 404);

        return view('admin.clientes.edit', [
            'cliente' => $cliente->load('group', 'specialPrices.product'),
            'grupos' => CustomerGroup::orderBy('name')->get(),
            'productos' => Product::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $cliente): RedirectResponse
    {
        abort_if($cliente->is_admin, 404);

        $datos = $request->validate([
            'customer_group_id' => ['nullable', 'exists:customer_groups,id'],
        ]);

        $cliente->update(['customer_group_id' => $datos['customer_group_id'] ?? null]);

        return redirect()->route('admin.clientes.edit', $cliente)->with('success', 'Grupo del cliente actualizado.');
    }
}
