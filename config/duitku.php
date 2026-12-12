<?php

return [
    // Set these in .env on the server. Never commit real keys.
    'merchant_code' => env('DUITKU_MERCHANT_CODE'),
    'api_key' => env('DUITKU_API_KEY'),
    'sandbox' => env('DUITKU_SANDBOX', true),
    // Minutes the payment page stays open.
    'expiry_minutes' => (int) env('DUITKU_EXPIRY_MINUTES', 60),

    'endpoints' => [
        'sandbox' => [
            'create_invoice' => 'https://api-sandbox.duitku.com/api/merchant/createInvoice',
            'transaction_status' => 'https://sandbox.duitku.com/webapi/api/merchant/transactionStatus',
        ],
        'production' => [
            'create_invoice' => 'https://api-prod.duitku.com/api/merchant/createInvoice',
            'transaction_status' => 'https://passport.duitku.com/webapi/api/merchant/transactionStatus',
        ],
    ],
];
