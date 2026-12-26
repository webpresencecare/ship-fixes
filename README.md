# Ship Fixes

Small fixes and stopgaps for my sites, each one switched on or off: the Table of Contents block without the Gutenberg plugin, YouTube videos in privacy-enhanced mode, FluentCRM bounces through Amazon SES in the AWS European Sovereign Cloud, and a levels setting on the Page List block.

## What it does

A fix is one small, separate thing, switched on or off in the settings. Fixes are stopgaps: each one says when it is no longer needed.

- **Table of Contents block** (`core/table-of-contents`, on by default): the block of the Gutenberg plugin, for sites without that plugin. WordPress 7.2 ships the block's code but does not register it while it is experimental, so content written with the Gutenberg plugin shows no table of contents (and "unsupported block" in the editor) once that plugin is gone. The fix registers the block under WordPress's own name, so that content keeps working, and only when nothing else registered it: the Gutenberg plugin, or later WordPress itself, win. The block and its rendering follow Gutenberg 24.4.1 (`packages/block-library/src/table-of-contents`, GPL-2.0-or-later); see "Updating the Table of Contents block" below. No longer needed when WordPress registers the block itself.
- **YouTube privacy-enhanced mode** (`youtube_no_cookie`, on by default): every YouTube link in an Embed block plays from `www.youtube-nocookie.com/embed/` (YouTube's "privacy-enhanced mode"): youtu.be, youtube.com `watch` (`v` anywhere in the query), `/embed/`, `/shorts/`, `/live/`, playlists, and youtube-nocookie.com `/embed/` links; http or https, with or without `www.` or `m.`. WordPress's own oEmbed makes the player (a request from the server to YouTube's oEmbed service, the answer cached in the post's `_oembed_*` meta), so the player keeps the video's real title; the fix only rewrites the player's address on output (`WP_HTML_Tag_Processor`): host moved to youtube-nocookie.com, the link's start time added as `start=<seconds>` (from `t=2117s`, `t=2117`, `t=35m17s`, `t=1h2m3s`, `start=`, or `#t=`), share-tracking parameters (`si`, `feature`, `pp`) left out. Hooks: `embed_oembed_html` (front end, cached and fresh answers: players cached before the fix change too, no cache to empty), `rest_request_after_callbacks` on the oEmbed proxy (editor preview, also its own cached answers; refusals stay as they are), `oembed_providers` and `oembed_fetch_url` (`/embed/` links, which WordPress has no provider for, are asked about as the video's `watch` or `playlist` link). The caches keep YouTube's answer as it came: switched off, the players are shown as WordPress makes them. When YouTube cannot answer (offline, video removed), a player written here with a generic title (`embed_maybe_make_link`; in the editor, instead of the proxy's "cannot embed"). A hidden variation of the Embed block (`src/admin/youtube-no-cookie`, `registerBlockVariation()`, no inserter item) matches youtube-nocookie.com links, so a pasted one becomes a responsive YouTube embed as youtube.com links do (WordPress's own variation does not know that host). No new block: posts keep WordPress's Embed block.
- **Amazon SNS subscriptions from the AWS European Sovereign Cloud for FluentCRM** (`fluentcrm_sns_eu`, off by default; only does something where FluentCRM runs): FluentCRM (3.3.5) confirms the Amazon SNS subscription of its SES bounce address only when the subscription address is on an `sns.<region>.amazonaws.com` host (`ExternalPages::confirmSesSubscription()`). The Sovereign Cloud's SNS hosts end in `.amazonaws.eu` (`sns.eusc-de-east-1.amazonaws.eu`), so FluentCRM answers "success" without confirming, and no bounce or complaint ever arrives (the notifications themselves are read fine once the subscription exists). The fix runs on `init` at priority 98, just before FluentCRM's own handler (99), on FluentCRM's bounce address (`?fluentcrm=1&route=bounce_handler&provider=ses&verify_key=...`), for a `SubscriptionConfirmation` message only: FluentCRM's bounce key must match (`_fc_bounce_key`), the `SubscribeURL` and the `SigningCertURL` must be https on an `sns.<region>.amazonaws.eu` host (no user, password or port; the certificate a `.pem`), and the message's signature must verify (SignatureVersion 1, SHA1, or 2, SHA256, over AWS's canonical fields). Then it fetches the `SubscribeURL` once (`wp_safe_remote_get()`, no redirects). It answers nothing itself: FluentCRM goes on and answers as always. Notifications and `.amazonaws.com` addresses are left to FluentCRM. Each site of a network has its own FluentCRM, bounce key and switch. The signing certificate is kept a day per site (transient `ship_fixes_sns_cert_<md5 of its address>`). No longer needed when FluentCRM accepts `.amazonaws.eu` hosts (see Upstream).
- **Levels in the Page List block** (`page_list_depth`, off by default): WordPress's Page List block (`core/page-list`) gets a `depth` attribute (number, default 0 = every level, as WordPress) and a "Levels to display" control in its sidebar (`src/admin/page-list-depth`: `blocks.registerBlockType` and `editor.BlockEdit` filters, a ToolsPanel with a RangeControl, 0 to 10). On the site no HTML is read or changed: WordPress's render callback of the block is wrapped (`register_block_type_args`), so it applies wherever the block renders, inside Navigation and Submenu blocks too; for a block with a limit, a `get_pages` filter drops the pages deeper than the limit below the block's parent page (or the top) from the one `get_pages()` call the block makes, and is removed when the callback returns. WordPress's own markup (submenus, `has-child`, toggles) stays. The editor's list is drawn by WordPress in the browser and keeps every level. No longer needed when WordPress's Page List block has a depth setting.
- **Settings** (site by site): on a single site, or activated on some sites of a network, each site's Settings, Ship Fixes, for its administrators (`manage_options`): one switch per fix. Activated for the whole network, also Network Admin, Settings, Ship Fixes (`manage_network_options`): the fixes for every site, and whether site administrators may decide for their own site (otherwise their screen goes). Where they may, what a site saved wins over the network's choice. DataForm screens (React, `src/admin/settings`) saving through the plugin's REST routes.
- **Uninstall**: removes the settings from every site. The plugin keeps nothing else (a signing certificate kept by the Amazon SNS fix expires within a day).

