<?php

return [

    /*
     * Your secret key (sk_test_... or sk_live_...) from the Paystack dashboard.
     */
    'secret_key' => env('PAYSTACK_SECRET_KEY'),

    /*
     * Where Paystack sends customers after payment. Used for every transaction
     * unless you set one with setCallbackUrl() or the 'callback_url' key.
     */
    'callback_url' => env('PAYSTACK_CALLBACK_URL'),

    'webhook' => [

        /*
         * Your webhook signing secret (whsec_...). While rotating secrets, list
         * the new and old ones separated by a comma.
         */
        'secret' => env('PAYSTACK_WEBHOOK_SECRET'),

        /*
         * How old, in seconds, a webhook may be. 0 turns the check off.
         */
        'tolerance' => env('PAYSTACK_WEBHOOK_TOLERANCE', 300),

        /*
         * Accept the older X-Paystack-Signature header, checked with your
         * secret key. Only used when no webhook secret is set.
         */
        'support_legacy_signature' => env('PAYSTACK_WEBHOOK_LEGACY', false),

    ],

];
