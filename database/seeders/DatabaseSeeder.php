<?php

namespace Database\Seeders;

use App\Models\CustomerGroup;
use App\Models\Product;
use App\Models\SpecialPrice;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $productos = $this->productos();

        $mayorista = CustomerGroup::create(['name' => 'Mayorista', 'slug' => 'mayorista', 'discount_percent' => 5]);
        $distribuidor = CustomerGroup::create(['name' => 'Distribuidor', 'slug' => 'distribuidor', 'discount_percent' => 10]);

        User::create(['name' => 'Administrador', 'email' => 'admin@ejemplo.com', 'password' => 'password', 'is_admin' => true]);

        $andina = User::create([
            'name' => 'Rosa Quispe', 'company' => 'Comercial Andina SAC', 'email' => 'distribuidor@ejemplo.com',
            'password' => 'password', 'customer_group_id' => $distribuidor->id,
        ]);
        $libreria = User::create([
            'name' => 'Carlos Mendoza', 'company' => 'Librería El Estudiante', 'email' => 'mayorista@ejemplo.com',
            'password' => 'password', 'customer_group_id' => $mayorista->id,
        ]);
        User::create(['name' => 'Juan Pérez', 'email' => 'cliente@ejemplo.com', 'password' => 'password']);

        // Precios del grupo Distribuidor: precio fijo con escala por volumen y % por cantidad.
        $this->regla($distribuidor, $productos['PAP-A4-500'], SpecialPrice::FIJO, '15.50');
        $this->regla($distribuidor, $productos['PAP-A4-500'], SpecialPrice::FIJO, '14.20', 50);
        $this->regla($distribuidor, $productos['TON-HP-85A'], SpecialPrice::PORCENTAJE, '18', 10);

        // Precios del grupo Mayorista.
        $this->regla($mayorista, $productos['PAP-A4-500'], SpecialPrice::PORCENTAJE, '8', 20);

        // Precios propios de Comercial Andina (tienen prioridad sobre los de su grupo).
        $this->regla($andina, $productos['TON-HP-85A'], SpecialPrice::FIJO, '72.00');
        $this->regla($andina, $productos['SIL-ERG'], SpecialPrice::PORCENTAJE, '20', 1, now()->subDays(5), now()->addDays(25));
        $this->regla($andina, $productos['BOL-AZ-12'], SpecialPrice::FIJO, '7.00', 1, now()->subMonths(2), now()->subMonth());
        // Con «prioridad» gana este 5 % del cliente; con «mejor_precio», el 10 % general del grupo.
        $this->regla($andina, $productos['CUA-A4-100'], SpecialPrice::PORCENTAJE, '5');

        // Precio propio de Librería El Estudiante a partir de 10 unidades.
        $this->regla($libreria, $productos['USB-64'], SpecialPrice::FIJO, '27.50', 10);
    }

    /** @return array<string, Product> indexados por SKU */
    private function productos(): array
    {
        $datos = [
            ['PAP-A4-500', 'Papel bond A4 (paquete de 500 hojas)', 'file-earmark-text', '18.90', 'Papel blanco de 75 g para impresoras láser e inyección.'],
            ['TON-HP-85A', 'Tóner compatible HP 85A', 'printer', '89.00', 'Rinde unas 1.600 páginas. Compatible con LaserJet P1102 y M1132.'],
            ['BOL-AZ-12', 'Bolígrafos azules (caja de 12)', 'pen', '9.50', 'Punta media de 1 mm y tinta de secado rápido.'],
            ['ARC-PAL-A4', 'Archivador de palanca A4', 'archive', '12.80', 'Lomo ancho de 8 cm con anillas metálicas y etiqueta.'],
            ['CUA-A4-100', 'Cuaderno A4 de 100 hojas', 'journal', '6.40', 'Tapa dura, hojas cuadriculadas y espiral doble.'],
            ['GRA-26-6', 'Grapas 26/6 (caja de 5000)', 'paperclip', '4.20', 'Grapas galvanizadas para engrapadoras estándar.'],
            ['USB-64', 'Memoria USB 64 GB', 'usb-drive', '32.00', 'USB 3.2 con velocidad de lectura de hasta 100 MB/s.'],
            ['SIL-ERG', 'Silla ergonómica de oficina', 'person-workspace', '549.00', 'Respaldo de malla, soporte lumbar y apoyabrazos regulables.'],
        ];

        $productos = [];

        foreach ($datos as [$sku, $nombre, $icono, $precio, $descripcion]) {
            $productos[$sku] = Product::create([
                'sku' => $sku, 'name' => $nombre, 'slug' => Str::slug($nombre),
                'icon' => $icono, 'price' => $precio, 'description' => $descripcion,
            ]);
        }

        return $productos;
    }

    private function regla(User|CustomerGroup $para, Product $producto, string $tipo, string $valor, int $desde = 1, $inicio = null, $fin = null): void
    {
        $para->specialPrices()->create([
            'product_id' => $producto->id,
            'type' => $tipo,
            'value' => $valor,
            'min_quantity' => $desde,
            'starts_at' => $inicio?->toDateString(),
            'ends_at' => $fin?->toDateString(),
        ]);
    }
}