## Adding a fix

1. Its class in `includes/` (`class-<name>.php`, a static `init()` that adds its hooks; it is only called where the fix is on).
2. An entry in `Fixes::FIXES` (`includes/class-fixes.php`): ID in snake_case, class, default.
3. Its label and description in `Fixes::texts()`. The settings screens, the REST routes and the stored options follow from the list.
4. Tests, and a line above and in `readme.txt`.

## Updating the Table of Contents block

The block changes in Gutenberg while it is experimental. To follow a newer Gutenberg release, compare `packages/block-library/src/table-of-contents` at that tag with `src/blocks/table-of-contents` (editor) and `includes/class-table-of-contents.php` (rendering, from the block's `index.php`). Differences kept on purpose: this plugin's text domain; the select of `@wordpress/components` instead of `@wordpress/ui` (WordPress 7.2 does not provide that package to plugins); the browser's parser instead of `__unstableStripHTML`; methods of a class instead of the `block_core_table_of_contents_*` functions (WordPress's own names); TypeScript files written as JavaScript. Saved content is a contract: the block name, its attributes (`onlyIncludeCurrentPage`, `maxLevel`, `ordered`) and the deprecation for posts saved with a list (`deprecated.js`).

## Upstream

The Amazon SNS fix is a stopgap for FluentCRM, to be removed once a FluentCRM release accepts the hosts. What a fix there needs:

