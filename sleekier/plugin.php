<?php
/*
Plugin Name: Sleekier
Plugin URI: https://github.com/toineenzo/Sleekier
Description: A modern homepage and admin theme for YOURLS, with settings for logo, colours, homepage and spam protection. Successor of Sleeky by Flynn Tesoriero.
Version: 3.1.0
Author: Toine Rademacher (toineenzo)
Author URI: https://toine.click
*/

// No direct call
if ( !defined( 'YOURLS_ABSPATH' ) ) die();

const SLEEKIER_VERSION = '3.1.0';

require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/settings-page.php';
require_once __DIR__ . '/home.php';
require_once __DIR__ . '/captcha.php';
require_once __DIR__ . '/delete-plugin.php';

/*
 * Output only ever happens inside the hooks of a YOURLS HTML page. Printing anything while the plugin
 * loads, or checking the login there, breaks redirects, the API and plugins that serve images or files.
 */

yourls_add_action( 'plugins_loaded', 'sleekier_register_page' );
function sleekier_register_page() {
    yourls_register_plugin_page( 'sleekier_settings', 'Sleekier', 'sleekier_settings_page' );
}

function sleekier_is_themed(): bool {
    return sleekier_options()['admin_theme'] !== 'off';
}

/** Colour scheme of the admin: what this browser picked in the menu, or else the setting. */
function sleekier_theme(): string {
    $picked = $_COOKIE['sleekier_theme'] ?? '';
    return in_array( $picked, [ 'light', 'dark', 'auto' ], true ) ? $picked : sleekier_options()['admin_theme'];
}

/** URL of a file in assets/, with a cache buster. */
function sleekier_asset( string $file ): string {
    return yourls_plugin_url( __DIR__ ) . "/assets/$file?v=" . filemtime( __DIR__ . "/assets/$file" );
}

yourls_add_action( 'html_head_meta', 'sleekier_viewport' );
function sleekier_viewport() {
    if ( sleekier_is_themed() ) {
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n";
    }
}

yourls_add_action( 'html_head', 'sleekier_admin_head' );
function sleekier_admin_head() {
    if ( !sleekier_is_themed() ) return;

    $options = sleekier_options();
    $scheme  = sleekier_theme() === 'auto' ? 'light dark' : sleekier_theme();
    echo sleekier_font_tags( $options['admin_font'] );
    printf(
        '<link rel="stylesheet" href="%s"><style>:root{color-scheme:%s;--accent:%s;--on-accent:%s%s}</style><script src="%s" defer></script>' . "\n",
        yourls_esc_attr( sleekier_asset( 'admin.css' ) ),
        $scheme,
        $options['accent'],
        sleekier_ink( $options['accent'] ),
        $options['admin_font'] !== '' ? ";--font:'{$options['admin_font']}'" : '',
        yourls_esc_attr( sleekier_asset( 'admin.js' ) )
    );

    $texts = [
        'filters'  => sleekier__( 'Filters' ),
        'filtered' => sleekier__( 'Filters (%s active)' ),
        'share'    => sleekier__( 'Share on X' ),
        'search'   => sleekier__( 'Search plugins' ),
        'all'      => sleekier__( 'All' ),
        'active'   => sleekier__( 'Active' ),
        'inactive' => sleekier__( 'Inactive' ),
        'nothing'  => sleekier__( 'No plugins found.' ),
        'copy'     => sleekier__( 'Copy' ),
        'copied'   => sleekier__( 'Copied' ),
    ];
    echo '<script>const sleekierTexts = ' . json_encode( $texts, JSON_HEX_TAG ) . "</script>\n";

    // YOURLS wipes the icons of disabled buttons, which are the ones of a link that is being edited
    echo '<style>';
    foreach ( [ 'stats' => 'chart_bar', 'share' => 'share', 'edit' => 'pencil', 'delete' => 'delete' ] as $button => $icon ) {
        echo "td.actions .button_$button.disabled:not(.loading){background-image:url(" . yourls_esc_url( yourls_site_url( false ) . "/images/$icon.svg" ) . ')}';
    }
    echo "</style>\n";
}

// YOURLS starts the menu with "Hello name (Logout)". Keep it, sleekier_menu_end() prints it at the bottom.
yourls_add_filter( 'logout_link', 'sleekier_logout_link', 99 );
function sleekier_logout_link( $new = null ) {
    static $link = '';
    if ( $new === null || !sleekier_is_themed() ) return $new ?? $link;

    // Take the link out of the text. Plugins may put more around it, AuthMgrPlus does.
    $logout = preg_match( '~\s*\((<a\s.*?</a>)\)~s', $new, $match ) ? $match[1] : '';
    $link   = '<span>' . ( $logout !== '' ? str_replace( $match[0], '', $new ) : $new ) . "</span>$logout";
    return '';
}

