<?php

return [

    'mailbox' => [
        'from_address' => env('CREDENTIALING_MAIL_FROM', 'credentialing@revantagehbs.com'),
        'from_name' => env('CREDENTIALING_MAIL_FROM_NAME', 'Revantage Credentialing'),
    ],

    'business_days' => [
        'exclude_weekends' => true,
        'holidays' => [],
    ],

    'documents' => [
        'disk' => env('DOCUMENTS_DISK', 'local'),
        'encrypt_at_rest' => filter_var(env('DOCUMENTS_ENCRYPT_AT_REST', true), FILTER_VALIDATE_BOOLEAN),
    ],

];
