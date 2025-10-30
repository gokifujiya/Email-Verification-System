<?php
namespace Helpers;

final class Signer
{
    /** Build a stable query string from an array (sorted keys, rawurlencode values) */
    public static function canonicalQuery(array $params): string
    {
        ksort($params);
        $pairs = [];
        foreach ($params as $k => $v) {
            $pairs[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$v);
        }
        return implode('&', $pairs);
    }

    /** HMAC-SHA256 signature (hex) */
    public static function sign(array $params, string $secret): string
    {
        $base = self::canonicalQuery($params);
        return hash_hmac('sha256', $base, $secret);
    }

    /** timing-safe compare */
    public static function equals(string $a, string $b): bool
    {
        return hash_equals($a, $b);
    }

    /** sha256 of normalized email */
    public static function userHash(string $email): string
    {
        $norm = strtolower(trim($email));
        return hash('sha256', $norm);
    }
}