// The switch for light, dark or follow the device, and the user. admin.js stores that choice in a cookie.
yourls_add_action( 'admin_menu', 'sleekier_menu_end', 99 );
function sleekier_menu_end() {
    if ( !sleekier_is_themed() ) return;

    echo '<li class="sk-theme"><fieldset><legend>' . yourls_esc_html( sleekier__( 'Theme' ) ) . '</legend>';
    foreach ( [ 'auto' => sleekier__( 'Auto' ), 'light' => sleekier__( 'Light' ), 'dark' => sleekier__( 'Dark' ) ] as $theme => $label ) {
        printf(
            '<label title="%s"><input type="radio" name="sk-theme" value="%s"%s><span>%s</span></label>',
            yourls_esc_attr( $theme === 'auto' ? sleekier__( 'Follow the device' ) : $label ),
            $theme,
            $theme === sleekier_theme() ? ' checked' : '',
            yourls_esc_html( $label )
        );
    }
    echo '</fieldset></li>';
    if ( yourls_is_private() && sleekier_logout_link() ) {
        echo '<li id="admin_menu_logout_link">' . sleekier_logout_link() . '</li>';
    }
}

// Our logo and the mobile menu button. The original header stays in the page, admin.css hides it.
yourls_add_action( 'pre_html_logo', 'sleekier_brand' );
function sleekier_brand() {
    if ( !sleekier_is_themed() ) return;

    $options = sleekier_options();
    $logo    = $options['admin_logo'] !== ''
        ? sleekier_url( $options['admin_logo'] )
        : sleekier_asset( sleekier_ink( $options['accent'] ) === '#ffffff' ? 'img/logo-white.svg' : 'img/logo-black.svg' );
    printf(
        '<div class="sk-brand"><a href="%s"><img src="%s" alt="%s"></a><button type="button" class="sk-menu" aria-expanded="false" aria-controls="admin_menu">%s</button></div>',
        yourls_esc_attr( yourls_admin_url( 'index.php' ) ),
        yourls_esc_attr( $logo ),
        yourls_esc_attr( $options['site_name'] ),
        yourls_esc_html( sleekier__( 'Menu' ) )
    );
}

yourls_add_filter( 'shunt_html_favicon', 'sleekier_favicon' );
function sleekier_favicon( $shunt ) {
    $favicon = sleekier_options()['favicon'];
    if ( $favicon === '' && !sleekier_is_themed() ) return $shunt;

    printf( '<link rel="icon" href="%s">' . "\n", yourls_esc_attr( $favicon !== '' ? sleekier_url( $favicon ) : sleekier_asset( 'img/mark.svg' ) ) );
    return true;
}

// Title first when editing a link, just like in the list. An unknown row stays as it is.
yourls_add_filter( 'table_edit_row', 'sleekier_edit_row' );
function sleekier_edit_row( $row ) {
    if ( !sleekier_is_themed() ) return $row;

    return preg_replace( '~^(<tr[^>]*><td[^>]*>)(.*)<br/>(<strong>[^<]*</strong>: <input type="text" id="edit-title-[^>]*>)~s', '$1$3<br/>$2', $row ) ?? $row;
}

yourls_add_filter( 'html_footer_text', 'sleekier_footer_text' );
function sleekier_footer_text( $text ) {
    // "v1.10.6" instead of "v 1.10.6"
    return str_replace( '</a> v ', '</a> v', $text ) . ' &amp; <a href="https://github.com/toineenzo/Sleekier">Sleekier</a> v' . SLEEKIER_VERSION;
}

/** Is this visitor logged in? Unlike yourls_is_valid_user() this has no side effects such as redirects. */
function sleekier_is_logged_in(): bool {
    return defined( 'YOURLS_USER' ) || ( isset( $_COOKIE[ yourls_cookie_name() ] ) && yourls_check_auth_cookie() );
}

yourls_add_filter( 'admin_links', 'sleekier_admin_links' );
function sleekier_admin_links( $links ) {
    // Public statistics page of a private site: admin links are of no use to visitors
    if ( defined( 'YOURLS_PRIVATE' ) && YOURLS_PRIVATE && !sleekier_is_logged_in() ) {
        $links = [];
    }
    $links['homepage'] = [
        'url'    => yourls_site_url( false ) . '/',
        'anchor' => yourls_esc_html( sleekier__( 'View homepage' ) ),
    ];
    return $links;
}
