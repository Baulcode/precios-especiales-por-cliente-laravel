<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\SpecialPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TiendaTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function producto(string $sku): Product
    {
        return Product::where('sku', $sku)->firstOrFail();
    }

    public function test_un_visitante_ve_los_precios_de_lista(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('S/ 18.90')->assertSee('S/ 549.00')
            ->assertDontSee('S/ 15.50');
    }

    public function test_cada_cliente_ve_sus_precios_en_el_catalogo(): void
    {
        $this->actingAs($this->cliente('distribuidor@ejemplo.com'))->get('/')->assertOk()
            ->assertSee('S/ 15.50')->assertSee('-18 %')
            ->assertSee('S/ 72.00')->assertSee('S/ 439.20')
            ->assertSee('Precio especial del cliente (-20 %)');

        $this->actingAs($this->cliente('mayorista@ejemplo.com'))->get('/')->assertOk()
            ->assertSee('S/ 17.96')->assertDontSee('S/ 15.50');
    }

    public function test_el_detalle_muestra_las_escalas_del_cliente(): void
    {
        $this->actingAs($this->cliente('distribuidor@ejemplo.com'))
            ->get(route('catalogo.show', $this->producto('PAP-A4-500')))
            ->assertOk()->assertSee('Precios por volumen para ti')
            ->assertSee('50 o más')->assertSee('S/ 14.20');
    }

    public function test_el_carrito_aplica_la_escala_al_cambiar_la_cantidad(): void
    {
        $papel = $this->producto('PAP-A4-500');
        $this->actingAs($this->cliente('distribuidor@ejemplo.com'));

        $this->post(route('carrito.agregar', $papel), ['cantidad' => 10]);
        $this->get('/carrito')->assertSee('S/ 155.00');

        $this->patch(route('carrito.actualizar', $papel), ['cantidad' => 50]);
        // 50 × S/ 14.20 = S/ 710.00 frente a S/ 945.00 de lista.
        $this->get('/carrito')->assertSee('S/ 710.00')->assertSee('S/ 945.00')->assertSee('-S/ 235.00');
    }

    public function test_el_pedido_guarda_el_precio_y_la_regla_aplicada(): void
    {
        $cliente = $this->cliente('distribuidor@ejemplo.com');
        $this->actingAs($cliente);
        $this->post(route('carrito.agregar', $this->producto('PAP-A4-500')), ['cantidad' => 50]);
        $this->post(route('carrito.agregar', $this->producto('TON-HP-85A')), ['cantidad' => 2]);

        $this->post('/pedidos')->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame('854.00', $order->total);         // 710.00 + 144.00
        $this->assertSame('1123.00', $order->subtotal_list); // 945.00 + 178.00
        $this->assertSame('269.00', $order->discount);

        $toner = $order->items->firstWhere('sku', 'TON-HP-85A');
        $this->assertSame('72.00', $toner->unit_price);
        $this->assertSame('Precio especial del cliente (fijo)', $toner->price_source);
        $this->assertNotNull($toner->special_price_id);

        // Borrar la regla no cambia el pedido ya registrado.
        SpecialPrice::find($toner->special_price_id)->delete();
        $this->get(route('pedidos.show', $order))->assertOk()->assertSee('S/ 854.00')->assertSee('Precio especial del cliente (fijo)');
    }

    public function test_para_pedir_hay_que_iniciar_sesion(): void
    {
        $this->post(route('carrito.agregar', $this->producto('PAP-A4-500')));

        $this->post('/pedidos')->assertRedirect('/login');
        $this->assertSame(0, Order::count());
    }

    public function test_nadie_ve_el_pedido_de_otro_cliente(): void
    {
        $this->actingAs($this->cliente('distribuidor@ejemplo.com'));
        $this->post(route('carrito.agregar', $this->producto('USB-64')));
        $this->post('/pedidos');
        $order = Order::firstOrFail();

        $this->actingAs($this->cliente('mayorista@ejemplo.com'))->get(route('pedidos.show', $order))->assertNotFound();
        $this->actingAs($this->cliente('admin@ejemplo.com'))->get(route('pedidos.show', $order))->assertOk();
    }
}
