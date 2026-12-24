#!/usr/bin/env bash
# Installs a throwaway YOURLS with Sleekier in Docker and goes through everything with curl.
#
#   tests/smoke.sh                             PHP 8.6 on port 8099
#   PHP_VERSION=8.1 PORT=8097 tests/smoke.sh
#   KEEP=1 tests/smoke.sh                      leave it running afterwards (admin / admin)
set -uo pipefail
here="$(cd "$(dirname "$0")" && pwd)"

export PORT="${PORT:-8099}" PHP_VERSION="${PHP_VERSION:-8.6}"
site="http://localhost:$PORT/s"
compose() { docker compose -f "$here/docker-compose.yml" -p "sleekier-smoke-$PORT" "$@"; }
tmp="$(mktemp -d)"
cd "$tmp" || exit 1 # relative paths, because Git Bash on Windows doesn't translate "@/tmp/file" for curl
failed=0

cleanup() {
	cd / && rm -rf "$tmp"
	[ -n "${KEEP:-}" ] || compose down -v >/dev/null 2>&1
}
trap cleanup EXIT

admin() { curl -sS -b "$tmp/admin" -c "$tmp/admin" "$@"; }       # logged in
visitor() { curl -sS -b "$tmp/visitor" -c "$tmp/visitor" "$@"; } # not logged in

pass() { echo "ok    $1"; }
fail() { echo "FAIL  $1"; failed=1; }

# has <name> <text> <fixed string>, hasnt is the opposite. An empty page or a PHP message always fails.
has() { sane "$1" "$2" && if grep -qF -- "$3" <<<"$2"; then pass "$1"; else fail "$1: '$3' not found"; fi; }
hasnt() { sane "$1" "$2" && if grep -qF -- "$3" <<<"$2"; then fail "$1: found '$3'"; else pass "$1"; fi; }
sane() {
	local message
	[ -n "$2" ] || { fail "$1: empty answer"; return 1; }
	message="$(grep -m1 -E '(Warning|Notice|Deprecated|Fatal error|Parse error)(</b>)?: ' <<<"$2")" || return 0
	fail "$1: PHP message: $message"
	return 1
}

nonce() { grep -oE 'name="nonce" value="[^"]+"' <<<"$1" | head -1 | cut -d'"' -f4; }

# settings <key=value>...: save the settings form like a browser would, with these fields changed
defaults=()
for pair in 'site_name=Sleekier' 'page_title=Test' 'description=Hello' 'admin_theme=auto' 'accent=#0b63d6' \
	'home_bg=#0b63d6' 'home_card=#ffffff' 'home_mode=shorten' 'custom_keyword=1' 'show_stats=1' 'show_qr=1' \
	'show_share=1' 'footer_links=Admin | /admin/' 'captcha=none' 'captcha_home=1' 'logo_size=96px' 'corners=8px'; do defaults+=(--form-string "$pair"); done
files=()
settings() {
	local args=() pair page="$site/admin/plugins.php?page=sleekier_settings"
	for pair in "$@"; do args+=(--form-string "$pair"); done
	# PHP uses the last value of a field that is sent twice, so the arguments win from the defaults
	admin -L --form-string "nonce=$(nonce "$(admin "$page")")" \
		"${defaults[@]}" ${args[@]+"${args[@]}"} ${files[@]+"${files[@]}"} "$page"
}

# shorten <url> [keyword] [field=value]: use the form on the homepage as a visitor
shorten() {
	visitor --form-string "nonce=$(nonce "$(visitor "$site/")")" --form-string "url=$1" --form-string "keyword=${2:-}" \
		--form-string "${3:-extra=}" "$site/"
}

compose down -v >/dev/null 2>&1 # left behind by KEEP=1
compose up -d --build --quiet-pull >"$tmp/log" 2>&1 || { cat "$tmp/log"; exit 1; }
for _ in $(seq 30); do curl -sf -o /dev/null "$site/admin/install.php" && break; sleep 1; done
echo "PHP $(compose exec -T web php -r 'echo PHP_VERSION;')"

echo '--- install'
has 'YOURLS installs' "$(visitor "$site/admin/install.php?install=1")" 'successfully created'
has 'homepage explains that the plugin is not active' "$(visitor "$site/")" 'Activate the Sleekier plugin'

