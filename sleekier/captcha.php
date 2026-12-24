<?php
/**
 * Captcha on the homepage and the login page.
 */

// No direct call
if ( !defined( 'YOURLS_ABSPATH' ) ) die();

/** Per captcha: script, form field that holds the token, widget class, and the address that checks the token. */
const SLEEKIER_CAPTCHAS = [
    // The address of Cap is a setting, because everyone runs their own server. For a new version, also change the integrity below.
    'cap'       => [ 'https://cdn.jsdelivr.net/npm/cap-widget@0.1.69/cap.min.js', 'cap-token', '', '' ],
    'turnstile' => [ 'https://challenges.cloudflare.com/turnstile/v0/api.js', 'cf-turnstile-response', 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/siteverify' ],
    'hcaptcha'  => [ 'https://js.hcaptcha.com/1/api.js', 'h-captcha-response', 'h-captcha', 'https://api.hcaptcha.com/siteverify' ],
    // recaptcha.net is Google's own alternative for google.com, which is blocked in some countries
    'recaptcha' => [ 'https://www.recaptcha.net/recaptcha/api.js', 'g-recaptcha-response', '', 'https://www.recaptcha.net/recaptcha/api/siteverify' ],
];

const SLEEKIER_CAP_INTEGRITY = 'sha384-rUhgADsCWGL/OZbESx5emY1HFSQQ0XjeitUhXJi7xgRGT5u0tKKQ3jaxc3Lnfwq8';

/** Is a key, or the server of Cap, still missing? */
function sleekier_captcha_incomplete( array $options ): bool {
    return $options['captcha_site_key'] === '' || $options['captcha_secret'] === ''
        || ( $options['captcha'] === 'cap' && $options['captcha_server'] === '' );
}

/** Address of the Cap server for our site key, ends with a slash. */
function sleekier_cap_url( array $options ): string {
    return rtrim( sleekier_url( $options['captcha_server'] ), '/' ) . '/' . rawurlencode( $options['captcha_site_key'] ) . '/';
}

/** Print the captcha inside a form. The action is what the form does: shorten or login. */
function sleekier_print_captcha( array $options, string $action, bool $required = true ) {
    $e = 'yourls_esc_attr';
    [ $script, $field, $class ] = SLEEKIER_CAPTCHAS[ $options['captcha'] ];
    $key = $e( $options['captcha_site_key'] );

    if ( $options['captcha'] === 'recaptcha' ) {
        // v3 has no widget, captcha.js asks for a token when the form is sent
        echo "<input type=\"hidden\" name=\"$field\" data-sitekey=\"$key\" data-action=\"$action\">";
        echo '<script src="' . $e( sleekier_asset( 'captcha.js' ) ) . '" defer></script>';
        $script .= '?render=' . rawurlencode( $options['captcha_site_key'] );
    } elseif ( $options['captcha'] === 'cap' ) {
        // Cap has no Dutch. The labels for screen readers are the same texts.
        $texts = '';
        foreach ( [
            'initial-state verify-aria-label'       => sleekier__( 'I am human' ),
            'verifying-label verifying-aria-label'  => sleekier__( 'Checking…' ),
            'solved-label verified-aria-label'      => sleekier__( 'You are human' ),
            'error-label error-aria-label'          => sleekier__( 'That did not work. Try again.' ),
            'required-label'                        => sleekier__( 'Tick this box first.' ),
        ] as $names => $text ) {
            foreach ( explode( ' ', $names ) as $name ) $texts .= " data-cap-i18n-$name=\"" . $e( $text ) . '"';
        }
        printf(
            '<div class="captcha"><cap-widget data-cap-api-endpoint="%s" data-cap-action="%s" data-cap-lang="%s"%s%s></cap-widget></div>',
            $e( sleekier_cap_url( $options ) ), $action, sleekier_language(), $texts, $required ? ' required' : ''
        );
    } else {
        echo "<div class=\"captcha $class\" data-sitekey=\"$key\"></div>";
    }
    echo "<script src=\"$script\" async defer" . ( $options['captcha'] === 'cap' ? ' integrity="' . SLEEKIER_CAP_INTEGRITY . '" crossorigin="anonymous"' : '' ) . "></script>\n";
}

/** Ask the captcha service whether the submitted token is good. A token works only once. */
function sleekier_captcha_passed( array $options, string $action ): bool {
    [ , $field, , $verify_url ] = SLEEKIER_CAPTCHAS[ $options['captcha'] ];
    $token = sleekier_post( $field );
    if ( $token === '' || sleekier_captcha_incomplete( $options ) ) return false;

    $data = [ 'secret' => $options['captcha_secret'], 'response' => $token ];
    if ( $options['captcha'] === 'cap' ) {
        $verify_url     = sleekier_cap_url( $options ) . 'siteverify';
        $data['action'] = $action;
    }
    $answer = json_decode( (string) yourls_http_post_body( $verify_url, [], $data ), true );
    if ( ( $answer['success'] ?? false ) !== true ) return false;

    // reCAPTCHA v3 always succeeds for a valid token, the score tells whether it was a human
    return $options['captcha'] !== 'recaptcha'
        || ( ( $answer['action'] ?? '' ) === $action && ( $answer['score'] ?? 0 ) >= 0.5 );
}

/*
 * The login page. Wrong keys, or a domain that is missing at the captcha service, would lock everyone out of the admin.
 * So the captcha only counts after someone passed it on the login page once, with exactly these settings.
 */

function sleekier_login_captcha_on( array $options ): bool {
    return $options['captcha'] !== 'none' && $options['captcha_login'];
}

/** Fingerprint of the captcha settings. */
function sleekier_captcha_id( array $options ): string {
    return hash( 'sha256', json_encode( [ $options['captcha'], $options['captcha_server'], $options['captcha_site_key'], $options['captcha_secret'] ] ) );
}

function sleekier_captcha_proven( array $options ): bool {
    return yourls_get_option( 'sleekier_captcha_proof' ) === sleekier_captcha_id( $options );
}

yourls_add_action( 'login_form_bottom', 'sleekier_login_form', 99 );
function sleekier_login_form() {
    $options = sleekier_options();
    if ( sleekier_login_captcha_on( $options ) && !sleekier_captcha_incomplete( $options ) ) {
        sleekier_print_captcha( $options, 'login', sleekier_captcha_proven( $options ) );
    }
}

// Before YOURLS looks at the password. The text we return ends up above the login form.
yourls_add_filter( 'shunt_is_valid_user', 'sleekier_check_login_captcha' );
function sleekier_check_login_captcha( $shunt ) {
    static $passed = null; // YOURLS may check the login more than once, but the token works only once
    $options = sleekier_options();

    // Another plugin already decided. The default is false before YOURLS 1.10.4.
    if ( !in_array( $shunt, [ false, '__yourls_shunt__' ], true ) ) return $shunt;
    // Same condition as in yourls_is_valid_user(): only someone who sends a name and password. The API has no login page.
    if ( !sleekier_login_captcha_on( $options ) || yourls_is_API() || empty( $_REQUEST['username'] ) || empty( $_REQUEST['password'] ) ) return $shunt;

    $passed ??= sleekier_captcha_passed( $options, 'login' );
    $proven   = sleekier_captcha_proven( $options );
    if ( $passed && !$proven ) yourls_update_option( 'sleekier_captcha_proof', sleekier_captcha_id( $options ) );
    return $passed || !$proven ? $shunt : sleekier__( 'The spam check did not succeed. Please try again.' );
}
