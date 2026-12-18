<?php

/*
 * Nataye Academy payment details shown to schools and families (Decision #112).
 * Until online payment is connected, people pay by transfer and send a request
 * with the reference, or buy an access code from Nataye.
 */
return [
    'payment' => [
        'telebirr' => env('ACADEMY_TELEBIRR'),
        'bank' => env('ACADEMY_BANK'),
        'phone' => env('ACADEMY_PHONE'),
    ],
];
