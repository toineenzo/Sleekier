<p align="center"><picture>
  <source media="(prefers-color-scheme: dark)" srcset="sleekier/assets/img/logo-white.svg">
  <img src="sleekier/assets/img/logo-black.svg" alt="Sleekier" height="72">
</picture></p>

<p align="center">A homepage and admin theme for <a href="https://yourls.org">YOURLS</a>, the self-hosted URL shortener.<br>
The successor of <a href="https://github.com/Flynntes/Sleeky">Sleeky</a>.</p>

[![CI](https://github.com/toineenzo/Sleekier/actions/workflows/ci.yml/badge.svg)](https://github.com/toineenzo/Sleekier/actions/workflows/ci.yml)

| Homepage | After shortening |
| --- | --- |
| ![Homepage with a form to shorten a link](docs/homepage.png) | ![The short link with a copy button and QR code](docs/homepage-result.png) |

| Light | Dark |
| --- | --- |
| ![Admin in the light theme](docs/admin-light.png) | ![Admin in the dark theme](docs/admin-dark.png) |
| ![Statistics with a chart of the clicks](docs/stats-light.png) | ![Map of the countries of visitors in the dark theme](docs/stats-dark.png) |

### On a phone

| Homepage | Links | Filters | Menu |
| --- | --- | --- | --- |
| ![Homepage on a phone](docs/phone-home.png) | ![Links as cards](docs/phone-links.png) | ![Filters unfolded](docs/phone-filters.png) | ![Menu with the switch for light and dark](docs/phone-menu.png) |

## What you get

- **A public homepage** where visitors shorten links, with a copy button, QR code and share button.
- **Or something else on the homepage:** only your logo and text, a redirect to another site, or a login first.
- **A clean admin** in light, dark, or whatever the device prefers. Everyone switches it in the menu, also on a phone.
- **Your own look:** logos, favicon, colours, fonts, background image, texts and footer links.
- **Spam protection** with Cap, Cloudflare Turnstile, hCaptcha or Google reCAPTCHA v3, on the homepage and the login page.
- **Five languages:** English, Dutch, German, French and Spanish. It follows the language of your YOURLS.

You set all of this in the YOURLS admin. There are no config files to edit, and Sleekier itself loads nothing
from other sites unless you turn on a captcha or choose a font of Google Fonts.

![Settings page](docs/settings.png)

## Install

You need YOURLS 1.10 or newer and PHP 8.1 or newer. Every change is tested on YOURLS 1.10.6 with PHP 8.1 and 8.6.

1. Download `sleekier-….zip` of the [latest release](https://github.com/toineenzo/Sleekier/releases/latest) and unpack it.
2. Copy `index.php` and the `user` folder into the folder where YOURLS is installed. This adds files to your `user`
   folder and leaves your config and other plugins alone. If you already have an `index.php` there, keep a copy of it.
3. In the YOURLS admin, go to **Manage Plugins** and activate **Sleekier**.
4. Open **Sleekier** in the menu to change the settings.

Do you use [Plugin Manager](https://github.com/gioxx/YOURLS-PluginManager)? Then upload `sleekier-plugin-….zip` there. That
one has no homepage: for that, also copy `index.php`.

Only want the admin theme? Then skip `index.php`. Sleekier also works together with the plugin
[Link Front Page](https://github.com/toineenzo/YOURLS-Link-Front-Page), which then shows your homepage.

**Coming from Sleeky?** Your settings come along. Read
[Upgrading from Sleeky](https://github.com/toineenzo/Sleekier/wiki/Upgrading-from-Sleeky) first, because the files have moved.

## Help and contributing

- The [wiki](https://github.com/toineenzo/Sleekier/wiki) explains every setting and has a troubleshooting page.
- Found a bug or missing something? [Open an issue](https://github.com/toineenzo/Sleekier/issues).
- Found a security problem? Please follow [SECURITY.md](SECURITY.md).
- Want to change the code? Start with [CONTRIBUTING.md](CONTRIBUTING.md).

## Thank you

Sleekier exists because of [**Sleeky**](https://github.com/Flynntes/Sleeky), designed and built by
[Flynn Tesoriero](https://github.com/Flynntes) since 2015. The idea, the look of the homepage and years of work come from
there. Thank you, Flynn!

Thanks also to everyone who
[contributed to Sleeky](https://github.com/Flynntes/Sleeky/graphs/contributors): QuoterMusic, nextgen-networks, didoin,
garyhtou, master3395, bs10081, vachan, Yonninout and eneerge. And to the people whose open pull requests and bug reports
shaped this version, among them Fclem, secondtruth and master3395. The [changelog](CHANGELOG.md) lists which ones.

Sleekier includes [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) by Kazuhiko Arase (MIT), and the
fonts [Montserrat](https://github.com/JulietaUla/Montserrat) and [Open Sans](https://github.com/googlefonts/opensans)
(SIL Open Font License).

## License

[MIT](LICENSE.md), like Sleeky.