> FluentCRM 3.3.5, `ExternalPages::confirmSesSubscription()`: the host check `/^sns(-fips)?\.[a-z0-9-]+\.amazonaws\.com(\.cn)?$/` refuses SNS in the AWS European Sovereign Cloud (`sns.eusc-de-east-1.amazonaws.eu`), so SES bounce subscriptions there are never confirmed while the handler answers "success". Accepting `\.amazonaws\.eu` too (and ideally verifying the SNS signature) would fix it.

## Translations

`languages/` holds the template of the plugin's texts (`ship-fixes.pot`, see Development) and the plugin's own translations, which WordPress loads from the `Domain Path` header (translations from translate.wordpress.org win). After changing a `.po` file, with WP-CLI in the plugin folder: `wp i18n make-mo languages`, `wp i18n make-php languages`, for the strings of the block editor scripts (`#: build/admin/<script>.js` in the `.po`) `wp i18n make-json` from a copy of the `.po` in another folder with `languages` as destination (it removes those strings from the file it reads), then `node bin/guard-build.mjs languages` (the direct access guard on the `.l10n.php` file).

## Data model

| Kind | Name | Notes |
|---|---|---|
| Option (each site) | `ship_fixes_settings` | Fix ID => bool, only the fixes the site decided on (autoloaded: read on every request). |
| Network option | `ship_fixes_network` | Network-wide only: fix ID => bool, and `site_overrides` (bool, default true). |
| Fix IDs | `table_of_contents`, `youtube_no_cookie`, `fluentcrm_sns_eu`, `page_list_depth` | The first two default on, the others off. |
| Transient (each site) | `ship_fixes_sns_cert_<md5>` | Amazon SNS signing certificate (PEM), one day. |
| oEmbed provider | `#^https?://((m\|www)\.)?youtube(-nocookie)?\.com/embed/#i` | YouTube's oEmbed service, for `/embed/` links. |
| Translations | `languages/ship-fixes-fr_FR*` | French (the texts of the fixes since 0.3.0); `.po` source, `.mo` and `.l10n.php` compiled, one `.json` for the Page List control (`ship-fixes-fr_FR-<md5 of build/admin/page-list-depth.js>.json`). |
| Block | `core/table-of-contents` | WordPress's own name, registered only when missing. Attributes `onlyIncludeCurrentPage` (bool), `maxLevel` (number), `ordered` (bool); context `postId`, `postType`; rendered on the server. |
| REST | `ship-fixes/v1/settings`, `ship-fixes/v1/network-settings` | GET and POST; the site's for its administrators where sites may decide, the network's for network administrators when network-wide. |
| Block attribute | `core/page-list` `depth` | Number, default 0 (every level); declared in the editor where the Page List fix is on (WordPress passes it to the render callback on the site). |
| Script handles | `ship-fixes-settings`, `ship-fixes-youtube-no-cookie`, `ship-fixes-page-list-depth` (block editor), the block's `wp-block-table-of-contents-editor` | From `build/`. |

## Privacy

No personal data, no cookies, nothing kept in the visitor's browser. Requests to other sites: see Outside services.

## Outside services

Amazon SNS (Amazon SNS fix for FluentCRM, only when it is on and Amazon sends a subscription confirmation to FluentCRM's bounce address): the server fetches the signing certificate and the subscription address that Amazon's message names, both on `sns.<region>.amazonaws.eu`. Nothing is sent but the request itself.

YouTube (YouTube privacy-enhanced mode fix): the server asks YouTube's oEmbed service for the player and title of each YouTube link, as WordPress itself does (the link and the site's address, nothing about visitors; cached). Visitors' browsers load the players from youtube-nocookie.com.

## Development

