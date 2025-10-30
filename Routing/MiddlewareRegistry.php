<?php
// Returns a map of alias => fully-qualified class
return [
    'signature' => \Middleware\SignedUrlMiddleware::class,
    // Keep your existing aliases if they live here too:
    'auth'      => \Middleware\AuthenticationMiddleware::class ?? null,
    'guest'     => \Middleware\GuestMiddleware::class ?? null,
];
