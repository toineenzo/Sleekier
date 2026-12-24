<?php
/**
 * Sleekier settings: what exists, how it is validated, where it is stored.
 *
 * Everything lives in one YOURLS option, `sleekier_settings`. To add a setting, add it to
 * sleekier_fields(): the settings page, validation and defaults all follow from that array.
 */

// No direct call
if ( !defined( 'YOURLS_ABSPATH' ) ) die();

/** Language for our own texts: the one of YOURLS (YOURLS_LANG) if we have it, or else English. */
function sleekier_language(): string {
    $language = strtolower( substr( (string) yourls_get_locale(), 0, 2 ) );
    return in_array( $language, [ 'nl', 'de', 'fr', 'es' ], true ) ? $language : 'en';
}

/**
 * Translate one of our own texts, with sprintf() for the arguments.
 *
 * Plain PHP arrays in languages/ and not a .mo file, so there is nothing to compile and the translation of YOURLS itself
 * stays out of it.
 */
function sleekier__( string $text, ...$args ): string {
    static $texts = [];
    $language = sleekier_language();
    $texts[ $language ] ??= $language === 'en' ? [] : require __DIR__ . "/languages/$language.php";
    $text = $texts[ $language ][ $text ] ?? $text;
    return $args ? sprintf( $text, ...$args ) : $text;
}

/** Suggestions for the font settings. Any other name on fonts.google.com works too. */
const SLEEKIER_FONTS = 'Abril Fatface, Alfa Slab One, Anton, Architects Daughter, Archivo, Barlow, Be Vietnam Pro, Bebas Neue, Bitter,
    Black Ops One, Bowlby One, Bungee, Cabin, Cardo, Cascadia Code, Caveat, Cormorant Garamond, Crimson Pro,
    Crimson Text, DM Mono, DM Sans, Dancing Script, EB Garamond, Figtree, Fira Code, Fira Sans, Frank Ruhl Libre,
    Fraunces, Geist, Geist Mono, Great Vibes, Heebo, Hind, IBM Plex Mono, IBM Plex Sans, IBM Plex Serif,
    Inconsolata, Indie Flower, Instrument Serif, Inter, JetBrains Mono, Kalam, Karla, Lato, Libre Baskerville,
    Lobster, Lora, Manrope, Merriweather, Montserrat, Mukta, Newsreader, Nunito, Nunito Sans, Onest, Open Sans,
    Oswald, Outfit, PT Sans, PT Serif, Pacifico, Permanent Marker, Playfair Display, Plus Jakarta Sans, Poppins,
    Public Sans, Quicksand, Raleway, Righteous, Roboto, Roboto Condensed, Roboto Mono, Roboto Slab, Rubik, Russo
    One, Sacramento, Satisfy, Shadows Into Light, Sora, Source Code Pro, Source Sans 3, Source Serif 4, Space
    Grotesk, Space Mono, Spectral, Ubuntu, Work Sans, Yeseva One';

/**
 * All settings, grouped per section of the settings page.
 *
 * Types: text, html, bool, choice, colour, font, url, image, links, secret.
 */