login="$(admin "$site/admin/")"
admin -o /dev/null --form-string "nonce=$(nonce "$login")" --form-string username=admin --form-string password=admin "$site/admin/index.php"
plugins="$(admin "$site/admin/plugins.php")"
activate="$(grep -oE "plugins\.php\?[^'\"]*action=activate[^'\"]*plugin=sleekier[^'\"]*" <<<"$plugins" | head -1 | sed 's/&#038;/\&/g; s/&amp;/\&/g')"
has 'plugin activates' "$(admin -L "$site/admin/$activate")" 'Plugin has been activated'

echo '--- settings of an old Sleeky install'
# One image that came with Sleeky, and one of the site itself in the same folder
compose exec -T web sh -c 'mkdir -p s/frontend/assets/img && cd s/frontend/assets/img &&
	cat > logo-black.png && cp /var/www/html/s/images/chart_bar.png favicon.ico' <"$here/sleeky-logo.png"
compose exec -T web sh -c 'cat > s/frontend/config.php' <<'PHP'
<?php
define( 'shortTitle', 'Old name' ); define( 'title', 'Old title' ); define( 'description', 'Old text' );
define( 'colour', '#c0ffee' ); define( 'backgroundImage', '/frontend/assets/img/bg.jpg' );
define( 'logo', '/frontend/assets/img/logo-black.png' ); define( 'favicon', '/frontend/assets/img/favicon.ico' );
define( 'enableCustomURL', false ); define( 'enableRecaptcha', false );
$footerLinks = [ 'Nowhere' => '#', 'About' => 'https://example.com/about' ];
PHP
page="$(visitor "$site/")"
has 'old name is used' "$page" 'Old name'
has 'old colour is used' "$page" '--bg:#c0ffee'
has 'old footer links are used' "$page" 'https://example.com/about'
hasnt 'old custom URL switch is used' "$page" 'name="keyword"'
hasnt 'logo that came with Sleeky is not used' "$page" 'logo-black.png'
hasnt 'missing image is not used' "$page" 'bg.jpg'
has 'own image with the name of a Sleeky image is used' "$page" '/frontend/assets/img/favicon.ico'
compose exec -T web rm -r s/frontend

echo '--- admin'
has 'settings save' "$(settings)" 'Settings saved.'
has 'admin has the theme' "$(admin "$site/admin/")" 'assets/admin.css'
has 'tools page works' "$(admin "$site/admin/tools.php")" 'assets/admin.css'
has 'login page has the theme' "$(visitor "$site/admin/")" 'assets/admin.css'
page="$(settings 'admin_theme=off')"
hasnt 'theme can be switched off' "$page" 'admin.css'
has 'without the theme the logout link is the one of YOURLS' "$page" 'Logout</a>)'
settings >/dev/null
has 'theme switch and user are at the end of the menu' "$(admin "$site/admin/")" '</fieldset></li><li id="admin_menu_logout_link"><span>'
has 'menu has the theme switch' "$(admin "$site/admin/")" 'value="auto" checked'
has 'theme picked in the menu is used' "$(curl -sS -b 'sleekier_theme=dark' "$site/admin/")" 'color-scheme:dark;'
has 'unknown theme in the cookie is ignored' "$(curl -sS -b 'sleekier_theme=red;}' "$site/admin/")" 'color-scheme:light dark;'
printf 'localhost\tFALSE\t/\tFALSE\t0\tsleekier_theme\tdark\n' >>"$tmp/admin"
has 'menu shows the picked theme' "$(admin "$site/admin/")" 'value="dark" checked'
hasnt 'saving another theme replaces the picked one' "$(settings 'admin_theme=light')" 'value="dark" checked'
page="$(settings 'accent=red;}</style><script>alert(1)</script>' 'site_name=Kept')"
has 'invalid colour is refused' "$page" 'Accent: this value is not valid.'
has 'the other fields are still saved' "$page" 'value="Kept"'
hasnt 'invalid colour does not reach the page' "$page" '<script>alert(1)'
page="$(settings 'home_font=Lora' 'heading_font=Rock 3D' 'admin_font=Lato')"
has 'admin uses the chosen font' "$page" "--font:'Lato'}"
page="$(visitor "$site/")"
has 'homepage uses the chosen fonts' "$page" "--font:'Lora';--heading-font:'Rock 3D'}"
has 'fonts are loaded from Google' "$page" 'css?family=Lora:300,400,600,700%7CRock+3D:300,400,600,700'
page="$(settings "home_font=x'}</style><script>alert(1)</script>" 'admin_font=No Such Font')"
has 'invalid font name is refused' "$page" 'Homepage: Google Fonts does not have this one'
has 'font that Google does not have is refused' "$page" 'Admin and login: Google Fonts does not have this one'
settings 'noindex=1' 'button_text="><script>alert(1)</script>' 'corners=20px' >/dev/null
page="$(visitor "$site/")"
hasnt 'own fonts are not loaded from Google' "$page" 'googleapis'
hasnt 'button text is escaped' "$page" '<script>alert(1)'
has 'search engines are asked to stay away' "$page" 'name="robots" content="noindex"'
has 'chosen corners are used' "$page" '--corners:20px'
has 'versions in the footer have no space' "$(admin "$site/admin/")" 'YOURLS</a> v1.'
has 'javascript: address is refused' "$(settings 'footer_links=Bad | javascript:alert(1)')" 'Footer links: write each line'
has 'saving without a nonce is refused' "$(admin --form-string site_name=Hacked "$site/admin/plugins.php?page=sleekier_settings")" 'Unauthorized action or expired link'
hasnt 'visitors cannot open the settings' "$(visitor "$site/admin/plugins.php?page=sleekier_settings")" 'data-field='

