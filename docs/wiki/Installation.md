## What you need

- A working [YOURLS](https://yourls.org) 1.10 or newer
- PHP 8.1 or newer
- A way to copy files to your server, such as SFTP

## Install

1. Download `sleekier-….zip` of the [latest release](https://github.com/toineenzo/Sleekier/releases/latest) and unpack it.
2. Copy `index.php` and the `user` folder into the folder where YOURLS is installed, the one that contains
   `yourls-loader.php`. Choose *merge* if your program asks what to do with the existing `user` folder.
3. Log in to the YOURLS admin, open **Manage Plugins** and click **Activate** next to Sleekier.
4. Open **Sleekier** in the menu and set it up. All options are explained under [[Settings]].

The result looks like this:

```
your YOURLS folder
├── index.php               ← from Sleekier
├── yourls-loader.php
└── user
    ├── config.php          ← yours, stays as it is
    └── plugins
        └── sleekier        ← from Sleekier
```

If there already was an `index.php`, you had another homepage. Keep a copy of it before you replace it.

### With Plugin Manager

[Plugin Manager](https://github.com/gioxx/YOURLS-PluginManager) installs plugins from the YOURLS admin. Upload
`sleekier-plugin-….zip` there, the one with only the plugin, and activate Sleekier.

A plugin can't put a file in the folder of YOURLS itself. So if you want the homepage of Sleekier too, copy
[index.php](https://github.com/toineenzo/Sleekier/blob/main/index.php) there yourself.

### Only the admin theme

Copy `user` and skip `index.php`. The homepage settings then have no effect.

### Uploading images

Images you upload on the settings page go to `user/sleekier/`. The web server needs permission to create that folder. If
it can't, the settings page tells you. You can also enter the address of an image that is already online.

### Language

Sleekier follows `YOURLS_LANG` in `user/config.php`. It has its own texts in English, Dutch (`nl_NL`), German (`de_DE`),
French (`fr_FR`) and Spanish (`es_ES`). The rest of the admin is translated by the
[translation of YOURLS](https://github.com/YOURLS/awesome#translations) that you installed, Sleekier doesn't change it.

## Update

Repeat steps 1 and 2 and replace the existing files. Your settings are in the database and your uploaded images in
`user/sleekier/`, outside the plugin folder. Both stay.

### With Plugin Manager

Link Sleekier to `https://github.com/toineenzo/Sleekier` in the list of Plugin Manager and use its update button. Or upload
the new `sleekier-plugin-….zip`. That switches Sleekier off, so activate it again afterwards. Until then the homepage says
it is unavailable.

- This works for versions after 3.0.0. Plugin Manager says it updated 3.0.0, but changes nothing. If you tried, first delete
  the folder it left behind, `user/plugins/toineenzo-Sleekier-…`.
- Don't install from the GitHub address if you already have Sleekier. That adds a second copy in the folder `Sleekier`.

## Remove

Deactivate Sleekier under **Manage Plugins**. Then delete `index.php`, `user/plugins/sleekier/` and, if it is there,
`user/sleekier/` with your uploaded images.