function sleekier_fields(): array {
    return [
        'Branding' => [
            'site_name'   => [ 'type' => 'text', 'label' => sleekier__( 'Site name' ), 'default' => 'Sleekier', 'help' => sleekier__( 'Shown in the homepage footer and used as the alternative text of your logo.' ) ],
            'page_title'  => [ 'type' => 'text', 'label' => sleekier__( 'Browser title' ), 'default' => sleekier__( 'Sleekier URL shortener' ) ],
            'description' => [ 'type' => 'html', 'label' => sleekier__( 'Homepage text' ), 'default' => sleekier__( 'Paste a long link and get a short one back.' ), 'help' => sleekier__( 'You can use links, <strong>, <em> and <br>.' ) ],
            'home_logo'   => [ 'type' => 'image', 'label' => sleekier__( 'Homepage logo' ), 'default' => '', 'help' => sleekier__( 'Uploads are kept in user/sleekier, so they stay when you update Sleekier.' ) ],
            'logo_size'   => [ 'type' => 'choice', 'label' => sleekier__( 'Homepage logo size' ), 'default' => '96px', 'choices' => [
                '64px'  => sleekier__( 'Small' ),
                '96px'  => sleekier__( 'Normal' ),
                '144px' => sleekier__( 'Large' ),
            ] ],
            'admin_logo'  => [ 'type' => 'image', 'label' => sleekier__( 'Admin and login logo' ), 'default' => '', 'help' => sleekier__( 'Sits on the accent colour.' ) ],
            'favicon'     => [ 'type' => 'image', 'label' => sleekier__( 'Favicon' ), 'default' => '' ],
        ],
        'Colours' => [
            'admin_theme' => [ 'type' => 'choice', 'label' => sleekier__( 'Admin theme' ), 'default' => 'auto', 'help' => sleekier__( 'Everyone can pick light or dark for their own browser in the menu.' ), 'choices' => [
                'auto'  => sleekier__( 'Follow the device' ),
                'light' => sleekier__( 'Light' ),
                'dark'  => sleekier__( 'Dark' ),
                'off'   => sleekier__( 'Original YOURLS look' ),
            ] ],
            'accent'      => [ 'type' => 'colour', 'label' => sleekier__( 'Accent' ), 'default' => '#0b63d6', 'help' => sleekier__( 'Buttons and highlights, on the homepage and in the admin.' ) ],
            'home_bg'     => [ 'type' => 'colour', 'label' => sleekier__( 'Homepage background' ), 'default' => '#0b63d6' ],
            'home_card'   => [ 'type' => 'colour', 'label' => sleekier__( 'Homepage card' ), 'default' => '#ffffff', 'help' => sleekier__( 'The text colour adjusts itself to stay readable.' ) ],
            'home_image'  => [ 'type' => 'image', 'label' => sleekier__( 'Homepage background image' ), 'default' => '' ],
        ],
        'Fonts' => [
            'home_font'    => [ 'type' => 'font', 'label' => sleekier__( 'Homepage' ), 'default' => '', 'placeholder' => 'Open Sans', 'help' => sleekier__( 'Choose one from the list or enter any name on fonts.google.com. Browsers then load it from Google, which sees the IP address of your visitors. The default fonts come from your own site.' ) ],
            'heading_font' => [ 'type' => 'font', 'label' => sleekier__( 'Homepage titles and buttons' ), 'default' => '', 'placeholder' => 'Montserrat' ],
            'admin_font'   => [ 'type' => 'font', 'label' => sleekier__( 'Admin and login' ), 'default' => '', 'placeholder' => 'Open Sans' ],
        ],
        'Homepage' => [
            'home_mode'      => [ 'type' => 'choice', 'label' => sleekier__( 'Visitors see' ), 'default' => 'shorten', 'choices' => [
                'shorten'  => sleekier__( 'The form to shorten a link' ),
                'landing'  => sleekier__( 'Your logo and text, without the form' ),
                'redirect' => sleekier__( 'Another page (redirect)' ),
            ] ],
            'redirect_url'   => [ 'type' => 'url', 'label' => sleekier__( 'Redirect to' ), 'default' => '' ],
            'require_login'  => [ 'type' => 'bool', 'label' => sleekier__( 'Only logged-in users can shorten links' ), 'default' => '', 'help' => defined( 'YOURLS_PRIVATE' ) && YOURLS_PRIVATE
                ? sleekier__( 'Without this anyone can shorten links here, even though your YOURLS is private.' )
                : sleekier__( 'Your YOURLS is public (YOURLS_PRIVATE in config.php), so anyone can still shorten links in the admin.' ) ],
            'placeholder'    => [ 'type' => 'text', 'label' => sleekier__( 'Text in the empty field' ), 'default' => '', 'placeholder' => sleekier__( 'Paste a long link' ) ],
            'button_text'    => [ 'type' => 'text', 'label' => sleekier__( 'Text on the button' ), 'default' => '', 'placeholder' => sleekier__( 'Shorten' ) ],
            'custom_keyword' => [ 'type' => 'bool', 'label' => sleekier__( 'Let visitors choose their own short link' ), 'default' => '1' ],
            'show_stats'     => [ 'type' => 'bool', 'label' => sleekier__( 'Link to the statistics after shortening' ), 'default' => '1', 'help' => sleekier_stats_are_private()
                ? sleekier__( 'Only logged-in users see it, because your statistics are private.' )
                : sleekier__( 'Everyone sees it, because your statistics are public.' ) ],
            'show_qr'        => [ 'type' => 'bool', 'label' => sleekier__( 'Show a QR code after shortening' ), 'default' => '1' ],
            'show_share'     => [ 'type' => 'bool', 'label' => sleekier__( 'Show a share button after shortening' ), 'default' => '1', 'help' => sleekier__( 'Appears in browsers that support sharing.' ) ],
            'corners'        => [ 'type' => 'choice', 'label' => sleekier__( 'Corners' ), 'default' => '8px', 'choices' => [
                '0px'  => sleekier__( 'Square' ),
                '8px'  => sleekier__( 'Slightly rounded' ),
                '20px' => sleekier__( 'Round' ),
            ] ],
            'noindex'        => [ 'type' => 'bool', 'label' => sleekier__( 'Ask search engines not to show the homepage' ), 'default' => '' ],
            'footer_links'   => [ 'type' => 'links', 'label' => sleekier__( 'Footer links' ), 'default' => 'Admin | /admin/', 'help' => sleekier__( 'One per line: Label | address' ) ],
        ],
        'Spam protection' => [
            'captcha'          => [ 'type' => 'choice', 'label' => sleekier__( 'Captcha' ), 'default' => 'none', 'choices' => [
                'none'      => sleekier__( 'None' ),
                'cap'       => 'Cap',
                'turnstile' => 'Cloudflare Turnstile',
                'hcaptcha'  => 'hCaptcha',
                'recaptcha' => 'Google reCAPTCHA v3',
            ] ],
            'captcha_server'   => [ 'type' => 'url', 'label' => sleekier__( 'Address of your Cap server' ), 'default' => '', 'placeholder' => 'https://cap.example.com', 'help' => sleekier__( 'Without the site key.' ) ],
            'captcha_site_key' => [ 'type' => 'text', 'label' => sleekier__( 'Site key' ), 'default' => '' ],
            'captcha_secret'   => [ 'type' => 'secret', 'label' => sleekier__( 'Secret key' ), 'default' => '' ],
            'captcha_home'     => [ 'type' => 'bool', 'label' => sleekier__( 'Use the captcha on the homepage' ), 'default' => '1' ],
            'captcha_login'    => [ 'type' => 'bool', 'label' => sleekier__( 'Use the captcha on the login page' ), 'default' => '', 'help' => sleekier__( 'Apps that log in through the API are not asked for it.' ) ],
        ],
    ];
}