echo '--- uploads'
base64 -d >"$tmp/logo.png" <<<'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
echo '<?php echo "owned";' >"$tmp/evil.php"
cat "$tmp/logo.png" "$tmp/evil.php" >"$tmp/both.php"
echo '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>' >"$tmp/evil.svg"
files=(-F "home_logo_file=@logo.png")
settings >/dev/null
logo="$(visitor "$site/" | grep -oE 'http[^"]*/user/sleekier/[0-9a-f]{16}\.png' | head -1)"
has 'uploaded logo is on the homepage and loads' "$(curl -sSI "$logo")" 'image/png'
files=(-F "home_logo_file=@evil.php;type=image/png")
has 'PHP file is refused' "$(settings)" 'Homepage logo: use a PNG'
files=(-F "home_logo_file=@evil.svg;type=image/svg+xml")
has 'SVG file is refused' "$(settings)" 'Homepage logo: use a PNG'
files=(-F "home_logo_file=@both.php;type=image/png")
settings >/dev/null
hasnt 'image with PHP inside is not stored as .php' "$(compose exec -T web ls s/user/sleekier)" '.php'
files=()
settings >/dev/null

echo '--- shorten'
page="$(shorten 'https://example.com/one' 'first')"
has 'link is shortened' "$page" "value=\"$site/first\""
has 'QR code script is included' "$page" 'qrcode.js'
has 'short link works' "$(curl -sSI "$site/first")" 'https://example.com/one'
has 'same link again returns the same short link' "$(shorten 'https://example.com/one')" "value=\"$site/first\""
shorten 'example.org/two' 'second' >/dev/null
has 'address without protocol becomes https' "$(curl -sSI "$site/second")" 'https://example.org/two'
has 'taken keyword is refused' "$(shorten 'https://example.com/three' 'first')" 'role="alert"'
has 'empty form is refused' "$(shorten '')" 'Enter a link to shorten.'
has 'wrong nonce is refused' "$(visitor --form-string nonce=wrong --form-string url=https://example.com/csrf "$site/")" 'open for too long'
page="$(curl -sS --form-string "nonce=$(nonce "$(visitor "$site/")")" --form-string url=https://example.com/csrf "$site/")"
has 'nonce of another browser is refused' "$page" 'open for too long'
has 'keyword that YOURLS would change is refused' "$(shorten 'https://example.com/key' 'my-key')" 'This would work: mykey'
hasnt 'input is escaped' "$(shorten '"><script>alert(1)</script>' '"><script>alert(2)</script>')" '<script>alert('
settings 'custom_keyword=' >/dev/null
page="$(shorten 'https://example.com/four' 'mine')"
has 'link without own keyword is shortened' "$page" 'id="shorturl"'
hasnt 'keyword is ignored when switched off' "$page" "$site/mine"

