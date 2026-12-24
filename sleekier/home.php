<?php
/**
 * The public homepage. Called by index.php in the YOURLS root.
 */

// No direct call
if ( !defined( 'YOURLS_ABSPATH' ) ) die();

/** Per captcha: script, form field that holds the token, widget class, and the address that checks the token. */
const SLEEKIER_CAPTCHAS = [
    'turnstile' => [ 'https://challenges.cloudflare.com/turnstile/v0/api.js', 'cf-turnstile-response', 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/siteverify' ],
    'hcaptcha'  => [ 'https://js.hcaptcha.com/1/api.js', 'h-captcha-response', 'h-captcha', 'https://api.hcaptcha.com/siteverify' ],
    // recaptcha.net is Google's own alternative for google.com, which is blocked in some countries
    'recaptcha' => [ 'https://www.recaptcha.net/recaptcha/api.js', 'g-recaptcha-response', '', 'https://www.recaptcha.net/recaptcha/api/siteverify' ],
];

function sleekier_home() {
    $options = sleekier_options();
    $mode    = $options['home_mode'];
    yourls_no_cache_headers();
    yourls_no_frame_header();

    if ( $mode === 'redirect' ) {
        $target = sleekier_redirect_target( $options );
        if ( $target !== '' ) {
            yourls_redirect( $target, 302 );
            exit;
        }
        $mode = 'landing';
    }

    if ( $mode === 'shorten' && $options['require_login'] ) {
        $auth = yourls_is_valid_user();
        if ( is_int( $auth ) ) exit; // just logged in: YOURLS already sent a redirect back to this page
        if ( $auth !== true ) yourls_login_screen( (string) $auth ); // ends the request
    }

    $logged_in = sleekier_is_logged_in(); // also sets the user that nonces are tied to
    $action    = $mode === 'shorten' ? sleekier_nonce_action() : '';
    $result    = $mode === 'shorten' && $_SERVER['REQUEST_METHOD'] === 'POST' ? sleekier_shorten( $options, $action ) : [];

    sleekier_print_home( $options, $mode, $result, $logged_in, $action );
}

/**
 * Nonce action that is unique per browser. Without it all visitors who are not logged in share one nonce, so another
 * website could fetch it and send the form on their behalf.
 */
function sleekier_nonce_action(): string {
    $id = $_COOKIE['sleekier_form'] ?? '';
    if ( !is_string( $id ) || !preg_match( '/^[0-9a-f]{32}$/', $id ) ) {
        $id = bin2hex( random_bytes( 16 ) );
        yourls_setcookie( 'sleekier_form', $id, 0, '/', '', yourls_is_ssl(), true );
    }
    return "sleekier_shorten_$id";
}

/** A value from the submitted form, or '' if it is missing or not a string. */
function sleekier_post( string $key ): string {
    $value = $_POST[ $key ] ?? '';
    return is_string( $value ) ? trim( $value ) : '';
}

/**
 * Handle the submitted form.
 *
 * @return array [ 'error' => message ] or [ 'shorturl' => URL, 'existed' => bool ]
 */
function sleekier_shorten( array $options, string $action ): array {
    // Not yourls_verify_nonce(): that ends in an error page, and this also happens to a tab left open overnight
    if ( !hash_equals( yourls_create_nonce( $action ), sleekier_post( 'nonce' ) ) ) {
        return [ 'error' => sleekier__( 'This page was open for too long, or your browser blocks cookies. Please try again.' ) ];
    }
    if ( !sleekier_captcha_passed( $options ) ) {
        return [ 'error' => sleekier__( 'The spam check did not succeed. Please try again.' ) ];
    }

    $url = sleekier_post( 'url' );
    if ( $url === '' ) {
        return [ 'error' => sleekier__( 'Enter a link to shorten.' ) ];
    }
    // "example.com" and "example.com:8080" (which looks like a protocol) are meant as web addresses
    $protocol = yourls_get_protocol( $url );
    if ( $protocol === '' || str_contains( $protocol, '.' ) ) {
        $url = 'https://' . $url;
    }

    // YOURLS silently drops characters it doesn't allow, "My-Key" would become "yey"
    $keyword = $options['custom_keyword'] ? sleekier_post( 'keyword' ) : '';
    $allowed = yourls_sanitize_keyword( $keyword, true );
    if ( $keyword !== $allowed ) {
        return [ 'error' => sleekier__( 'Your own short link contains characters that are not possible here.' ) . ' '
            . ( $allowed === '' ? sleekier__( 'Try lowercase letters and numbers.' ) : sleekier__( 'This would work: %s', $allowed ) ) ];
    }

    // Without this, YOURLS ends in an error page when someone shortens links faster than YOURLS_FLOOD_DELAY_SECONDS
    yourls_add_action( 'ip_flood', function () {
        throw new OverflowException( sleekier__( 'That was fast! Wait %s seconds between two links and try again.', yourls_get_flood_delay() ) );
    } );

    // Two visitors at the same moment can get the same next keyword, YOURLS then gives up: take the one after it
    $tries = 0;
    do {
        try {
            $return = yourls_add_new_link( $url, $keyword );
        } catch ( OverflowException $e ) {
            return [ 'error' => $e->getMessage() ];
        }
        $clash = ( $return['code'] ?? '' ) === 'error:concurrency';
    } while ( $clash && ++$tries < 10 );

    // An already shortened link counts as an error in YOURLS, but it does come with its short link
    if ( !empty( $return['shorturl'] ) ) {
        return [ 'shorturl' => $return['shorturl'], 'existed' => ( $return['code'] ?? '' ) === 'error:url' ];
    }
    // The message of a clash is a raw database error
    return [ 'error' => $clash ? sleekier__( 'It is very busy right now. Please try again.' ) : ( $return['message'] ?? sleekier__( 'The link could not be shortened.' ) ) ];
}

function sleekier_captcha_passed( array $options ): bool {
    if ( $options['captcha'] === 'none' ) return true;

    [ , $field, , $verify_url ] = SLEEKIER_CAPTCHAS[ $options['captcha'] ];
    $token = sleekier_post( $field );
    if ( $token === '' || $options['captcha_secret'] === '' ) return false;

    $body   = yourls_http_post_body( $verify_url, [], [ 'secret' => $options['captcha_secret'], 'response' => $token ] );
    $answer = json_decode( (string) $body, true );
    if ( ( $answer['success'] ?? false ) !== true ) return false;

    // reCAPTCHA v3 always succeeds for a valid token, the score tells whether it was a human
    return $options['captcha'] !== 'recaptcha'
        || ( ( $answer['action'] ?? '' ) === 'shorten' && ( $answer['score'] ?? 0 ) >= 0.5 );
}

function sleekier_print_home( array $options, string $mode, array $result, bool $logged_in, string $action ) {
    $e        = 'yourls_esc_attr';
    $home     = yourls_site_url( false ) . '/';
    $shorturl = $result['shorturl'] ?? '';
    $error    = $result['error'] ?? '';
    $image    = sleekier_url( $options['home_image'] );
    $logo     = $options['home_logo'] !== '' ? sleekier_url( $options['home_logo'] ) : sleekier_asset( 'img/mark.svg' );
    $favicon  = $options['favicon'] !== '' ? sleekier_url( $options['favicon'] ) : sleekier_asset( 'img/mark.svg' );
    $about    = yourls_esc_html_with_whitelist( $options['description'], [ 'a' => [ 'href' => true, 'title' => true ], 'strong' => [], 'em' => [], 'br' => [] ] );
    $form     = $mode === 'shorten' && $shorturl === '';
    $captcha  = $form ? $options['captcha'] : 'none';
    $on_card  = sleekier_ink( $options['home_card'] );

    $show_stats = $options['show_stats'] && ( $logged_in || !sleekier_stats_are_private() );
    ?>
<!DOCTYPE html>
<html lang="<?= sleekier_language() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e( $options['page_title'] ) ?></title>
    <meta name="description" content="<?= $e( strip_tags( $options['description'] ) ) ?>">
    <?php if ( $options['noindex'] ): ?><meta name="robots" content="noindex"><?php endif ?>
    <link rel="icon" href="<?= $e( $favicon ) ?>">
    <?= sleekier_font_tags( $options['home_font'], $options['heading_font'] ) ?>
    <link rel="stylesheet" href="<?= $e( sleekier_asset( 'home.css' ) ) ?>">
    <style>:root{color-scheme:<?= $on_card === '#000000' ? 'light' : 'dark' ?>;--accent:<?= $options['accent'] ?>;--on-accent:<?= sleekier_ink( $options['accent'] ) ?>;--bg:<?= $options['home_bg'] ?>;--on-bg:<?= $image !== '' ? '#ffffff' : sleekier_ink( $options['home_bg'] ) ?>;--card:<?= $options['home_card'] ?>;--on-card:<?= $on_card ?>;--logo:<?= $options['logo_size'] ?>;--corners:<?= $options['corners'] ?>;--font:'<?= $options['home_font'] ?: 'Open Sans' ?>';--heading-font:'<?= $options['heading_font'] ?: 'Montserrat' ?>'}</style>
</head>
<body>
    <?php if ( $image !== '' ): ?><img class="background" src="<?= $e( $image ) ?>" alt=""><?php endif ?>

    <main>
        <div class="card">
            <a class="logo" href="<?= $e( $home ) ?>"><img src="<?= $e( $logo ) ?>" alt="<?= $e( $options['site_name'] ) ?>"></a>

            <?php if ( $shorturl !== '' ): ?>
            <h1><?= $e( sleekier__( 'Your short link' ) ) ?></h1>
            <?php if ( $result['existed'] ): ?><p><?= $e( sleekier__( 'This link was shortened before, so here is the short link it already has.' ) ) ?></p><?php endif ?>
            <div class="row">
                <input type="text" id="shorturl" value="<?= $e( $shorturl ) ?>" aria-label="<?= $e( sleekier__( 'Your short link' ) ) ?>" readonly>
                <button type="button" id="copy" aria-live="polite" data-copied="<?= $e( sleekier__( 'Copied' ) ) ?>" data-failed="<?= $e( sleekier__( 'Press Ctrl+C' ) ) ?>"><?= $e( sleekier__( 'Copy' ) ) ?></button>
            </div>
            <?php if ( $options['show_qr'] ): ?>
            <button type="button" id="qr" aria-label="<?= $e( sleekier__( 'Show the QR code full screen' ) ) ?>" hidden></button>
            <dialog id="qr-full" aria-label="<?= $e( sleekier__( 'QR code of your short link' ) ) ?>"><form method="dialog"><button aria-label="<?= $e( sleekier__( 'Close' ) ) ?>"></button></form></dialog>
            <?php endif ?>
            <p class="actions">
                <?php if ( $options['show_share'] ): ?><button type="button" id="share" class="link" hidden><?= $e( sleekier__( 'Share' ) ) ?></button><?php endif ?>
                <?php if ( $show_stats ): ?><a href="<?= $e( $shorturl ) ?>+" target="_blank"><?= $e( sleekier__( 'Statistics' ) ) ?></a><?php endif ?>
                <a href="<?= $e( $home ) ?>"><?= $e( sleekier__( 'Shorten another link' ) ) ?></a>
            </p>

            <?php else: ?>
            <h1 class="<?= $form ? 'visually-hidden' : '' ?>"><?= $e( $options['site_name'] ) ?></h1>
            <?php if ( $about !== '' ): ?><p class="about"><?= $about ?></p><?php endif ?>
            <?php endif ?>

            <?php if ( $form ): ?>
            <?php if ( $error !== '' ): ?><p class="error" role="alert"><?= $e( $error ) ?></p><?php endif ?>
            <form id="shorten" method="post" action="<?= $e( $home ) ?>"<?= $captcha === 'recaptcha' ? ' data-recaptcha="' . $e( $options['captcha_site_key'] ) . '"' : '' ?>>
                <?php yourls_nonce_field( $action ) ?>
                <div class="row">
                    <input type="text" inputmode="url" name="url" value="<?= $e( sleekier_post( 'url' ) ) ?>" placeholder="<?= $e( $options['placeholder'] ?: sleekier__( 'Paste a long link' ) ) ?>" aria-label="<?= $e( sleekier__( 'Long link' ) ) ?>" autocapitalize="none" autocomplete="off" spellcheck="false" required autofocus>
                    <button type="submit"><?= $e( $options['button_text'] ?: sleekier__( 'Shorten' ) ) ?></button>
                </div>
                <?php if ( $options['custom_keyword'] ): ?>
                <details<?= sleekier_post( 'keyword' ) !== '' ? ' open' : '' ?>>
                    <summary><?= $e( sleekier__( 'Choose your own short link' ) ) ?></summary>
                    <label class="keyword"><span><?= $e( preg_replace( '~^https?://~', '', $home ) ) ?></span>
                        <input type="text" name="keyword" value="<?= $e( sleekier_post( 'keyword' ) ) ?>" aria-label="<?= $e( sleekier__( 'Your own short link' ) ) ?>" autocapitalize="none" autocomplete="off" spellcheck="false"></label>
                </details>
                <?php endif ?>
                <?php if ( $captcha === 'recaptcha' ): ?>
                <input type="hidden" name="g-recaptcha-response">
                <?php elseif ( $captcha !== 'none' ): ?>
                <div class="captcha <?= SLEEKIER_CAPTCHAS[ $captcha ][2] ?>" data-sitekey="<?= $e( $options['captcha_site_key'] ) ?>"></div>
                <?php endif ?>
            </form>
            <?php endif ?>
        </div>

        <footer>
            <span>&copy; <?= date( 'Y' ) ?> <?= $e( $options['site_name'] ) ?></span>
            <?php foreach ( sleekier_footer_links( $options ) as [ $label, $url ] ): ?>
            <a href="<?= $e( $url ) ?>"><?= $e( $label ) ?></a>
            <?php endforeach ?>
        </footer>
    </main>

    <?php if ( $captcha !== 'none' ): ?>
    <script src="<?= SLEEKIER_CAPTCHAS[ $captcha ][0] . ( $captcha === 'recaptcha' ? '?render=' . rawurlencode( $options['captcha_site_key'] ) : '' ) ?>" async defer></script>
    <?php endif ?>
    <?php if ( $shorturl !== '' && $options['show_qr'] ): ?><script src="<?= $e( sleekier_asset( 'qrcode.js' ) ) ?>" defer></script><?php endif ?>

    <script src="<?= $e( sleekier_asset( 'home.js' ) ) ?>" defer></script>
</body>
</html>
<?php
}