/** Same rule as YOURLS: private statistics are for logged-in users. */
function sleekier_stats_are_private(): bool {
    return defined( 'YOURLS_PRIVATE' ) && YOURLS_PRIVATE && ( !defined( 'YOURLS_PRIVATE_INFOS' ) || YOURLS_PRIVATE_INFOS );
}

/** Flat list of settings: key => field. */
function sleekier_all_fields(): array {
    return array_merge( ...array_values( sleekier_fields() ) );
}

/** Current settings: saved values, or else values of an old Sleeky install, on top of the defaults. */
function sleekier_options( bool $reload = false ): array {
    static $options = null;
    if ( $options === null || $reload ) {
        $saved   = yourls_get_option( 'sleekier_settings' );
        $saved   = is_array( $saved ) ? $saved : sleekier_legacy_options();
        $options = $saved + array_map( fn( $field ) => $field['default'], sleekier_all_fields() );
    }
    return $options;
}

/** MD5 of the images that came with Sleeky: favicon.ico, logo-black.png, logo-large.png and logo-small.png. */
const SLEEKIER_OLD_IMAGES = [
    '3431550667c9d100dd627277619819b9',
    'f13d50e90db5ff5286ea5596b74014a1',
    'be2f97f761ee032dc7a60d7913de50d4',
    '1ad7b43fac2e1b4d067dd6858cc5f4f2',
];

