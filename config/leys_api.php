<?php

return [
    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for L-SalesPro API
    |
    */

    'version' => '1.0.0',
    'prefix' => 'api/v1',
    
    'rate_limiting' => [
        'auth' => [
            'max_attempts' => 5,
            'decay_minutes' => 1,
        ],
        'api' => [
            'max_attempts' => 60,
            'decay_minutes' => 1,
        ],
    ],

    'cache' => [
        'dashboard' => [
            'ttl' => 300, // 5 minutes
        ],
        'products' => [
            'ttl' => 600, // 10 minutes
        ],
    ],

    'stock_reservation' => [
        'timeout_minutes' => 30,
    ],

    'order' => [
        'number_prefix' => 'ORD',
        'number_format' => 'ORD-YYYY-MM-XXX',
    ],
];

