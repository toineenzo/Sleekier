Open **Sleekier** in the YOURLS admin menu.

An address can be a full one (`https://example.com/logo.png`) or start with `/`, which means the YOURLS folder. So
`/user/logo.png` keeps working when you move YOURLS to another domain.

## Branding

| Setting | What it does |
| --- | --- |
| Site name | Footer of the homepage, and the text for people who can't see your logo |
| Browser title | Title of the homepage tab, also used by search engines |
| Homepage text | Text above the form. Links, `<strong>`, `<em>` and `<br>` are allowed |
| Homepage logo | Shown at the size you choose below it |
| Homepage logo size | Small, normal or large: 64, 96 or 144 pixels high |
| Admin and login logo | Sits on the accent colour, so use one that is readable on it |
| Favicon | Icon in the browser tab, for the homepage and admin |

Upload a PNG, JPG, GIF, WebP or ICO of at most 2 MB, or enter an address. SVG files can't be uploaded because they may
contain scripts, but you can enter the address of one. Clear the field to go back to the default.

## Colours

| Setting | What it does |
| --- | --- |
| Admin theme | Follow the device, light, dark, or the original YOURLS look. Everyone can pick another one for their own browser at the bottom of the menu |
| Accent | Buttons and highlights, on the homepage and in the admin |
| Homepage background | Colour around the card |
| Homepage card | Colour of the card with the form |
| Homepage background image | Covers the background |

Text on a colour becomes black or white by itself, whichever is easier to read.

## Fonts

| Setting | What it does |
| --- | --- |
| Homepage | Everything on the homepage, except titles and buttons |
| Homepage titles and buttons | |
| Admin and login | |

Choose a font from the list, or enter any other name exactly as on [Google Fonts](https://fonts.google.com). The field
shows its name in that font. Clear the field to go back to the default.

The default fonts, Open Sans and Montserrat, come from your own site. Other fonts are loaded from Google, which then sees
the IP address of your visitors. Mention that in your privacy statement.

## Homepage

These settings need the `index.php` of Sleekier. Do you use the plugin
[Link Front Page](https://github.com/toineenzo/YOURLS-Link-Front-Page)? Then that one shows your homepage, and these
settings have no effect until you turn it off there. The settings page tells you when that is the case.

**Visitors see** decides what the homepage is:

- *The form to shorten a link*
- *Your logo and text, without the form.* Handy when only you create links, in the admin.
- *Another page (redirect).* Sends visitors to **Redirect to**. Your short links and the admin keep working.

| Setting | What it does |
| --- | --- |
| Only logged-in users can shorten links | Shows the YOURLS login first. Without this anyone can shorten links on the homepage, also when `YOURLS_PRIVATE` is on |
| Text in the empty field, text on the button | Your own words for the form |
| Let visitors choose their own short link | Adds a field for the last part of the short link |
| Link to the statistics after shortening | Only shown to people who are allowed to see them. To make statistics public, set `YOURLS_PRIVATE_INFOS` to `false` in `user/config.php` |
| Show a QR code after shortening | Made in the browser, nothing is sent to another service. Click it to show it full screen |
| Show a share button after shortening | Opens the share menu of the device. Needs https and a browser that supports it |
| Corners | Of the card, the fields and the button |
| Ask search engines not to show the homepage | Adds `noindex`. Your short links are not affected |
| Footer links | One per line: `Label \| address`. For example `Privacy \| https://example.com/privacy` or `Mail \| mailto:me@example.com` |

### Settings of YOURLS that count here too

These are in `user/config.php`:

| Constant | Effect on the homepage |
| --- | --- |
| `YOURLS_FLOOD_DELAY_SECONDS` | Seconds a visitor has to wait between two links, 15 if you don't set it |
| `YOURLS_UNIQUE_URLS` | When on, a link that was shortened before gives the short link it already has |
| `YOURLS_URL_CONVERT` | 36 allows lowercase letters in a short link, 62 also capitals |
| `YOURLS_PRIVATE_INFOS` | Who sees the link to the statistics |

## Spam protection

Choose a captcha, create keys for your domain at that service, and enter both:

- [Cap](https://trycap.dev/guide/). Open source and on your own server, so also enter the address of that server. Browsers
  load the script of the widget from jsDelivr.
- [Cloudflare Turnstile](https://developers.cloudflare.com/turnstile/get-started/)
- [hCaptcha](https://docs.hcaptcha.com/)
- [Google reCAPTCHA v3](https://developers.google.com/recaptcha/docs/v3). Keys for v2 don't work.

Then choose where to use it:

- **On the homepage.** As long as a key is missing or wrong, nobody can shorten links there.
- **On the login page.** The captcha only counts after someone passed it once on the login page, so log out and log in again
  after you turn it on or change the keys. Until then the settings page shows a message, and wrong keys can't lock you out.

The API never asks for the captcha. That also means someone can still try passwords there, so keep using a strong one.

Cloudflare, hCaptcha and Google process data of your visitors, so mention the one you use in your privacy statement.
