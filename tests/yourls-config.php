<?php
// Test-only configuration, see tests/Dockerfile.
define( 'YOURLS_DB_USER', 'root' );
define( 'YOURLS_DB_PASS', 'test' );
define( 'YOURLS_DB_NAME', 'yourls' );
define( 'YOURLS_DB_HOST', 'db' );
define( 'YOURLS_DB_PREFIX', 'yourls_' );
define( 'YOURLS_SITE', getenv( 'YOURLS_SITE' ) );
define( 'YOURLS_LANG', '' );
define( 'YOURLS_UNIQUE_URLS', true );
define( 'YOURLS_PRIVATE', true );
define( 'YOURLS_COOKIEKEY', 'test-only-cookie-key' );
define( 'YOURLS_URL_CONVERT', 36 );
define( 'YOURLS_FLOOD_DELAY_SECONDS', 0 );
define( 'YOURLS_NO_HASH_PASSWORD', true );
// When api.yourls.org is down, every admin page waits for it
define( 'YOURLS_NO_VERSION_CHECK', true );
$yourls_user_passwords = [ 'admin' => 'admin' ];
$yourls_reserved_URL   = [];
