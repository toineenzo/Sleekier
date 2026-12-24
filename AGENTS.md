# Sleekier

Homepage and admin theme for YOURLS, as one plugin. Fork and successor of Flynntes/Sleeky. Plain PHP, CSS and JavaScript:
no Composer, npm, Sass or build step, and please keep it that way.

## Layout

`index.php` goes in the YOURLS root, `sleekier/` in `user/plugins/`. Keep `sleekier/` in the root of the repository: Plugin
Manager for YOURLS updates from the source code and doesn't look deeper.

| Path | What |
| --- | --- |
| `index.php` | Homepage entry point, only calls `sleekier_home()` |
| `sleekier/plugin.php` | Plugin header and all hooks into the admin |
| `sleekier/settings.php` | List of settings, validation, storage, uploads, import of old Sleeky settings |
| `sleekier/settings-page.php` | The settings form |
| `sleekier/delete-plugin.php` | Deleting plugins on the Plugins page |
| `sleekier/home.php` | Homepage: modes, shortening, HTML |
| `sleekier/captcha.php` | Captcha on the homepage and the login page |
| `sleekier/assets/` | CSS, JavaScript, fonts, logos. `qrcode.js` is third-party, don't edit it |
| `sleekier/languages/` | Translations, one PHP array per language |
| `docs/wiki/` | The GitHub wiki, published by a workflow. Update it when a setting changes |
| `tests/smoke.sh` | All tests: installs YOURLS in Docker and uses it with curl |

## Commands

```bash
tests/smoke.sh                             # PHP 8.6, port 8099, about a minute
PHP_VERSION=8.1 PORT=8097 tests/smoke.sh   # can run at the same time
KEEP=1 tests/smoke.sh                      # keep http://localhost:8099/s/ running, admin / admin
```

Run both PHP versions before you call something done. The tests do not look at the design: check visual changes in a
browser, in light and dark, and at a width of 390 pixels.

## Rules

- **No output and no login check while the plugin loads.** YOURLS also loads plugins for redirects and the API. Print only
  inside HTML hooks such as `html_head`. Use `sleekier_is_logged_in()`, not `yourls_is_valid_user()`: that one redirects.
  Most bugs in the original Sleeky came from this.
- **Style the YOURLS markup, don't replace it.** Other plugins add fields to the same forms.
- **A new setting** goes in `sleekier_fields()`. The form, validation and default follow from it.
- **Escape on output** with `yourls_esc_attr()` or `yourls_esc_html()`. Only values with type `colour`, `font` or
  `choice` go into CSS, because `sleekier_clean()` restricts what those can be.
- **Forms need a nonce.** Never create links on a GET request.
- **URLs:** stored values that start with `/` are relative to the YOURLS address, use `sleekier_url()`. YOURLS may run in a
  subfolder, the tests do so on purpose.
- **Colours in `admin.css`** use `light-dark()` and the variables at the top. Text on the accent colour uses `--on-accent`.
- PHP 8.1 is the minimum. Interface text is English, in plain words, inside `sleekier__()`. Add the translation to every file
  in `sleekier/languages/`, the tests check that. Never translate or override texts of YOURLS itself.
- Leave the version number, tags and releases to the maintainer. Don't edit `.github/workflows/pullfrog.yml`.
- Keep the credits to Sleeky and Flynn Tesoriero in the README, license and plugin header.
