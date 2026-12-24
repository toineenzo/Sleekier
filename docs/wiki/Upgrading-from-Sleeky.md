Sleeky consisted of a frontend and a backend. Sleekier is one plugin with one `index.php`.

1. Make a backup of your YOURLS folder.
2. Deactivate **Sleeky Backend** under **Manage Plugins**.
3. Follow [[Installation]]. Replace the old `index.php`, and leave the `frontend` folder for now.
4. Open **Sleekier** in the admin menu. The values from `frontend/config.php` and your light or dark theme are already
   filled in. Check them and click **Save settings**.
5. Delete the `frontend` folder and `user/plugins/sleeky-backend`. Sleekier no longer needs them.

## What comes along

| In `frontend/config.php` | In Sleekier |
| --- | --- |
| `title`, `shortTitle`, `description` | Browser title, Site name, Homepage text |
| `logo`, `favicon`, `backgroundImage` | The same. Sleekier has its own images instead of the ones that came with Sleeky |
| `colour` | Accent and Homepage background |
| `$footerLinks` | Footer links |
| `requireAuth` | Only logged-in users can shorten links |
| `enableCustomURL` | Let visitors choose their own short link |
| `enableRecaptcha` and the v3 keys | Captcha: Google reCAPTCHA v3 |

Is your logo in the `frontend` folder? Upload it on the settings page before you delete that folder.

## What is different

- **Shortening through the address of the homepage** (`/?url=https://…`) and JSONP no longer work. Any website could use
  them to create links on behalf of your visitors. Use the [YOURLS API](https://yourls.org/docs/guide/advanced/api).
- **Changes in Sleeky's own files**, such as Sass, are not carried over. Most of them are now a setting.
- **The minimum** is YOURLS 1.10 and PHP 8.1.