/** Settings of the original Sleeky (theme_choice option and frontend/config.php), until ours are saved. */
function sleekier_legacy_options(): array {
    $old   = [ 'admin_theme' => yourls_get_option( 'theme_choice', '' ) ];
    $file  = YOURLS_ABSPATH . '/frontend/config.php';
    $const = fn( $name ) => defined( $name ) ? constant( $name ) : '';
    $fields = sleekier_all_fields();

    $footerLinks = [];
    if ( !defined( 'shortTitle' ) && is_file( $file ) ) {
        ob_start();
        include $file;
        ob_end_clean();
    }

    if ( defined( 'shortTitle' ) ) {
        $links = '';
        foreach ( $footerLinks as $label => $url ) {
            // Skip what we can't use, such as "#", and keep the others
            if ( sleekier_clean( $fields['footer_links'], "$label | $url" ) !== null ) {
                $links .= "$label | $url\n";
            }
        }
        $old += [
            'site_name'      => $const( 'shortTitle' ),
            'page_title'     => $const( 'title' ),
            'description'    => $const( 'description' ),
            'accent'         => $const( 'colour' ),
            'home_bg'        => $const( 'colour' ),
            'home_image'     => $const( 'backgroundImage' ),
            'home_logo'      => $const( 'logo' ),
            'favicon'        => $const( 'favicon' ),
            'footer_links'   => $links,
            'require_login'  => $const( 'requireAuth' ) ? '1' : '',
            'custom_keyword' => $const( 'enableCustomURL' ) ? '1' : '',
        ];
        if ( $const( 'enableRecaptcha' ) ) {
            $old += [
                'captcha'          => 'recaptcha',
                'captcha_site_key' => $const( 'recaptchaV3SiteKey' ),
                'captcha_secret'   => $const( 'recaptchaV3SecretKey' ),
            ];
        }
    }

    $options = [];
    foreach ( $old as $key => $value ) {
        $value = sleekier_clean( $fields[ $key ], (string) $value );
        if ( $value === null ) continue;
        // Our images replace the ones that came with Sleeky. By content, because people also put their logo in logo-black.png.
        if ( str_starts_with( $value, '/frontend/' ) ) {
            $hash = @md5_file( YOURLS_ABSPATH . strtok( $value, '?' ) );
            if ( !$hash || in_array( $hash, SLEEKIER_OLD_IMAGES, true ) ) continue;
        }
        if ( $value !== '' || $fields[ $key ]['type'] === 'bool' ) {
            $options[ $key ] = $value;
        }
    }
    return $options;
}

