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
        sleekier_form_errors( [ 'The images are too large for this server together. Nothing was saved.' ] );
        return;
    }

    yourls_verify_nonce( 'sleekier_settings' );
    $errors = sleekier_save( $_POST, $_FILES );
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
        echo '<div class="sk-message sk-error" role="alert"><p>Not everything could be saved:</p><ul>';
        foreach ( $errors as $error ) {
            echo '<li>' . yourls_esc_html( $error ) . '</li>';
        }
        echo '</ul></div>';
    } elseif ( isset( $_GET['saved'] ) ) {
        echo '<p class="sk-message" role="status">Settings saved.</p>';
    }

    echo '<form method="post" action="' . yourls_esc_attr( yourls_admin_url( 'plugins.php?page=sleekier_settings' ) ) . '" enctype="multipart/form-data">';
    yourls_nonce_field( 'sleekier_settings' );
    foreach ( sleekier_fields() as $section => $fields ) {
        echo '<fieldset><legend>' . yourls_esc_html( $section ) . '</legend>';
        foreach ( $fields as $key => $field ) {
            sleekier_print_field( $key, $field, $options[ $key ] );
        }
        echo '</fieldset>';
    }
    echo '<p><input type="submit" class="button primary" value="Save settings"></p></form></main>';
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
        case 'html':
        case 'links':
            echo "$label <textarea class=\"text\" rows=\"4\" cols=\"60\" $attr>" . yourls_esc_textarea( $value ) . '</textarea>';
            break;
        case 'image':
            echo "$label <input type=\"text\" class=\"text\" size=\"50\" placeholder=\"https://… (empty for the default)\" value=\"$safe\" $attr>";
            echo ' <input type="file" name="' . $key . '_file" accept="image/png,image/jpeg,image/gif,image/webp,.ico" aria-label="Upload: ' . yourls_esc_attr( $field['label'] ) . '">';
            break;
        case 'secret':
            echo "$label <input type=\"password\" class=\"text\" size=\"50\" autocomplete=\"off\" placeholder=\"" . ( $value !== '' ? 'Saved. Leave empty to keep it.' : '' ) . "\" $attr>";
            break;
        default:
            echo "$label <input type=\"text\" class=\"text\" size=\"50\" value=\"$safe\" $attr>";
    }
    echo " $help</div>\n";
}