The block and the admin screens are built with `@wordpress/scripts` (`src/` into `build/`, committed: the release zip ships it as built and tested). The blocks build also writes `build/blocks/blocks-manifest.php` (`--blocks-manifest`), so WordPress reads one PHP file instead of a `block.json` per block. Block icons come from `@wordpress/icons`. Front-end behavior, when a fix needs some, uses the Interactivity API, never plain DOM scripts or jQuery. DataForm (`@wordpress/dataviews/wp`) is bundled: WordPress does not provide it. After every build, `bin/guard-build.mjs` adds the direct access guard to the generated PHP files (`*.asset.php`, `blocks-manifest.php`); `bin/build-zip.sh` refuses a build without it. After every build, `bin/third-party-notices.js` writes `build/third-party-notices.txt`: the npm packages whose code webpack put into the built files (`webpack.config.js` adds that list to wp-scripts' own configuration), each with its version, license and license text.

```
npm install
npm run format
npm run build
npm run lint:js
npm run lint:style
```

PHP checks (`composer install` brings the tools):

```
vendor/bin/phpcs --standard=phpcs.xml.dist
vendor/bin/phpstan analyse -c phpstan.neon.dist
bash bin/install-wp-tests.sh /tmp/wp-tests           # the newest WordPress release and its test library (WP_BUILD=nightly: the nightly); DB_NAME, DB_USER, DB_PASSWORD, DB_HOST
export WP_TESTS_DIR=/tmp/wp-tests/develop/tests/phpunit WP_TESTS_CONFIG_FILE_PATH=/tmp/wp-tests/wp-tests-config.php
vendor/bin/phpunit                              # multisite
vendor/bin/phpunit -c phpunit-single.xml.dist   # single site
```

PHPUnit runs on its own test database, never on a site's data.

**Browser tests.** The Playwright tests in `tests/e2e/` are not run on GitHub, and nothing in this repository installs or configures Playwright. To run them you need `@playwright/test` and `@axe-core/playwright` installed yourself; a Playwright configuration of your own (`testDir` this folder, `baseURL` the main site's address, and the stored login of a network administrator); and WP-CLI (`wp`) on the same machine, working on that network. The tests read one environment variable, `E2E_WP_PATH` (the WordPress folder; without it WP-CLI finds WordPress from the folder the tests run in). They expect a WordPress multisite used for tests, never a live one, in English, with Ship Fixes active for the whole network or on the main site only (the tests of the network screen are skipped then), nothing else that registers the Table of Contents block (the Gutenberg plugin not active), and a server that can reach YouTube's oEmbed service: the YouTube test asks it for the videos' titles, while the browsers load nothing from YouTube. They work on the main site: they create and delete their own posts, and put back the plugin's settings of the site and of the network.

**Translations.** `languages/ship-fixes.pot` is the template translators start from, made with WP-CLI from the PHP files and the built scripts. Refresh it after `npm run build` when texts have changed, from the plugin's folder:

```
wp i18n make-pot . languages/ship-fixes.pot --exclude=node_modules,vendor,tests,src,bin,stubs,dist --headers='{"Report-Msgid-Bugs-To":"https://github.com/webpresencecare/ship-fixes/issues"}'
```

The French files of `languages/` are described under Translations, above.

**On GitHub** (`.github/workflows/ci.yml`, every push to `main` and every pull request): php -l on PHP 8.4 and 8.5, PHPCS, PHPStan (PHP 8.4), JavaScript and style lint with a fresh build equal to the committed `build/`, PHPUnit multisite and single site on PHP 8.4 and 8.5, each against the newest WordPress release and the nightly (`bin/install-wp-tests.sh`). Playwright stays local (it needs a running network). Wait for the green tick on the commit before tagging a release: a tag `vX.Y.Z` builds `<slug>.zip` (`bin/build-zip.sh`) and publishes the release.

## Security

Please report vulnerabilities privately, never in a public issue: see [SECURITY.md](SECURITY.md).

## Contributing

Reviews, tests and issues are welcome: see [CONTRIBUTING.md](CONTRIBUTING.md).

## License

GPL-2.0-or-later. The built scripts contain code of npm packages under their own licenses (most of them MIT): `build/third-party-notices.txt`, also in the release zip, names each one with its version and its license text.
