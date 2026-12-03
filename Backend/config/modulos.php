<?php

/*
|--------------------------------------------------------------------------
| Módulos y planes
|--------------------------------------------------------------------------
|
| Mercadi-yos es gratuito para la comunidad. Los negocios tienen un plan
| gratuito con catálogo básico; los módulos de pago (Catálogo completo y
| Pedidos) se activan por negocio en `negocio_modulos`.
|
*/

return [

    // Interruptor global del módulo de pedidos. Apagado, ningún negocio
    // recibe pedidos por la plataforma aunque tenga el módulo vigente: la
    // ficha ofrece "Mi lista" para consultar por WhatsApp.
    'pedidos' => [
        'habilitado' => (bool) env('MODULO_PEDIDOS', false),
    ],

    // Límites del plan gratuito (catálogo básico).
    'gratis' => [
        'max_productos' => (int) env('PLAN_GRATIS_MAX_PRODUCTOS', 20),
        'max_imagenes_producto' => (int) env('PLAN_GRATIS_MAX_IMAGENES', 1),
        'max_ofertas_activas' => 2,
    ],

    // Días de gracia después de vencer un módulo de pago.
    'dias_gracia' => 7,

    'zona_horaria' => env('APP_COMMUNITY_TIMEZONE', 'America/Mexico_City'),

];
