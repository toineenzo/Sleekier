There is no build step. With Docker and Bash you can start a test site and run all tests:

```bash
git clone https://github.com/toineenzo/Sleekier.git
cd Sleekier
KEEP=1 tests/smoke.sh
```

Then open <http://localhost:8099/s/> and log in with `admin` / `admin`.

- [CONTRIBUTING.md](https://github.com/toineenzo/Sleekier/blob/master/CONTRIBUTING.md): how to contribute and release
- [AGENTS.md](https://github.com/toineenzo/Sleekier/blob/master/AGENTS.md): how the code is organised, and its rules

## What runs automatically

| Workflow | When | What |
| --- | --- | --- |
| CI | Pull requests, `master`, and weekly with the newest YOURLS | Syntax check and all tests on PHP 8.1 and 8.6 |
| Release | A tag like `v2.7.0` | Checks the version, tests, and publishes a ZIP |
| Wiki | Changes in `docs/wiki` on `master` | Updates this wiki |
| Dependabot | Monthly | Updates for the workflows and test images |
