<?php
use Middleware\SignedUrlMiddleware;

return [
  'global' => [
    Middleware\MiddlewareA::class,
    Middleware\MiddlewareB::class,
    Middleware\MiddlewareC::class,
  ],
  'aliases' => [
    'signed' => SignedUrlMiddleware::class,
    'signature' => SignedUrlMiddleware::class, // if you used both names
    'guest' => Middleware\GuestMiddleware::class, // if you have one
    'auth'  => Middleware\AuthMiddleware::class,  // if you have one
  ],
];

