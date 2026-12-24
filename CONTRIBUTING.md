# Contributing

Bug reports, ideas and pull requests are welcome.

## Reporting a bug

Mention your YOURLS, PHP and Sleekier version (the first and last are in the admin footer), and which other plugins are
active. Check whether the problem goes away when you deactivate Sleekier or set **Admin theme** to *Original YOURLS look*.

## Changing the code

You only need Docker and Bash. There is no build step: what is in the repository is what runs.

```bash
KEEP=1 tests/smoke.sh
```

This installs YOURLS with Sleekier, runs all tests, and leaves the site running at <http://localhost:8099/s/>
(log in with `admin` / `admin`). Run it again after a change. Without `KEEP=1` it cleans up after itself.
`PHP_VERSION=8.1 PORT=8097 tests/smoke.sh` tests another PHP version, also at the same time.

[AGENTS.md](AGENTS.md) describes how the code is organised and which rules it follows. They apply to people too.

## Pull requests

- One subject per pull request, against `main`.
- Add a check to `tests/smoke.sh` for new behaviour and for bugs you fix.
- Add screenshots when something looks different, in light and dark.
- Add a line to `CHANGELOG.md` under *Unreleased*.
- Leave the version number alone. The maintainer changes it when releasing.

## Releasing (maintainer)

1. Change the version in the header and in `SLEEKIER_VERSION` in `sleekier/plugin.php`.
2. Rename *Unreleased* in `CHANGELOG.md` to that version. This part becomes the text of the release.
3. Merge, then push a tag: `git tag v3.1.0 && git push origin v3.1.0`.

The release workflow checks the version, runs the tests and publishes the release with two ZIP files: the plugin with
`index.php`, and only the plugin.
