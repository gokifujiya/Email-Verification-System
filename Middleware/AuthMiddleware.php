<?php
namespace Middleware;

use Response\HTTPRenderer;
use Response\Render\RedirectRenderer;
use Helpers\Authenticate;

class AuthMiddleware implements Middleware
{
    public function handle(callable $next): HTTPRenderer
    {
        // Require a logged-in user; otherwise redirect to /login
        if (!Authenticate::isLoggedIn()) {
            // optional: flash message here if you want
            return new RedirectRenderer('login');
        }
        return $next();
    }
}
