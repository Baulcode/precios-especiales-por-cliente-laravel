<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_muestra_el_catalogo(): void
    {
        $this->get('/')->assertOk()->assertSee('Catálogo');
    }
}
