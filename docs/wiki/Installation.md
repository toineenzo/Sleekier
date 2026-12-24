## What you need

- A working [YOURLS](https://yourls.org) 1.10 or newer
- PHP 8.1 or newer
- A way to copy files to your server, such as SFTP

## Install

1. Download the [latest release](https://github.com/toineenzo/Sleekier/releases), or
   [the current code](https://github.com/toineenzo/Sleekier/archive/refs/heads/master.zip) if there is no release yet.
   Unpack it.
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

### Only the admin theme

Copy `user` and skip `index.php`. The homepage settings then have no effect.

### Uploading images

Images you upload on the settings page go to `user/sleekier/`. The web server needs permission to create that folder. If
it can't, the settings page tells you. You can also enter the address of an image that is already online.

## Update

Repeat steps 1 and 2 and replace the existing files. Your settings are in the database and stay.

## Remove

Deactivate Sleekier under **Manage Plugins**. Then delete `index.php`, `user/plugins/sleekier/` and, if it is there,
`user/sleekier/` with your uploaded images.
