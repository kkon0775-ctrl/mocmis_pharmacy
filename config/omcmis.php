<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Offline Compromised-Password Check (OPS-001)
    |--------------------------------------------------------------------------
    |
    | When false (default), Password::defaults() enforces full complexity rules
    | locally without calling external HaveIBeenPwned APIs so offline Hospital
    | LAN deployments never hang or fail password changes without Internet.
    | Set OMCMIS_PASSWORD_COMPROMISED_CHECK=true only on Internet-connected
    | hosts where outbound HTTPS to api.pwnedpasswords.com is desired.
    |
    */
    'password_compromised_check' => filter_var(
        env('OMCMIS_PASSWORD_COMPROMISED_CHECK', false),
        FILTER_VALIDATE_BOOLEAN
    ),

    /*
    |--------------------------------------------------------------------------
    | Explicit HTTPS Scheme Enforcement (LAN-001)
    |--------------------------------------------------------------------------
    |
    | When false (default), OMCMIS preserves HTTP URL and local Vite asset
    | generation for HTTP-only internal Hospital LAN IP/hostname deployments.
    | Set OMCMIS_FORCE_HTTPS=true only when an internal TLS certificate or
    | TLS-terminating reverse proxy is configured (localhost remains exempt).
    |
    */
    'force_https' => filter_var(
        env('OMCMIS_FORCE_HTTPS', false),
        FILTER_VALIDATE_BOOLEAN
    ),

];
