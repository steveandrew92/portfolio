<?php

/*
 * Prepaid service vouchers sold on /vouchers.
 *
 * value: the credit the voucher is worth on an invoice.
 * price: what the buyer pays for it.
 * wait_days: days after payment before the voucher can be used.
 */
return [
    'tiers' => [
        '1m' => ['value' => 1_000_000, 'price' => 950_000, 'wait_days' => 3],
        '5m' => ['value' => 5_000_000, 'price' => 4_850_000, 'wait_days' => 7],
        '10m' => ['value' => 10_000_000, 'price' => 9_700_000, 'wait_days' => 14],
    ],

    // Vouchers expire this many months after they are paid for.
    'valid_months' => 12,

    // Smallest amount that can still be paid online after a voucher.
    'min_online_payment' => 10_000,
];
