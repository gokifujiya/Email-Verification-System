<?php
namespace Middleware;

use Response\HTTPRenderer;

class MiddlewareC implements Middleware {
    public function handle(callable $next): HTTPRenderer
    {
        // ensure session
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        // Preprocess
        error_log(sprintf("Running Middleware %s Preprocess", self::class));
        $pre  = "Editing request from middleware {C}! ";
        $_SESSION['middleware_test_message'] =
            ($_SESSION['middleware_test_message'] ?? '') . $pre;

        $response = $next();

        // Postprocess
        error_log(sprintf("Running Middleware %s Postprocess", self::class));
        $post = "Editing response from middleware {C}! ";
        $_SESSION['middleware_test_message'] =
            ($_SESSION['middleware_test_message'] ?? '') . $post;

        return $response;
    }
}

