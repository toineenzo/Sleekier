### The homepage says "Activate the Sleekier plugin"

`index.php` is in place, but the plugin isn't active. Go to **Manage Plugins** in the admin.

### The homepage is not the one of Sleekier

The plugin Link Front Page shows its own homepage as long as it is on. Not using it? Then `index.php` is missing from the YOURLS folder, or your server prefers an `index.html`. Remove or rename that file.

### Something in the admin looks wrong or doesn't work

Set **Admin theme** to *Original YOURLS look*. Does the problem stay? Then it isn't the theme: deactivate your other
plugins one by one. Is it gone? Please [open an issue](https://github.com/toineenzo/Sleekier/issues) with a screenshot and
the names of your other plugins.

### I can't delete a plugin

The button to delete is only there for inactive plugins, so deactivate it first. It is also missing when your YOURLS is
public (`YOURLS_PRIVATE` is `false`), because everyone could use it then. If Sleekier says it could not delete the folder,
the files belong to another user on the server: delete the folder in `user/plugins/` yourself.

### "This page was open for too long"

The form contains a code that expires after a while and belongs to a cookie. Shorten again. Do you see this every time?
Then your browser blocks cookies, or a cache stores your homepage. Exclude the homepage from it, for example in Cloudflare or a caching plugin of your server.

### "Your own short link contains characters that are not possible here"

By default YOURLS only allows lowercase letters and numbers. For capitals too, set `YOURLS_URL_CONVERT` to 62 in
`user/config.php`. For hyphens, activate the plugin *Allow Hyphens in Short URLs* that comes with YOURLS.

### "The spam check did not succeed"

Check that both keys belong to the chosen captcha and to your domain. Your server must also be able to reach the captcha service.
For Google you need v3 keys. For Cap, enter the address of the server without the site key.

Does it stop you on the login page? See *I can't get into the admin anymore*.

### An image can't be uploaded

- *could not write to…*: make the `user` folder writable for the web server, or enter the address of an image.
- *too large*: the maximum is 2 MB. `upload_max_filesize` and `post_max_size` in PHP can be lower.

### A visitor sees "Too many URLs added too fast"

That is the flood protection of YOURLS. Change `YOURLS_FLOOD_DELAY_SECONDS` in `user/config.php`.

### The Admin link on the homepage

It is one of the **Footer links**. Remove that line if you don't want it.

### I can't get into the admin anymore

Rename the folder `user/plugins/sleekier`. YOURLS then runs without it.

Is it because of the captcha, for example because your Cap server is down? Log in, give the folder its old name, activate
Sleekier again and turn off the captcha on the login page before you log out.