echo '--- homepage modes'
settings 'description=<b onclick="x">Hi</b><script>alert(1)</script><a href="javascript:alert(1)">x</a>' 'site_name="><script>alert(1)</script>' >/dev/null
page="$(visitor "$site/")"
hasnt 'text and name are escaped' "$page" '<script>alert(1)'
hasnt 'no event handlers in text' "$page" '<b onclick'
hasnt 'no javascript: links in text' "$page" 'href="javascript:'
settings 'home_mode=landing' >/dev/null
hasnt 'landing page has no form' "$(visitor "$site/")" '<form'
hasnt 'landing page does not accept links' "$(visitor --form-string url=https://example.com/five "$site/")" 'id="shorturl"'
settings 'home_mode=redirect' 'redirect_url=https://example.net/x' >/dev/null
has 'homepage redirects' "$(curl -sSI "$site/")" 'ocation: https://example.net/x'
has 'redirect to itself gives a message' "$(settings 'home_mode=redirect' "redirect_url=$site/index.php?x")" 'other than this homepage'
has 'redirect to itself does not loop' "$(curl -sSi "$site/")" ' 200 OK'
settings 'require_login=1' >/dev/null
has 'login is asked when required' "$(visitor "$site/")" 'name="password"'
hasnt 'nothing is shortened without login' "$(visitor --form-string url=https://example.com/six "$site/")" 'id="shorturl"'
has 'logged-in user gets the form' "$(admin "$site/")" 'name="url"'
settings 'captcha=turnstile' 'captcha_site_key=key' 'captcha_secret=hush-hush' >/dev/null
hasnt 'captcha secret is not sent to the browser' "$(admin "$site/admin/plugins.php?page=sleekier_settings")" 'hush-hush'
has 'captcha is on the homepage' "$(visitor "$site/")" 'challenges.cloudflare.com'
has 'no captcha answer, no link' "$(shorten 'https://example.com/seven')" 'spam check did not succeed'
# Cloudflare's public test keys: the first secret accepts everyone, the second refuses everyone
settings 'captcha=turnstile' 'captcha_site_key=1x00000000000000000000AA' 'captcha_secret=1x0000000000000000000000000000000AA' >/dev/null
has 'Turnstile lets a human through' "$(shorten 'https://example.com/eight' '' 'cf-turnstile-response=XXXX.DUMMY.TOKEN.XXXX')" 'id="shorturl"'
settings 'captcha=turnstile' 'captcha_site_key=1x00000000000000000000AA' 'captcha_secret=2x0000000000000000000000000000000AA' >/dev/null
has 'Turnstile stops a bot' "$(shorten 'https://example.com/nine' '' 'cf-turnstile-response=XXXX.DUMMY.TOKEN.XXXX')" 'spam check did not succeed'
settings 'captcha=turnstile' 'captcha_site_key=key' 'captcha_secret=wrong' 'captcha_home=' >/dev/null
page="$(shorten 'https://example.com/no-captcha')"
has 'captcha can be off on the homepage' "$page" 'id="shorturl"'
has 'Cap without a server gives a message' "$(settings 'captcha=cap' 'captcha_site_key=key' 'captcha_secret=wrong')" 'also the address of your server'
# Stands in for a Cap server, which gets the secret, the token and what the form does
compose exec -T web sh -c 'mkdir -p s/cap/key && cd s/cap/key && echo "ForceType application/x-httpd-php" >.htaccess && cat >siteverify' <<'PHP'
<?php echo json_encode( [ 'success' => $_POST === [ 'secret' => 'hush', 'response' => 'solved', 'action' => 'shorten' ] ] );
PHP
settings 'captcha=cap' 'captcha_server=http://localhost/s/cap/' 'captcha_site_key=key' 'captcha_secret=hush' >/dev/null
has 'Cap is on the homepage' "$(visitor "$site/")" 'data-cap-api-endpoint="http://localhost/s/cap/key/"'
has 'Cap lets a human through' "$(shorten 'https://example.com/cap-yes' '' 'cap-token=solved')" 'id="shorturl"'
has 'Cap stops a bot' "$(shorten 'https://example.com/cap-no' '' 'cap-token=wrong')" 'spam check did not succeed'

