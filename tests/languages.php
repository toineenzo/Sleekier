<?php
// Every text of Sleekier has to be in every language file, with the same number of %s. Run by smoke.sh.
define( 'YOURLS_ABSPATH', __DIR__ );
$plugin = $argv[1];

$texts = [];
foreach ( glob( "$plugin/*.php" ) as $file ) {
    $tokens = array_values( array_filter( token_get_all( file_get_contents( $file ) ), fn( $token ) => $token[0] !== T_WHITESPACE ) );
    foreach ( $tokens as $i => $token ) {
        if ( $token[0] === T_STRING && $token[1] === 'sleekier__' && ( $tokens[ $i + 2 ][0] ?? 0 ) === T_CONSTANT_ENCAPSED_STRING ) {
            $texts[] = stripslashes( substr( $tokens[ $i + 2 ][1], 1, -1 ) );
        }
    }
}
// The titles of the sections are keys in sleekier_fields()
preg_match_all( "/^ {8}'([^']+)' => \\[$/m", file_get_contents( "$plugin/settings.php" ), $sections );
$texts = array_unique( array_merge( $texts, $sections[1] ) );

foreach ( glob( "$plugin/languages/*.php" ) as $file ) {
    $language = require $file;
    foreach ( array_diff( $texts, array_keys( $language ) ) as $text ) echo basename( $file ), " misses: $text\n";
    foreach ( array_diff( array_keys( $language ), $texts ) as $text ) echo basename( $file ), " has a text that is not used: $text\n";
    foreach ( $language as $text => $translation ) {
        if ( substr_count( $text, '%s' ) !== substr_count( $translation, '%s' ) ) echo basename( $file ), " has another number of %s: $text\n";
    }
}
echo count( $texts ), " texts checked\n";
