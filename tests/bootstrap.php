<?php

use Symfony\Bridge\PhpUnit\DeprecationErrorHandler;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

if (file_exists(dirname(__DIR__) . '/config/bootstrap.php')) {
    require dirname(__DIR__) . '/config/bootstrap.php';
} elseif (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');
}

// The OAuth2 server signs its tokens with a key pair: one is made for the tests
// (never versioned, var/ is ignored) rather than keeping a private key in the repository.
$oauthKeys = dirname(__DIR__) . '/var/oauth-test';
if (!is_file($oauthKeys . '/private.pem') || !is_file($oauthKeys . '/public.pem')) {
    is_dir($oauthKeys) || mkdir($oauthKeys, 0o777, true);
    $pair = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($pair, $private);
    // written aside then renamed: two test processes may start at once
    foreach (['private.pem' => $private, 'public.pem' => openssl_pkey_get_details($pair)['key']] as $name => $pem) {
        $temporary = $oauthKeys . '/' . $name . '.' . getmypid();
        file_put_contents($temporary, $pem);
        chmod($temporary, 0o600);
        rename($temporary, $oauthKeys . '/' . $name);
    }
}

// Report the deprecations triggered while the suites run (summary printed at
// the end of the PHPUnit output). The mode comes from
// SYMFONY_DEPRECATIONS_HELPER (phpunit.xml.dist): "weak" reports without
// ever failing a test. symfony/phpunit-bridge's own bootstrap is not used as
// it also forces the locale.
if ('disabled' !== getenv('SYMFONY_DEPRECATIONS_HELPER') && class_exists(DeprecationErrorHandler::class)) {
    DeprecationErrorHandler::register(getenv('SYMFONY_DEPRECATIONS_HELPER'));
}
