<?php
namespace Middleware;

use Response\HTTPRenderer;
use Response\Render\RedirectRenderer;
use Helpers\Authenticate;

class GuestMiddleware implements Middleware
{
    public function handle(callable $next): HTTPRenderer
    {
        // Guests only; if logged in, send to a safe page
        if (Authenticate::isLoggedIn()) {
            return new RedirectRenderer('random/part');
        }
        return $next();
    }
}

