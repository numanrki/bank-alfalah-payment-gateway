<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bank Alfalah Payment Gateway Configuration
    |--------------------------------------------------------------------------
    |
    | Get these credentials from the Bank Alfalah Merchant Portal.
    | Set sandbox to true for testing, false for production.
    |
    */

    'merchant_id'       => env('BANK_ALFALAH_MERCHANT_ID', ''),
    'store_id'          => env('BANK_ALFALAH_STORE_ID', ''),
    'merchant_hash'     => env('BANK_ALFALAH_MERCHANT_HASH', ''),
    'merchant_username' => env('BANK_ALFALAH_MERCHANT_USERNAME', ''),
    'merchant_password' => env('BANK_ALFALAH_MERCHANT_PASSWORD', ''),
    'key1'              => env('BANK_ALFALAH_KEY1', ''),
    'key2'              => env('BANK_ALFALAH_KEY2', ''),
    'sandbox'           => env('BANK_ALFALAH_SANDBOX', true),

];
