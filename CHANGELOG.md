# Changelog

Numbers like #35 refer to issues and pull requests of the original
[Sleeky](https://github.com/Flynntes/Sleeky/issues).

## Unreleased

- [Cap](https://trycap.dev) as a captcha, on your own server.
- The captcha can also protect the login page. It counts after you logged in with it once, so wrong keys can't lock you out.
- The logout button at the bottom of the menu also looks right with AuthMgrPlus.
- The author link on the Plugins page goes to https://toine.click.

## 3.1.0 (2026-12-24)

To update, replace the files or upload `sleekier-plugin-3.1.0.zip` in Plugin Manager and activate Sleekier again. Your
settings and uploaded images stay. See [Update](https://github.com/toineenzo/Sleekier/wiki/Installation#update).

### Added

- Sleekier speaks Dutch, German, French and Spanish. It follows `YOURLS_LANG` and leaves the translation of YOURLS alone.
- Choose the fonts of the homepage and the admin from Google Fonts. The default fonts still come from your own site.
- More settings for the homepage: logo size, corners, the texts in the field and on the button, and asking search engines
  not to show it
- The Plugins page has a search field, a filter for active and inactive plugins, and a button to delete inactive plugins.
- Releases have a second ZIP with only the plugin, for Plugin Manager.

### Changed

- The theme switch, the user and a logout button are at the bottom of the menu, above the version. On phones too.
- The Tools page shows the bookmarklets first and the explanation below them, and can copy your API token.
- The homepage opens the statistics in a new tab and shows the QR code full screen when you click it.
- Icons on the buttons of the homepage and the admin, and on the menu button on phones
- The title is the first field when you edit a link.

### Fixed

- Plugin Manager can update Sleekier. Before, it said the update succeeded but changed nothing.
- Tested with 49 other plugins. Plugin Manager is readable in the dark theme, wide pages of plugins fit on a phone, and all
  types of fields and buttons of plugins follow the theme.
- The buttons in the list of links are dark in the dark theme.
- The footer says "v3.1.0" instead of "v 3.1.0".

## 3.0.0 (2026-12-24)

The first version as Sleekier, the successor of Sleeky 2.6.0.

### Breaking changes

- The separate frontend and backend packages are now one plugin in `user/plugins/sleekier/`, plus one `index.php`.
  See [Upgrading from Sleeky](https://github.com/toineenzo/Sleekier/wiki/Upgrading-from-Sleeky).
- `frontend/config.php` is gone. Its values are used until you save the settings page for the first time.
- The homepage only shortens links that are sent with its own form. Links like `/?url=https://…` and JSONP no longer
  create anything, because any website could use them on behalf of your visitors. Use the
  [YOURLS API](https://yourls.org/docs/guide/advanced/api) for that.
- PHP 8.1 and YOURLS 1.10 are the minimum.
- Changes you made in the Sleeky files, such as recompiled Sass, do not carry over.

### Added

- Settings page for logos, favicon, colours, texts, footer links, homepage and captcha, with image uploads
  (#68, #72, #75)
- Homepage modes: form, logo and text only, or a redirect (#60, #118)
- Login before someone can shorten a link (#62)
- QR code (#129) and share button (#90) for the new link
- Switch for the statistics link (#105)
- Cloudflare Turnstile and hCaptcha next to reCAPTCHA (#99)
- Admin theme that follows the device, and a menu for phones
- List of supported and tested YOURLS and PHP versions in the README (#78)
- Style for the delete dialog of YOURLS 1.10 (#154)
- X instead of Twitter, with its logo, in the share box and on the Tools page
- Automated tests on a real YOURLS install, and a release workflow
- Switch for light, dark or follow the device in the menu, per browser, and icons in the menu
- Filters above the list of links, with only the number of rows and the pages below it
- Phones: filters fold, links and plugins are cards, and the statistics fit the screen
- The settings page tells when the homepage settings have no effect, because of the plugin
  [Link Front Page](https://github.com/toineenzo/YOURLS-Link-Front-Page) or another `index.php`, and what a private or
  public YOURLS means for them
- The settings of Link Front Page get the colours of the theme

### Fixed

- The plugin printed output and checked the login while it loaded. That broke logging in, the API, redirects, `wget`, link
  previews and other plugins (#35, #39, #47, #54, #64, #77, #80, #96, #97, #98, #113, #156)
- The footer was rebuilt with JavaScript, which broke on other languages and on Cloudflare (#44, #59, #87, #120)
- The form to add links in the admin was replaced by a copy, so fields of other plugins were missing (#25, #53, #63, #111,
  #138)
- The homepage did not work when YOURLS is installed in a subfolder (#66, #89, #123)
- The new short link was not always shown (#114)
- Visitors could not open statistics that are public (#55)
- Unreadable colours on the Tools page in the dark theme (#76), and share boxes that were cut off (#70)
- Links without `https://` were refused (#126, #132)
- Pasted links and keywords were shown in capitals (#48, #115, #157)
- The copy button did nothing on sites without https (#124)
- The buttons of a link went blank while you edit it
- reCAPTCHA v3 ignored the score, and did not work in China (#50, #71, #109)
- Two visitors who shortened a link at the same moment could get a database error
- Charts and map on the statistics page kept a white background in the dark theme
- Shortening two links within 15 seconds (`YOURLS_FLOOD_DELAY_SECONDS`) ended in a bare error page

### Security

- The homepage form is protected against cross-site request forgery, and the reCAPTCHA action is checked (#161)
- Everything from settings and visitors is escaped (#161)
- The captcha secret is never sent to the browser
- The npm build chain is gone, and with it all known vulnerabilities in its packages (#155, #159, #160 and the Dependabot
  pull requests)

### Pull requests of Sleeky

Nothing was merged as is, because the files they change no longer exist. What they fix or add is in this version: #48, #154,
#155, #156, #157, #158, #159, #160, #161 and the Dependabot updates.

### Not included

- Support for the `urlads` plugin (#121)
- A minimal statistics page (#73, #74). The normal one has the theme.

## 2.6.0 and older

See the [releases of Sleeky](https://github.com/Flynntes/Sleeky/releases).
