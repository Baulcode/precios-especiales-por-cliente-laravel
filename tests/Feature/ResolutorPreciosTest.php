<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SpecialPrice;
use App\Models\User;
use App\Precios\PrecioResuelto;
use App\Precios\ResolutorPrecios;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResolutorPreciosTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $email): User
    {
        return User::with('group')->where('email', $email)->firstOrFail();
    }

    private function producto(string $sku): Product
    {
        return Product::where('sku', $sku)->firstOrFail();
    }

    private function precio(string $sku, ?string $email, int $cantidad = 1, $fecha = null): PrecioResuelto
    {
        return app(ResolutorPrecios::class)->resolver(
            $this->producto($sku), $email ? $this->cliente($email) : null, $cantidad, $fecha,
        );
    }

    public function test_un_visitante_y_un_cliente_sin_grupo_pagan_el_precio_de_lista(): void
    {
        $this->assertSame('18.90', (string) $this->precio('PAP-A4-500', null)->precio);

        $sinGrupo = $this->precio('PAP-A4-500', 'cliente@ejemplo.com');
        $this->assertSame('18.90', (string) $sinGrupo->precio);
        $this->assertSame(PrecioResuelto::LISTA, $sinGrupo->origen);
    }

    public function test_el_precio_del_grupo_gana_al_descuento_general(): void
    {
        // Distribuidor: precio fijo S/ 15.50 frente al 10 % general (S/ 17.01).
        $precio = $this->precio('PAP-A4-500', 'distribuidor@ejemplo.com');

        $this->assertSame('15.50', (string) $precio->precio);
        $this->assertSame(PrecioResuelto::GRUPO, $precio->origen);
        $this->assertSame('18', $precio->porcentajeAhorro());
    }

    public function test_las_escalas_por_cantidad_mejoran_el_precio(): void
    {
        $this->assertSame('15.50', (string) $this->precio('PAP-A4-500', 'distribuidor@ejemplo.com', 49)->precio);
        $this->assertSame('14.20', (string) $this->precio('PAP-A4-500', 'distribuidor@ejemplo.com', 50)->precio);

        // Mayorista: 5 % general (17.955 → 17.96) y 8 % desde 20 unidades (17.388 → 17.39).
        $this->assertSame('17.96', (string) $this->precio('PAP-A4-500', 'mayorista@ejemplo.com', 1)->precio);
        $this->assertSame('17.39', (string) $this->precio('PAP-A4-500', 'mayorista@ejemplo.com', 20)->precio);
    }

    public function test_el_precio_del_cliente_tiene_prioridad_sobre_el_del_grupo(): void
    {
        $precio = $this->precio('TON-HP-85A', 'distribuidor@ejemplo.com', 10);

        // Cliente: S/ 72.00 fijo; grupo: -18 % desde 10 (S/ 72.98).
        $this->assertSame('72.00', (string) $precio->precio);
        $this->assertSame(PrecioResuelto::CLIENTE, $precio->origen);
    }

    public function test_respeta_las_fechas_de_vigencia(): void
    {
        $this->assertSame('439.20', (string) $this->precio('SIL-ERG', 'distribuidor@ejemplo.com')->precio);

        // Cuando termina la promoción vuelve el 10 % general del grupo.
        $this->assertSame('494.10', (string) $this->precio('SIL-ERG', 'distribuidor@ejemplo.com', 1, now()->addDays(40))->precio);

        // La regla de los bolígrafos venció el mes pasado.
        $this->assertSame('8.55', (string) $this->precio('BOL-AZ-12', 'distribuidor@ejemplo.com')->precio);
    }

    public function test_con_mejor_precio_gana_la_regla_mas_barata(): void
    {
        $this->assertSame('6.08', (string) $this->precio('CUA-A4-100', 'distribuidor@ejemplo.com')->precio);

        config(['precios.estrategia' => 'mejor_precio']);
        $precio = $this->precio('CUA-A4-100', 'distribuidor@ejemplo.com');

        $this->assertSame('5.76', (string) $precio->precio);
        $this->assertSame(PrecioResuelto::DESCUENTO_GRUPO, $precio->origen);
    }

    public function test_un_precio_fijo_mayor_que_el_de_lista_solo_se_aplica_con_prioridad(): void
    {
        $cliente = $this->cliente('cliente@ejemplo.com');
        $cliente->specialPrices()->create(['product_id' => $this->producto('GRA-26-6')->id, 'type' => SpecialPrice::FIJO, 'value' => '5.00']);

        $this->assertSame('5.00', (string) $this->precio('GRA-26-6', 'cliente@ejemplo.com')->precio);
        $this->assertFalse($this->precio('GRA-26-6', 'cliente@ejemplo.com')->esEspecial());

        config(['precios.estrategia' => 'mejor_precio']);
        $this->assertSame('4.20', (string) $this->precio('GRA-26-6', 'cliente@ejemplo.com')->precio);
    }

    public function test_un_descuento_del_100_por_ciento_deja_el_precio_en_cero(): void
    {
        $cliente = $this->cliente('cliente@ejemplo.com');
        $cliente->specialPrices()->create(['product_id' => $this->producto('GRA-26-6')->id, 'type' => SpecialPrice::PORCENTAJE, 'value' => '100']);

        $this->assertSame('0.00', (string) $this->precio('GRA-26-6', 'cliente@ejemplo.com')->precio);
    }

    public function test_resuelve_todo_el_catalogo_con_una_sola_consulta_de_reglas(): void
    {
        $productos = Product::all();
        $cliente = $this->cliente('distribuidor@ejemplo.com');

        DB::enableQueryLog();
        $precios = app(ResolutorPrecios::class)->paraProductos($productos, $cliente);
        $consultas = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'special_prices'));

        $this->assertCount(8, $precios);
        $this->assertCount(1, $consultas);
        $this->assertSame('11.52', (string) $precios[$this->producto('ARC-PAL-A4')->id]->precio);
    }

    public function test_las_escalas_solo_muestran_cantidades_que_mejoran_el_precio(): void
    {
        $resolutor = app(ResolutorPrecios::class);
        $cliente = $this->cliente('distribuidor@ejemplo.com');

        $papel = $resolutor->escalas($this->producto('PAP-A4-500'), $cliente);
        $this->assertSame([50], $papel->keys()->all());
        $this->assertSame('14.20', (string) $papel[50]->precio);

        // El -18 % del grupo desde 10 tóneres no mejora el precio fijo del cliente.
        $this->assertTrue($resolutor->escalas($this->producto('TON-HP-85A'), $cliente)->isEmpty());
        $this->assertTrue($resolutor->escalas($this->producto('PAP-A4-500'), null)->isEmpty());
    }

    public function test_el_simulador_explica_cada_regla(): void
    {
        $explicacion = app(ResolutorPrecios::class)->explicar(
            $this->producto('PAP-A4-500'), $this->cliente('distribuidor@ejemplo.com'), 10, now(),
        );

        $estados = collect($explicacion['reglas'])->pluck('estado', 'descripcion');

        $this->assertSame('15.50', (string) $explicacion['resultado']->precio);
        $this->assertSame('Aplicada', $estados['Precio del grupo Distribuidor (fijo)']);
        $this->assertSame('Descartada: exige al menos 50 unidades', $estados['Precio del grupo Distribuidor (fijo) desde 50 uds.']);
        $this->assertStringStartsWith('Descartada', $estados['Descuento general del grupo Distribuidor (-10 %)']);
    }
}
