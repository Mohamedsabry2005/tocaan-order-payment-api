<?php

return [
    'credit_card' => [
        'api_key' => env('CREDIT_CARD_GATEWAY_API_KEY'),
        'secret' => env('CREDIT_CARD_GATEWAY_SECRET'),
    ],

    'paypal' => [
        'api_key' => env('PAYPAL_GATEWAY_API_KEY'),
        'secret' => env('PAYPAL_GATEWAY_SECRET'),
    ],
];