/** Validate one value. Returns the value to store, or null if it is not acceptable. */
function sleekier_clean( array $field, string $value ): ?string {
    $value = trim( $value );
    switch ( $field['type'] ) {
        case 'bool':
            return $value ? '1' : '';
        case 'choice':
            return isset( $field['choices'][ $value ] ) ? $value : null;
        case 'colour':
            // #abc is valid in an old config.php, <input type="color"> wants #aabbcc
            $value = preg_replace( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', '#$1$1$2$2$3$3', $value );
            return preg_match( '/^#[0-9a-f]{6}$/i', $value ) ? strtolower( $value ) : null;
        case 'font':
            // Goes into CSS, so nothing that could end the quotes around it
            return preg_match( '/^[a-z0-9 ]{0,60}$/i', $value ) ? $value : null;
        case 'url':
        case 'image':
            return sleekier_clean_url( $value, [ 'http://', 'https://' ] );
        case 'links':
            $lines = [];
            foreach ( preg_split( '/\R/', $value ) as $line ) {
                if ( trim( $line ) === '' ) continue;
                $split = strrpos( $line, '|' );
                $label = $split ? trim( substr( $line, 0, $split ) ) : '';
                $url   = $split ? sleekier_clean_url( trim( substr( $line, $split + 1 ) ), [ 'http://', 'https://', 'mailto:' ] ) : '';
                if ( $label === '' || !$url ) return null;
                $lines[] = "$label | $url";
            }
            return implode( "\n", $lines );
        default:
            return $value;
    }
}

/** An absolute URL with one of the given protocols, a /path relative to YOURLS, or ''. Null if it is something else. */
function sleekier_clean_url( string $value, array $protocols ): ?string {
    if ( $value === '' ) return '';
    $clean = (string) yourls_sanitize_url( $value, $protocols );
    if ( $clean === '' ) return null;
    return $clean[0] === '/' || yourls_get_protocol( $clean ) !== '' ? $clean : null;
}

/** Full URL of a stored value: "/path" is relative to the YOURLS address. */
function sleekier_url( string $value ): string {
    return str_starts_with( $value, '/' ) ? yourls_site_url( false ) . $value : $value;
}

/** Tags that load these fonts from Google, or '' when they are all our own. Google skips the weights a font doesn't have. */
function sleekier_font_tags( string ...$fonts ): string {
    $fonts = array_diff( array_unique( $fonts ), [ '', 'Open Sans', 'Montserrat' ] );
    return $fonts ? '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="' . yourls_esc_attr( sleekier_font_url( $fonts ) ) . "\">\n" : '';
}

function sleekier_font_url( array $fonts ): string {
    return 'https://fonts.googleapis.com/css?family=' . implode( '%7C', array_map( fn( $font ) => urlencode( $font ) . ':300,400,600,700', $fonts ) ) . '&display=swap';
}

/** Does Google have this font? Also true when Google can't be reached, or a server without internet can't save. */
function sleekier_font_exists( string $font ): bool {
    if ( sleekier_font_tags( $font ) === '' ) return true;
    // Its own user agent, because the one of YOURLS contains the address of the site
    $answer = yourls_http_get( sleekier_font_url( [ $font ] ), [], [], [ 'useragent' => 'Sleekier' ] );
    return !is_object( $answer ) || $answer->status_code !== 400;
}

/** Footer links as [ label, full URL ] pairs. */
function sleekier_footer_links( array $options ): array {
    $links = [];
    foreach ( array_filter( explode( "\n", $options['footer_links'] ) ) as $line ) {
        $split   = strrpos( $line, '|' );
        $links[] = [ trim( substr( $line, 0, $split ) ), sleekier_url( trim( substr( $line, $split + 1 ) ) ) ];
    }
    return $links;
}

/** Where the homepage redirects to, or '' when that is not set or would loop back to the homepage. */
function sleekier_redirect_target( array $options ): string {
    $strip  = fn( $url ) => rtrim( preg_replace( [ '~^https?://(www\.)?~i', '~[?#].*$~', '~/index\.php$~' ], '', $url ), '/' );
    $target = sleekier_url( $options['redirect_url'] );
    return $strip( $target ) === $strip( yourls_get_yourls_site() ) ? '' : $target;
}

/** Black or white, whichever is most readable on a #rrggbb colour (WCAG contrast). */
function sleekier_ink( string $colour ): string {
    $rgb = array_map(
        fn( $c ) => ( $c = hexdec( $c ) / 255 ) <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4,
        str_split( substr( $colour, 1 ), 2 )
    );
    // 0.179 is the luminance at which black and white have equal contrast
    return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2] > 0.179 ? '#000000' : '#ffffff';
}

/**
 * Validate and store a submitted settings form.
 *
 * @return string[] Error messages. Fields with an error keep their old value, the rest is saved.
 */
