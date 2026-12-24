<?php

return [
    /*
    | FreshHarvest display conventions. Money is stored as decimal(12,2)
    | and quantities as decimal(12,3) so fractional kilograms stay exact.
    */
    'currency' => env('APP_CURRENCY', 'PKR'),
    'currency_symbol' => 'Rs',
    'date_format' => 'd-m-Y',
    'datetime_format' => 'd-m-Y h:i A',
    'tagline' => 'Kaju, Pista, Badam — Fresh & Pure',
];
