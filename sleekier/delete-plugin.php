<?php
/**
 * Delete inactive plugins on the Plugins page of YOURLS.
 */

// No direct call
if ( !defined( 'YOURLS_ABSPATH' ) ) die();

/** Only for someone who had to log in: the admin of a public YOURLS is open to everyone. */
function sleekier_can_delete_plugins(): bool {
    // Plugins with user roles send people away from this page with a redirect, but the page itself may keep running
    return sleekier_is_themed() && yourls_is_private() && defined( 'YOURLS_USER' ) && http_response_code() < 300;
}

// The last moment before the page starts, after YOURLS and other plugins checked who this is
yourls_add_action( 'pre_html_head', 'sleekier_handle_delete_plugin' );
function sleekier_handle_delete_plugin( $args ) {
    if ( $args[0] !== 'plugins' || !sleekier_can_delete_plugins() ) return;

    if ( isset( $_GET['sk-deleted'] ) ) {
        yourls_add_notice( yourls_esc_html( sleekier__( 'The plugin is deleted.' ) ) );
    }
    if ( $_SERVER['REQUEST_METHOD'] !== 'POST' || !isset( $_POST['sk-delete'] ) ) return;

    yourls_verify_nonce( 'sleekier_delete_plugin', $_POST['nonce'] ?? '' );
    $error = sleekier_delete_plugin( $_POST['sk-delete'] );
    if ( $error === '' ) {
        yourls_redirect( yourls_admin_url( 'plugins.php?sk-deleted=1' ), 303 );
        exit;
    }
    yourls_add_notice( yourls_esc_html( $error ) );
}

/**
 * Delete the folder of an inactive plugin.
 *
 * @param mixed $name Name of the folder, straight from the form
 * @return string     What went wrong, or ''
 */
function sleekier_delete_plugin( $name ): string {
    // Only names that YOURLS found itself, so never a path to somewhere else
    if ( !is_string( $name ) || !isset( yourls_get_plugins()[ "$name/plugin.php" ] ) ) {
        return sleekier__( 'This plugin does not exist.' );
    }
    if ( yourls_is_active_plugin( "$name/plugin.php" ) ) {
        return sleekier__( 'Deactivate the plugin before you delete it.' );
    }

    $folder = YOURLS_PLUGINDIR . "/$name";
    $failed = sleekier__( 'Could not delete %s. Its files belong to another user on the server, or it is a link. Delete the folder yourself, for example with FTP.', "user/plugins/$name" );
    if ( is_link( $folder ) ) return $failed;

    // Children before their folder. Links to other folders are not followed.
    $files = iterator_to_array( new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator( $folder, FilesystemIterator::SKIP_DOTS ),
        RecursiveIteratorIterator::CHILD_FIRST,
        RecursiveIteratorIterator::CATCH_GET_CHILD
    ) );
    $files[] = new SplFileInfo( $folder );

    // Look first, so a plugin is not left behind in pieces
    $folders = array_filter( $files, fn( $file ) => $file->isDir() && !$file->isLink() );
    foreach ( [ new SplFileInfo( dirname( $folder ) ), ...array_values( $folders ) ] as $parent ) {
        if ( !$parent->isWritable() ) return $failed;
    }
    foreach ( $files as $path => $file ) {
        if ( !( isset( $folders[ $path ] ) ? @rmdir( $file->getPathname() ) : @unlink( $file->getPathname() ) ) ) return $failed;
    }
    return '';
}

// admin.js adds the buttons that open this, and fills in the plugin
yourls_add_action( 'html_footer', 'sleekier_delete_dialog' );
function sleekier_delete_dialog( $args ) {
    if ( $args[0] !== 'plugins' || !sleekier_can_delete_plugins() ) return;

    $e = 'yourls_esc_html';
    ?>
<dialog id="sk-delete" aria-labelledby="sk-delete-title"><form method="post" action="<?= yourls_esc_attr( yourls_admin_url( 'plugins.php' ) ) ?>">
    <?php yourls_nonce_field( 'sleekier_delete_plugin' ) ?>
    <input type="hidden" name="sk-delete">
    <h2 id="sk-delete-title"><?= $e( sleekier__( 'Delete this plugin?' ) ) ?></h2>
    <p><strong></strong><br><code></code></p>
    <p><?= $e( sleekier__( 'This deletes the folder with everything in it. You cannot undo it. What the plugin saved in the database stays.' ) ) ?></p>
    <div><button class="sk-danger"><?= $e( sleekier__( 'Delete' ) ) ?></button> <button formmethod="dialog" autofocus><?= $e( sleekier__( 'Cancel' ) ) ?></button></div>
</form></dialog>
<?php
}
