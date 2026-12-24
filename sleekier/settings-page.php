<?php
/**
 * Sleekier settings page in the YOURLS admin.
 */

// No direct call
if ( !defined( 'YOURLS_ABSPATH' ) ) die();

// Runs before any output, so a saved form can redirect and the page shows the new theme right away
yourls_add_action( 'load-sleekier_settings', 'sleekier_handle_settings_form' );
function sleekier_handle_settings_form() {
    if ( $_SERVER['REQUEST_METHOD'] !== 'POST' ) return;

    // PHP throws away the whole form, nonce included, when it is larger than post_max_size
    if ( !$_POST && (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 ) {
        sleekier_form_errors( [ sleekier__( 'The images are too large for this server together. Nothing was saved.' ) ] );
        return;
    }

    yourls_verify_nonce( 'sleekier_settings' );
    $theme  = sleekier_options()['admin_theme'];
    $errors = sleekier_save( $_POST, $_FILES );
    // Or the choice made in the menu hides what was just saved
    if ( sleekier_options()['admin_theme'] !== $theme ) {
        yourls_setcookie( 'sleekier_theme', '', 1, '/', '', yourls_is_ssl(), false );
        unset( $_COOKIE['sleekier_theme'] );
    }
    if ( !$errors ) {
        yourls_redirect( yourls_admin_url( 'plugins.php?page=sleekier_settings&saved=1' ), 303 );
        exit;
    }
    sleekier_form_errors( $errors );
}

/** Remember the errors of this request, or get them. */
function sleekier_form_errors( ?array $set = null ): array {
    static $errors = [];
    return $errors = $set ?? $errors;
}

function sleekier_settings_page() {
    $options = sleekier_options();

    echo '<main role="main" class="sk-settings"><h2>Sleekier</h2>';
    if ( $errors = sleekier_form_errors() ) {
        echo '<div class="sk-message sk-error" role="alert"><p>' . yourls_esc_html( sleekier__( 'Not everything could be saved:' ) ) . '</p><ul>';
        foreach ( $errors as $error ) {
            echo '<li>' . yourls_esc_html( $error ) . '</li>';
        }
        echo '</ul></div>';
    } elseif ( isset( $_GET['saved'] ) ) {
        echo '<p class="sk-message" role="status">' . yourls_esc_html( sleekier__( 'Settings saved.' ) ) . '</p>';
    }

    echo '<form method="post" action="' . yourls_esc_attr( yourls_admin_url( 'plugins.php?page=sleekier_settings' ) ) . '" enctype="multipart/form-data">';
    yourls_nonce_field( 'sleekier_settings' );
    echo '<datalist id="sk-fonts">';
    foreach ( preg_split( '/,\s+/', SLEEKIER_FONTS ) as $font ) {
        echo '<option value="' . $font . '">';
    }
    echo '</datalist>';
    foreach ( sleekier_fields() as $section => $fields ) {
        echo '<fieldset><legend>' . yourls_esc_html( sleekier__( $section ) ) . '</legend>';
        if ( $section === 'Homepage' && ( $notice = sleekier_home_notice() ) !== '' ) {
            echo '<p class="sk-message">' . $notice . '</p>';
        }
        if ( $section === 'Spam protection' && sleekier_login_captcha_on( $options ) && !sleekier_captcha_proven( $options ) ) {
            echo '<p class="sk-message" data-field="captcha_proof">' . yourls_esc_html( sleekier__( 'The captcha on the login page does not count yet. Log out and log in once with it. That way wrong keys cannot lock you out.' ) ) . '</p>';
        }
        foreach ( $fields as $key => $field ) {
            sleekier_print_field( $key, $field, $options[ $key ] );
        }
        echo '</fieldset>';
    }
    echo '<p><input type="submit" class="button primary" value="' . yourls_esc_attr( sleekier__( 'Save settings' ) ) . '"></p></form></main>';
}

/** HTML that tells why the homepage settings have no effect on this site, or ''. */
function sleekier_home_notice(): string {
    // https://github.com/toineenzo/YOURLS-Link-Front-Page answers before our index.php gets its turn
    if ( function_exists( 'lfp_get_global' ) && !empty( lfp_get_global()['enabled'] ) ) {
        return sleekier__(
            'Your homepage now comes from the plugin Link Front Page, so these settings have no effect. To use them, turn off <strong>Link Front Page is on</strong> in <a href="%s">its settings</a>.',
            yourls_esc_attr( yourls_admin_url( 'plugins.php?page=lfp' ) )
        );
    }
    if ( !str_contains( (string) @file_get_contents( YOURLS_ABSPATH . '/index.php' ), 'sleekier_home' ) ) {
        return sleekier__(
            'Your homepage is not the one of Sleekier, so these settings have no effect. To use them, copy <a href="%s">index.php</a> of Sleekier to <code>%s</code>.',
            'https://github.com/toineenzo/Sleekier/blob/main/index.php',
            yourls_esc_html( YOURLS_ABSPATH )
        );
    }
    return '';
}

function sleekier_print_field( string $key, array $field, string $value ) {
    $help  = isset( $field['help'] ) ? '<small id="' . $key . '-help">' . yourls_esc_html( $field['help'] ) . '</small>' : '';
    $attr  = 'id="' . $key . '" name="' . $key . '"' . ( $help ? ' aria-describedby="' . $key . '-help"' : '' );
    $label = '<label for="' . $key . '">' . yourls_esc_html( $field['label'] ) . '</label>';
    $safe  = yourls_esc_attr( $value );

    echo '<div class="sk-field sk-' . $field['type'] . '" data-field="' . $key . '">';
    switch ( $field['type'] ) {
        case 'bool':
            echo "<input type=\"checkbox\" value=\"1\" $attr" . ( $value ? ' checked' : '' ) . "> $label";
            break;
        case 'choice':
            echo "$label <select $attr>";
            foreach ( $field['choices'] as $choice => $text ) {
                echo '<option value="' . $choice . '"' . ( $choice === $value ? ' selected' : '' ) . '>' . yourls_esc_html( $text ) . '</option>';
            }
            echo '</select>';
            break;
        case 'colour':
            echo "$label <input type=\"color\" value=\"$safe\" $attr>";
            break;
        case 'font':
            echo "$label <input type=\"text\" class=\"text\" size=\"50\" list=\"sk-fonts\" placeholder=\"" . yourls_esc_attr( sleekier__( '%s (default)', $field['placeholder'] ) ) . "\" data-default=\"{$field['placeholder']}\" value=\"$safe\" $attr>";
            break;
        case 'html':
        case 'links':
            echo "$label <textarea class=\"text\" rows=\"4\" cols=\"60\" $attr>" . yourls_esc_textarea( $value ) . '</textarea>';
            break;
        case 'image':
            echo "$label <input type=\"text\" class=\"text\" size=\"50\" placeholder=\"" . yourls_esc_attr( sleekier__( 'https://… (empty for the default)' ) ) . "\" value=\"$safe\" $attr>";
            echo ' <input type="file" name="' . $key . '_file" accept="image/png,image/jpeg,image/gif,image/webp,.ico" aria-label="' . yourls_esc_attr( sleekier__( 'Upload: %s', $field['label'] ) ) . '">';
            break;
        case 'secret':
            echo "$label <input type=\"password\" class=\"text\" size=\"50\" autocomplete=\"off\" placeholder=\"" . ( $value !== '' ? yourls_esc_attr( sleekier__( 'Saved. Leave empty to keep it.' ) ) : '' ) . "\" $attr>";
            break;
        default:
            echo "$label <input type=\"text\" class=\"text\" size=\"50\" placeholder=\"" . yourls_esc_attr( $field['placeholder'] ?? '' ) . "\" value=\"$safe\" $attr>";
    }
    echo " $help</div>\n";
}
