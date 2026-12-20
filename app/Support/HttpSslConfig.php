<?php

namespace App\Support;

class HttpSslConfig
{
    /**
     * Guzzle/cURL "verify" option: true, false, or path to a CA bundle PEM file.
     */
    public static function verify(): bool|string
    {
        $envVerify = env('HTTP_VERIFY_SSL');
        if ($envVerify !== null && $envVerify !== '') {
            return filter_var($envVerify, FILTER_VALIDATE_BOOLEAN);
        }

        $bundle = env('HTTP_CA_BUNDLE');
        if (is_string($bundle) && $bundle !== '' && is_file($bundle)) {
            return $bundle;
        }

        $defaultBundle = storage_path('certs/cacert.pem');
        if (is_file($defaultBundle)) {
            return $defaultBundle;
        }

        return true;
    }
}
