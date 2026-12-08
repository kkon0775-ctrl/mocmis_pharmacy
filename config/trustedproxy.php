<?php

$rawProxies = env('TRUSTED_PROXIES', '');

$parsedProxies = is_string($rawProxies)
    ? array_values(array_filter(array_map('trim', explode(',', $rawProxies)), fn (string $ip) => $ip !== '' && $ip !== '*'))
    : [];

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxy IP Addresses (OMCMIS Security Hardening)
    |--------------------------------------------------------------------------
    |
    | Configure explicit reverse proxy / load balancer IP addresses or CIDR
    | blocks via the TRUSTED_PROXIES environment variable (comma-separated).
    |
    | Empty/null (default) trusts NO proxies, preventing spoofed X-Forwarded-*
    | headers. Never set wildcard "*" in untrusted network environments.
    |
    */

    'proxies' => !empty($parsedProxies) ? $parsedProxies : null,

];