function sleekier_save( array $post, array $files ): array {
    $options = sleekier_options();
    $errors  = [];

    foreach ( sleekier_all_fields() as $key => $field ) {
        $value = $post[ $key ] ?? '';
        $value = is_string( $value ) ? trim( $value ) : '';

        // The secret is never sent to the browser, so empty means unchanged
        if ( $field['type'] === 'secret' && $value === '' ) continue;

        $upload = $files[ $key . '_file' ] ?? null;
        if ( $field['type'] === 'image' && $upload && $upload['error'] !== UPLOAD_ERR_NO_FILE ) {
            try {
                $options[ $key ] = sleekier_store_upload( $upload );
            } catch ( RuntimeException $e ) {
                $errors[] = $field['label'] . ': ' . $e->getMessage();
            }
            continue;
        }

        $clean = sleekier_clean( $field, $value );
        if ( $field['type'] === 'font' && $clean !== null && $clean !== $options[ $key ] && !sleekier_font_exists( $clean ) ) {
            $clean = null;
        }
        if ( $clean === null ) {
            $errors[] = $field['label'] . ': ' . match ( $field['type'] ) {
                'links'        => sleekier__( 'write each line as "Label | address", where the address starts with https://, mailto: or /.' ),
                'url', 'image' => sleekier__( 'enter an address that starts with https:// or /.' ),
                'font'         => sleekier__( 'Google Fonts does not have this one. Enter the name exactly as on fonts.google.com, with capitals.' ),
                default        => sleekier__( 'this value is not valid.' ),
            };
            continue;
        }
        $options[ $key ] = $clean;
    }

    if ( $options['home_mode'] === 'redirect' && sleekier_redirect_target( $options ) === '' ) {
        $errors[] = sleekier__( 'Redirect to: enter an address other than this homepage. Until then visitors see your logo and text.' );
    }
    if ( $options['captcha'] !== 'none' && sleekier_captcha_incomplete( $options ) ) {
        $errors[] = sleekier__( 'Spam protection: enter both keys, and for Cap also the address of your server. Until then a captcha on the homepage stops everyone.' );
    }

    yourls_update_option( 'sleekier_settings', $options );
    sleekier_options( true );
    return $errors;
}

/**
 * Store an uploaded image in user/sleekier/ and return its /path.
 *
 * SVG is refused because it can contain scripts. The extension comes from the detected image type and
 * never from the sender, so an upload can't end up as something the server executes.
 *
 * shortcut: a replaced image stays on disk, clean up here if that ever adds up.
 */
function sleekier_store_upload( array $file ): string {
    if ( in_array( $file['error'], [ UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ], true ) || $file['size'] > 2 * 1024 * 1024 ) {
        throw new RuntimeException( sleekier__( 'the image is too large. The maximum is 2 MB, or less if your server says so.' ) );
    }
    if ( $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file( $file['tmp_name'] ) ) {
        throw new RuntimeException( sleekier__( 'the upload failed. Try again.' ) );
    }

    $types = [
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_GIF  => 'gif',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_ICO  => 'ico',
    ];
    $info = @getimagesize( $file['tmp_name'] );
    if ( !$info || !isset( $types[ $info[2] ] ) ) {
        throw new RuntimeException( sleekier__( 'use a PNG, JPG, GIF, WebP or ICO image. For an SVG, enter its address instead.' ) );
    }

    $dir  = YOURLS_USERDIR . '/sleekier';
    $name = bin2hex( random_bytes( 8 ) ) . '.' . $types[ $info[2] ];
    if ( ( !is_dir( $dir ) && !@mkdir( $dir, 0755 ) ) || !@move_uploaded_file( $file['tmp_name'], "$dir/$name" ) ) {
        throw new RuntimeException( sleekier__( 'could not write to %s. Make the folder writable, or enter the address of an image instead.', $dir ) );
    }
    // Without the domain, so it keeps working when YOURLS moves
    return str_replace( rtrim( YOURLS_SITE, '/' ), '', YOURLS_USERURL ) . "/sleekier/$name";
}
