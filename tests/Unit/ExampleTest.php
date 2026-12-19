<?php

namespace Tests\Unit;

use App\Precios\Formato;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    protected bool $seed = false;

    public function test_formatea_importes_en_soles(): void
    {
        $this->assertSame('S/ 1,234.50', Formato::moneda('1234.5'));
        $this->assertSame('S/ 0.00', Formato::moneda('0'));
        $this->assertSame('-S/ 5.10', Formato::moneda('-5.1'));
    }
}
