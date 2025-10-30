<?php
namespace Middleware;

use Helpers\Signer;
use Helpers\Settings;
use InvalidArgumentException;

final class SignedUrlMiddleware
{
    public function handle(callable $next)
    {
        // Expect query parameters directly from $_GET
        $q = $_GET ?? [];

        // Require these parameters
        foreach (['id', 'user', 'expiration', 'signature'] as $key) {
            if (!isset($q[$key]) || $q[$key] === '') {
                return $this->fail(400, "Missing query param: {$key}");
            }
        }

        // Expired?
        if (!ctype_digit((string)$q['expiration']) || (int)$q['expiration'] < time()) {
            return $this->fail(410, 'Link expired');
        }

        // Verify the signature
        $secret = (string)Settings::env('SIGNATURE_SECRET_KEY', '');
        if ($secret === '') {
            throw new InvalidArgumentException('SIGNATURE_SECRET_KEY missing');
        }

        // Recompute signature over all params except 'signature'
        $toVerify = $q;
        unset($toVerify['signature']);
        ksort($toVerify);

        $expected = Signer::sign($toVerify, $secret);
        if (!Signer::equals($expected, (string)$q['signature'])) {
            return $this->fail(403, 'Invalid signature');
        }

        // ✅ If valid, continue to next handler (e.g., controller)
        return $next();
    }

    private function fail(int $code, string $msg)
    {
        http_response_code($code);
        echo $msg;
        return null;
    }
}