echo '--- captcha on the login page'
# log_in [field=value]: as a new visitor, "Location" in the answer means it worked
log_in() {
	rm -f "$tmp/new"
	curl -sSi -b "$tmp/new" -c "$tmp/new" --form-string "nonce=$(nonce "$(curl -sS -b "$tmp/new" -c "$tmp/new" "$site/admin/")")" \
		--form-string username=admin --form-string "password=${2:-admin}" --form-string "${1:-extra=}" "$site/admin/"
}
token='cf-turnstile-response=XXXX.DUMMY.TOKEN.XXXX'
turnstile=('captcha=turnstile' 'captcha_site_key=1x00000000000000000000AA' 'captcha_login=1')
hasnt 'login page has no captcha by default' "$(visitor "$site/admin/")" 'captcha'
page="$(settings "${turnstile[@]}" 'captcha_secret=2x0000000000000000000000000000000AA')"
has 'settings tell that the captcha does not count yet' "$page" 'does not count yet'
has 'login page has the captcha' "$(visitor "$site/admin/")" 'class="captcha cf-turnstile"'
has 'wrong keys do not lock you out' "$(log_in "$token")" 'ocation: '
settings "${turnstile[@]}" 'captcha_secret=1x0000000000000000000000000000000AA' >/dev/null
has 'login works with the captcha' "$(log_in "$token")" 'ocation: '
hasnt 'from then on the captcha counts' "$(admin "$site/admin/plugins.php?page=sleekier_settings")" 'does not count yet'
page="$(log_in)"
has 'login without the captcha is refused' "$page" 'spam check did not succeed'
hasnt 'nobody is logged in then' "$page" 'ocation: '
hasnt 'a wrong password is still refused' "$(log_in "$token" wrong)" 'ocation: '
has 'someone who is logged in stays logged in' "$(admin "$site/admin/")" 'admin_menu_logout_link'
page="$(curl -sS "$site/yourls-api.php?username=admin&password=admin&action=db-stats&format=json")"
has 'API works without the captcha' "$page" 'total_links'
settings "${turnstile[@]}" 'captcha_secret=other' >/dev/null
has 'other keys have to prove themselves again' "$(log_in)" 'ocation: '
settings >/dev/null

echo '--- other settings in config.php'
config() { compose exec -T web sed -i "$1" s/user/config.php; sleep 3; } # PHP looks for changed files every 2 seconds
settings >/dev/null
page="$(admin "$site/admin/plugins.php?page=sleekier_settings")"
has 'private YOURLS is explained' "$page" 'even though your YOURLS is private'
hasnt 'no notice when the homepage is ours' "$page" 'have no effect'
config "s/SECONDS', 0/SECONDS', 60/; \$ a function lfp_get_global() { return [ 'enabled' => true ]; }"
shorten 'https://example.com/ten' >/dev/null
has 'flood limit gives a message on the homepage' "$(shorten 'https://example.com/eleven')" 'Wait 60 seconds'
has 'notice when Link Front Page has the homepage' "$(admin "$site/admin/plugins.php?page=sleekier_settings")" 'comes from the plugin Link Front Page'
compose exec -T web mv s/index.php s/index.bak
config "s/SECONDS', 60/SECONDS', 0/; s/PRIVATE', true/PRIVATE', false/; /lfp_get_global/d"
page="$(admin "$site/admin/plugins.php?page=sleekier_settings")"
has 'notice when index.php is not ours' "$page" 'index.php</a> of Sleekier'
has 'public YOURLS is explained' "$page" 'because your statistics are public'
compose exec -T web mv s/index.bak s/index.php
hasnt 'public YOURLS has no option to delete plugins' "$(admin "$site/admin/plugins.php")" 'id="sk-delete"'
has 'homepage works on a public YOURLS' "$(shorten 'https://example.com/twelve')" '+" target="_blank">Statistics</a>'
config "s/PRIVATE', false/PRIVATE', true/; s/LANG', ''/LANG', 'nl_BE'/"
page="$(visitor "$site/")"
has 'homepage follows the language of YOURLS' "$page" '<html lang="nl">'
has 'homepage is translated' "$page" 'placeholder="Plak een lange link"'
has 'settings are translated' "$(settings)" 'Instellingen opgeslagen.'
missing="$(compose exec -T web php /dev/stdin s/user/plugins/sleekier <"$here/languages.php")"
if [[ "$missing" =~ ^[0-9]+\ texts\ checked$ ]]; then pass 'every text is translated'; else fail "translations: $missing"; fi
config "s/LANG', 'nl_BE'/LANG', ''/"

