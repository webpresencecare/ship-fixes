# Security

## Reporting a vulnerability

**Please do not report security issues in public GitHub issues, pull requests, discussions or support forums.**

Report a vulnerability privately through GitHub: [Report a vulnerability](https://github.com/webpresencecare/ship-fixes/security/advisories/new) (the Security tab of this repository). Only I can read it. I reply as soon as I can and publish a fix before the problem is made public.

Soon, Ship Fixes will also take part in Patchstack's vulnerability disclosure program; this page will then link it.

## What happens next

1. I confirm that I received your report, and we discuss it in the private advisory.
2. I fix a valid report within 30 days and tell you when the fixed version is released.
3. I publish the advisory after the fix is released, with a CVE where it applies, and credit you if you wish.

## Supported versions

Only the latest release receives security fixes. Releases are published in this repository's GitHub releases; the plugin does not update itself, so a new release is installed by hand.

## Scope

In scope: the code in this repository, as released. Out of scope: WordPress core, the Gutenberg plugin, FluentCRM and other third-party plugins and themes (report to their maintainers), and issues that need an administrator account to exploit against their own site, unless they cross a site boundary they should not.

## Release checklist

Before tagging a release, go through every point for the code that changed since the last release. Tick it, or write "not relevant" next to it. Every REST route is registered in `includes/class-rest.php` with a permission callback; the REST tests (`tests/phpunit/RestTest.php`) call them as a visitor and as users without the right capability.

### Access control

1. [ ] **Who the user is** comes only from WordPress (`get_current_user_id()`), never from a cookie, header or parameter of the request (no `X-Forwarded-For`, no "previous user" cookie).
2. [ ] **No route without a real check**: every REST route has a permission callback that checks a capability (`manage_options` for a site, `manage_network_options` for the network); no `wp_ajax_nopriv_`; a nonce is never the only check.
3. [ ] **Post types and IDs from the request** (`post_type`, `include`, `post_id`, `blog_id`) are checked: the type is one the route serves, the post is readable by this user.
4. [ ] **Drafts, private and future posts** never listed or counted for people who may not read them (`'perm' => 'readable'`, or a capability check per post).
5. [ ] **Password-protected posts**: no content, excerpt or rendered blocks without `post_password_required()`.
6. [ ] **No shared cache across users**: nothing cached while a privileged user is logged in and served to visitors; pages with a visitor's own data are not cached (`nocache_headers()`, and the cache plugin's own call).
7. [ ] **Network actions** (plugins, themes, users, network options, other sites) need network capabilities, not `manage_options`; `switch_to_blog()` only to a site where the user has the rights.
8. [ ] **Roles and capabilities** never changed from a request (no `add_user_to_blog()`, `add_cap()` or user meta written for the asking user without a check).

### Files and requests

9. [ ] **No PHP file does work when called directly**: every file starts with the `ABSPATH` guard; none loads `wp-load.php`.
10. [ ] **No protection by `.htaccess`** (many servers ignore it): no private files in uploads, no guessable names.
11. [ ] **Requests to other servers** only through `wp_safe_remote_*()`, with a timeout and no redirects followed; an address that comes from a request (such as the Amazon SNS fix's) only after its host, scheme and signature are checked, and only when the owner switched the fix on; the answer is never sent back as it came.
12. [ ] **TLS checks on**: no `sslverify => false`, no `CURLOPT_SSL_VERIFYPEER` off.
13. [ ] **Secrets** (keys, tokens) never in JavaScript, REST answers, logs or URLs; compared with `hash_equals()`.
14. [ ] **Redirects** with `wp_safe_redirect()`.
15. [ ] **Output escaped**: block attributes, meta, remote content through `esc_*()` or `wp_kses*()`.

### Loading and performance

16. [ ] **Nothing too early**: no `current_user_can()`, `wp_get_current_user()` or `is_user_logged_in()` in filters that can run before `plugins_loaded`; translations from `init`.
17. [ ] **No work on every request**: no writes, remote calls or upgrades while plugins load; no sessions or cookies for visitors; assets only where they are used.
18. [ ] **No unbounded growth**: transients expire; large options are not autoloaded.
19. [ ] **Cron**: the `cron_schedules` filter adds to the list, never replaces it; jobs run on every site that needs them.
20. [ ] **No `wp_cache_flush()`** (it empties the whole network's cache): delete the plugin's own keys.

### PHP and standards

21. [ ] **PHP 8.4, 8.5 and 8.6 clean**: no implicitly nullable parameters (`Type $x = null`), no dynamic properties, nothing deprecated.
22. [ ] **No call home**: no telemetry; every outside request on the owner's opt-in, listed in the README (Outside services).
23. [ ] **Personal data**: none kept; if a fix ever keeps some, a retention, and the privacy exporter and eraser cover it.

### Checks on the release build

- [ ] Every PHPUnit test passes, multisite and single site (`vendor/bin/phpunit`, `vendor/bin/phpunit -c phpunit-single.xml.dist`).
- [ ] **Plugin Check** on the unpacked release zip (`bin/build-zip.sh`, then `wp plugin check <slug>` with the Plugin Check plugin): no error; each warning fixed or explained.
- [ ] **Attack surface scan** of the unpacked release zip: every new route, superglobal, remote request, file write and SQL query in the list is one you expected.
