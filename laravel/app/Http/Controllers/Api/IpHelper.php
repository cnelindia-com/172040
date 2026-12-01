<?php

if (!function_exists('getRealClientIp')) {
    function getRealClientIp()
    {
        $keys = [
            'HTTP_CF_CONNECTING_IP',           // Cloudflare (highest priority)
            'HTTP_X_REAL_IP',                  // Nginx / some proxies
            'HTTP_X_FORWARDED_FOR',            // Common proxy header
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'HTTP_CLIENT_IP',
            'REMOTE_ADDR'                      // last resort
        ];

        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $value = $_SERVER[$key];

                // Handle comma-separated lists → take first IP
                if (strpos($value, ',') !== false) {
                    $ips = explode(',', $value);
                    $ip  = trim($ips[0]);
                } else {
                    $ip = trim($value);
                }

                // Basic validation (exclude private/reserved ranges)
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return 'unknown';
    }
}