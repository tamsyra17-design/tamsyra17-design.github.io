<?php

return [

    /*
    | Account details shown to customers who choose bank transfer. Kept in the
    | environment rather than the public settings table so they are only
    | revealed alongside a placed order.
    */
    'bank_transfer' => [
        'bank_name' => env('BANK_TRANSFER_BANK_NAME'),
        'account_name' => env('BANK_TRANSFER_ACCOUNT_NAME'),
        'account_number' => env('BANK_TRANSFER_ACCOUNT_NUMBER'),
        'iban' => env('BANK_TRANSFER_IBAN'),
        'swift' => env('BANK_TRANSFER_SWIFT'),
    ],

    /*
    | Online gateways. A gateway's webhook is accepted only when it carries an
    | X-Signature header: hex HMAC-SHA256 of the raw request body, keyed with
    | that gateway's webhook_secret. A gateway without a secret rejects every
    | webhook, so a fake "paid" call can never mark an order paid.
    */
    'gateways' => [
        'thawani' => ['webhook_secret' => env('THAWANI_WEBHOOK_SECRET')],
        'stripe' => ['webhook_secret' => env('STRIPE_WEBHOOK_SECRET')],
    ],

];
