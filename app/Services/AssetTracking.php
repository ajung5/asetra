<?php

namespace App\Services;

/** A printed QR must never depend on the current request host or APP_URL. */
final class AssetTracking
{
    public static function baseUrl(): ?string
    {
        $value = config('asetra.tracking_url');
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        $value = trim($value);
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $parts = parse_url($value);
        if ($parts === false || ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || isset($parts['query']) || isset($parts['fragment'])
            || !in_array($parts['path'] ?? '', ['', '/'], true)) {
            return null;
        }
        $host = strtolower($parts['host'] ?? '');
        if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || filter_var($host, FILTER_VALIDATE_IP) !== false
            || !preg_match('/\.[a-z]{2,63}$/D', $host)
            || preg_match('/(?:^|\.)(?:localhost|local|lan|internal|home|test|invalid|example)$/D', $host)) {
            return null;
        }
        // DNS, TLS and reachability are deployment responsibilities, not verified by syntax checks.
        return 'https://'.$host;
    }

    public static function url(string $uuid): string
    {
        $base = self::baseUrl();
        if ($base === null) {
            throw new \LogicException('ASETRA_TRACKING_URL belum valid.');
        }
        return $base.'/track/'.rawurlencode($uuid);
    }
}
