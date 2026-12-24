<?php
/**
 * Sleekier homepage for YOURLS. Goes in the root of your YOURLS installation.
 *
 * Nothing to edit here: everything is set in the YOURLS admin, under Manage Plugins > Sleekier.
 */

require_once __DIR__ . '/includes/load-yourls.php';

if ( function_exists( 'sleekier_home' ) ) {
    sleekier_home();
} else {
    yourls_die( 'Activate the Sleekier plugin in the YOURLS admin to use this homepage.', 'Almost there', 503 );
}
