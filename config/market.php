<?php

/*
 | Which country this RentDesk install serves. Set RENTDESK_MARKET=ke (Kenya) or zm (Zambia) in .env.
 | Public pages and money formatting read from here, so one codebase can be deployed in both countries.
 */
return [
    'current' => env('RENTDESK_MARKET', 'ke'),

    'markets' => [
        'ke' => [
            'country' => 'Kenya',
            'currency' => 'KES',
            'currency_prefix' => 'KES ',
            'mobile_money' => ['M-Pesa', 'Airtel Money'],
            'dial_code' => '254',
            'phone_placeholder' => '0712 345 678',
            'example_area' => 'Kilimani',
            'example_rent_cents' => 3500000,
        ],
        'zm' => [
            'country' => 'Zambia',
            'currency' => 'ZMW',
            'currency_prefix' => 'K',
            'mobile_money' => ['Airtel Money', 'MTN MoMo', 'Zamtel Kwacha'],
            'dial_code' => '260',
            'phone_placeholder' => '097 123 4567',
            'example_area' => 'Woodlands',
            'example_rent_cents' => 650000,
        ],
    ],
];
