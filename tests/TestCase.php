<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Cada test parte de los datos de ejemplo: 8 productos, 2 grupos, 4 usuarios y sus reglas. */
    protected bool $seed = true;
}
