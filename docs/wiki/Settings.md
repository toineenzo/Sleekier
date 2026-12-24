Open **Sleekier** in the YOURLS admin menu.

An address can be a full one (`https://example.com/logo.png`) or start with `/`, which means the YOURLS folder. So
`/user/logo.png` keeps working when you move YOURLS to another domain.

## Branding

| Setting | What it does |
| --- | --- |
| Site name | Footer of the homepage, and the text for people who can't see your logo |
| Browser title | Title of the homepage tab, also used by search engines |
| Homepage text | Text above the form. Links, `<strong>`, `<em>` and `<br>` are allowed |
| Homepage logo | Shown at most 96 pixels high and 280 wide |
| Admin and login logo | Sits on the accent colour, so use one that is readable on it |
| Favicon | Icon in the browser tab, for the homepage and admin |

Upload a PNG, JPG, GIF, WebP or ICO of at most 2 MB, or enter an address. SVG files can't be uploaded because they may
contain scripts, but you can enter the address of one. Clear the field to go back to the default.

## Colours

| Setting | What it does |
| --- | --- |
| Admin theme | Follow the device, light, dark, or the original YOURLS look |
| Accent | Buttons and highlights, on the homepage and in the admin |
| Homepage background | Colour around the card |
| Homepage card | Colour of the card with the form |
| Homepage background image | Covers the background |

Text on a colour becomes black or white by itself, whichever is easier to read.

## Homepage

**Visitors see** decides what the homepage is:

- *The form to shorten a link*
- *Your logo and text, without the form.* Handy when only you create links, in the admin.
- *Another page (redirect).* Sends visitors to **Redirect to**. Your short links and the admin keep working.

| Setting | What it does |
| --- | --- |
| Only logged-in users can shorten links | Shows the YOURLS login first |
| Let visitors choose their own short link | Adds a field for the last part of the short link |
| Link to the statistics after shortening | Only shown to people who are allowed to see them. To make statistics public, set `YOURLS_PRIVATE_INFOS` to `false` in `user/config.php` |
| Show a QR code after shortening | Made in the browser, nothing is sent to another service |
| Show a share button after shortening | Opens the share menu of the device. Needs https and a browser that supports it |
| Footer links | One per line: `Label \| address`. For example `Privacy \| https://example.com/privacy` or `Mail \| mailto:me@example.com` |

## Spam protection

Choose a captcha, create keys for your domain at that service, and enter both:

- [Cloudflare Turnstile](https://developers.cloudflare.com/turnstile/get-started/)
- [hCaptcha](https://docs.hcaptcha.com/)
- [Google reCAPTCHA v3](https://developers.google.com/recaptcha/docs/v3). Keys for v2 don't work.

As long as a key is missing or wrong, nobody can shorten links on the homepage. The admin and API are not affected.

These services process data of your visitors, so mention the one you use in your privacy statement.