echo '--- the rest of YOURLS'
settings >/dev/null
api="$(curl -sS "$site/yourls-api.php?username=admin&password=admin&action=stats&format=json&filter=top&limit=1")"
if [ "${api:0:1}" = '{' ]; then pass 'API answers with clean JSON'; else fail "API answer: ${api:0:200}"; fi
remove() { admin -L --form-string "nonce=${2-$(nonce "$(admin "$site/admin/plugins.php" | sed -n '/id="sk-delete"/,$p')")}" --form-string "sk-delete=$1" "$site/admin/plugins.php"; }
there() { compose exec -T web test -e "s/user/$1"; }
compose exec -T web sh -c 'cd s/user/plugins && mkdir -p sample-page/sub/.hidden && touch sample-page/sub/.hidden/file && ln -s ../random-bg sample-page/link && ln -s random-bg linked'
has 'deleting a plugin needs a nonce' "$(remove sample-page wrong)" 'Unauthorized action or expired link'
has 'active plugin is not deleted' "$(remove sleekier)" 'Deactivate the plugin before'
for name in ../plugins/sample-page ../sleekier . '' sample-page/sub; do has "folder '$name' is not deleted" "$(remove "$name")" 'This plugin does not exist'; done
has 'linked plugin is not deleted' "$(remove linked)" 'Could not delete user/plugins/linked'
compose exec -T web sh -c 'chown root s/user/plugins/sample-page/sub && chmod 755 s/user/plugins/sample-page/sub'
has 'plugin of another user is not deleted' "$(remove sample-page)" 'Could not delete user/plugins/sample-page'
if there plugins/sample-page/plugin.php && there plugins/sample-page/link; then pass 'refused plugin is still complete'; else fail 'refused plugin is damaged'; fi
compose exec -T web chown -R www-data s/user/plugins/sample-page/sub
compose exec -T web sh -c 'mkdir s/user/plugins/roles && cat >s/user/plugins/roles/plugin.php' <<'PHP'
<?php
/* Plugin Name: Roles. Sends someone away without ending the request and changes the user in the menu, like AuthMgrPlus */
yourls_add_filter( 'logout_link', function ( $text ) { return "<div title=\"Roles\">$text</div>"; } );
yourls_add_action( 'auth_successful', function () { if ( isset( $_COOKIE['deny'] ) ) yourls_redirect( yourls_admin_url(), 302 ); } );
PHP
token="$(nonce "$(admin "$site/admin/plugins.php" | sed -n '/id="sk-delete"/,$p')")"
activate="$(admin "$site/admin/plugins.php" | grep -oE "plugins\.php\?[^'\"]*action=activate[^'\"]*plugin=roles[^'\"]*" | head -1 | sed 's/&#038;/\&/g; s/&amp;/\&/g')"
has 'plugin with roles activates' "$(admin -L "$site/admin/$activate")" 'Plugin has been activated'
has 'logout button stays a button when a plugin changes the text' "$(admin "$site/admin/")" '<div title="Roles">Hello <strong>admin</strong></div></span><a href='
admin -o /dev/null -b deny=1 --form-string "nonce=$token" --form-string sk-delete=sample-page "$site/admin/plugins.php"
if there plugins/sample-page/plugin.php; then pass 'user without the right role cannot delete'; else fail 'user without the right role deleted a plugin'; fi
has 'inactive plugin is deleted' "$(remove sample-page)" 'The plugin is deleted.'
if ! there plugins/sample-page && there plugins/random-bg/plugin.php && there plugins/sleekier/plugin.php; then pass 'only that plugin is gone'; else fail 'wrong files deleted'; fi
compose exec -T web rm s/user/plugins/linked
edit="$(admin "$site/admin/" | sed 's/&amp;/\&/g' | grep -oE "admin-ajax\.php\?[^\"' ]*action=edit&[^\"' ]*" | head -1)"
has 'title is the first field when editing a link' "$(admin "$site/admin/${edit/action=edit/action=edit_display}")" 'class=\"edit-row\"><strong>Title<'
has 'statistics page works' "$(admin "$site/first+")" 'assets/admin.css'
hasnt 'private statistics stay private' "$(visitor "$site/first+")" 'Traffic statistics'
log="$(compose logs web 2>&1 | grep -E 'PHP (Warning|Notice|Deprecated|Fatal|Parse)' | sort -u | head -5)"
if [ -z "$log" ]; then pass 'no PHP messages in the log'; else fail "PHP log: $log"; fi

[ "$failed" = 0 ] && echo 'All good.'
exit "$failed"
