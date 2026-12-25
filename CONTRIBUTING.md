# Contributing to Ship Fixes

Thank you for looking. Ship Fixes is young, written with AI help, and I maintain it mostly alone: reviews from human developers are the most useful contribution right now.

## Ways to help

- **Review the code**: security, performance, accessibility, WordPress best practices, multisite edge cases. Open an issue describing what you found, with file and line.
- **Test on your setup**, especially what I do not test daily: single sites and subdomain networks, Nginx, object caches, sites with and without the Gutenberg plugin, YouTube links in forms I have not met, Page List blocks inside Navigation menus, FluentCRM with Amazon SES in the AWS European Sovereign Cloud.
- **Report bugs**: what you did, what you expected, what happened, WordPress and PHP versions, the fixes switched on, other active plugins, and anything in `debug.log`.
- **Suggest fixes**: open an issue first. Each fix is a small stopgap for something WordPress core or another plugin lacks, and says when it is no longer needed, so the first question is often "can core or that plugin already do this, or will it soon?".

**Security issues are never reported in public issues.** See [SECURITY.md](SECURITY.md).

## Before a pull request

Please open an issue first, so we can agree on the approach. Then:

- Target WordPress 7.1+ and PHP 8.4+.
- Never modify WordPress core or third-party plugins: hooks, filters and public APIs only.
- A new fix follows [README.md](README.md), Adding a fix: its own class, switched on or off, with tests.
- Follow the naming conventions (prefix `ship_fixes`, constants `SHIP_FIXES_*`, `Ship\Fixes` namespace, `ship-fixes` text domain).
- All user-facing strings translatable, US English, `sprintf` with numbered placeholders and `/* translators: */` comments.
- No external request without the site owner's opt-in; no telemetry; no custom tables.
- Check capabilities on the target site for every cross-site action; nonces; sanitize input, escape output.

## Checks

Every pull request must pass the repository's CI (`.github/workflows/ci.yml`). [README.md](README.md) says what it runs and how to run the same checks locally.

## AI-assisted contributions

My own work is written with Claude Code and says so in each commit (`Co-Authored-By`). If you use AI tools, please say so in your pull request too. Either way, you are responsible for having read, run and understood what you submit.

## License

By contributing, you agree that your contribution is licensed under GPL-2.0-or-later, like the rest of the project.
