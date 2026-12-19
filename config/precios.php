<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Estrategia para elegir el precio
    |--------------------------------------------------------------------------
    |
    | prioridad:    gana la regla más específica (cliente > grupo > descuento
    |               general del grupo), aunque otra regla dé un precio menor.
    | mejor_precio: se calculan todas las reglas aplicables y gana la más
    |               barata para el cliente.
    |
    */

    'estrategia' => env('PRECIOS_ESTRATEGIA', 'prioridad'),

    // Símbolo y decimales de la moneda de la tienda.
    'moneda' => [
        'simbolo' => env('PRECIOS_SIMBOLO', 'S/'),
        'decimales' => 2,
    ],

];
