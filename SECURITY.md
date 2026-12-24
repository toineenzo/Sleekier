# Security

Please do not open a public issue for a security problem. Report it privately through
[Security > Report a vulnerability](https://github.com/toineenzo/Sleekier/security/advisories/new).

Describe what an attacker can do, how to reproduce it, and which versions of Sleekier, YOURLS and PHP you used.

Only the newest version gets fixes. Problems in YOURLS itself belong [there](https://github.com/YOURLS/YOURLS/security).

## Good to know

- With the default settings, everyone who can open your homepage can create short links. Turn on
  *Only logged-in users can shorten links* or a captcha if you do not want that.
- That setting is about the homepage. The API and admin are protected by `YOURLS_PRIVATE` in your YOURLS config.
- Uploaded images go to `user/sleekier/`. Only PNG, JPG, GIF, WebP and ICO are accepted. SVG is not, because it can contain
  scripts.
- The captcha secret is stored in the YOURLS database, unencrypted like all YOURLS options.
- The captcha on the login page only counts after someone passed it there once, so wrong keys can't lock out the owner. The API
  has no captcha.
