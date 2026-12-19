<?php

namespace Tests\Feature;

use App\Models\CustomerGroup;
use App\Models\Product;
use App\Models\SpecialPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::where('email', 'admin@ejemplo.com')->firstOrFail();
    }

    private function cliente(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_el_panel_exige_un_administrador(): void
    {
        $this->get('/admin/clientes')->assertRedirect('/login');
        $this->actingAs($this->cliente('distribuidor@ejemplo.com'))->get('/admin/clientes')->assertForbidden();
    }

    public function test_lista_clientes_y_grupos(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/clientes')->assertOk()->assertSee('Comercial Andina SAC')->assertSee('Distribuidor');
        $this->get('/admin/grupos')->assertOk()->assertSee('Mayorista')->assertSee('10 %');
        $this->get(route('admin.clientes.edit', $this->cliente('distribuidor@ejemplo.com')))
            ->assertOk()->assertSee('S/ 72.00')->assertSee('vencida');
    }

    public function test_anade_y_elimina_un_precio_especial_del_cliente(): void
    {
        $cliente = $this->cliente('cliente@ejemplo.com');
        $usb = Product::where('sku', 'USB-64')->first();

        $this->actingAs($this->admin())
            ->post(route('admin.clientes.precios.store', $cliente), [
                'product_id' => $usb->id, 'type' => 'percent', 'value' => '12.5', 'min_quantity' => 5,
            ])->assertSessionHasNoErrors();

        $regla = $cliente->specialPrices()->first();
        $this->assertSame('12.50', $regla->value);
        $this->assertSame(5, $regla->min_quantity);

        $this->delete(route('admin.precios.destroy', $regla));
        $this->assertSame(0, $cliente->specialPrices()->count());
    }

    public function test_valida_porcentajes_y_fechas(): void
    {
        $cliente = $this->cliente('cliente@ejemplo.com');
        $usb = Product::where('sku', 'USB-64')->first();
        $this->actingAs($this->admin());

        $this->post(route('admin.clientes.precios.store', $cliente), [
            'product_id' => $usb->id, 'type' => 'percent', 'value' => '120', 'min_quantity' => 1,
        ])->assertSessionHasErrors('value');

        $this->post(route('admin.clientes.precios.store', $cliente), [
            'product_id' => $usb->id, 'type' => 'fixed', 'value' => '20', 'min_quantity' => 1,
            'starts_at' => '2026-12-20', 'ends_at' => '2026-12-10',
        ])->assertSessionHasErrors('ends_at');

        $this->assertSame(0, SpecialPrice::where('user_id', $cliente->id)->count());
    }

    public function test_cambia_el_grupo_de_un_cliente_y_crea_grupos(): void
    {
        $cliente = $this->cliente('cliente@ejemplo.com');
        $mayorista = CustomerGroup::where('slug', 'mayorista')->first();
        $this->actingAs($this->admin());

        $this->put(route('admin.clientes.update', $cliente), ['customer_group_id' => $mayorista->id]);
        $this->assertSame($mayorista->id, $cliente->fresh()->customer_group_id);

        $this->post(route('admin.grupos.store'), ['name' => 'Corporativo', 'discount_percent' => '12'])->assertRedirect();
        $grupo = CustomerGroup::where('slug', 'corporativo')->firstOrFail();
        $this->assertSame('12.00', $grupo->discount_percent);

        $this->post(route('admin.grupos.precios.store', $grupo), [
            'product_id' => Product::first()->id, 'type' => 'fixed', 'value' => '10', 'min_quantity' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, $grupo->specialPrices()->count());
    }

    public function test_el_simulador_muestra_el_precio_y_las_reglas(): void
    {
        $this->actingAs($this->admin())->get(route('admin.simulador', [
            'cliente' => $this->cliente('distribuidor@ejemplo.com')->id,
            'producto' => Product::where('sku', 'BOL-AZ-12')->first()->id,
            'cantidad' => 1,
        ]))->assertOk()
            ->assertSee('S/ 8.55')
            ->assertSee('Descartada: vencida el')
            ->assertSee('Descuento general del grupo Distribuidor (-10 %)');
    }

    public function test_lista_los_pedidos(): void
    {
        $this->actingAs($this->admin())->get('/admin/pedidos')->assertOk()->assertSee('Todavía no hay pedidos');
    }
}
