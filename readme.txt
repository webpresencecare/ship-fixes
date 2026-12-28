=== Ship Fixes ===
Contributors: patricia70
Tags: block, table of contents, youtube, privacy, page list
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.4
Stable tag: 0.5.8
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Small fixes, each switched on or off: Table of Contents block, YouTube privacy-enhanced mode, SES bounces in the EU Sovereign Cloud, Page List levels.

== Description ==

Ship Fixes holds small fixes and stopgaps, each one switched on or off in its settings.

* **Table of Contents block**: the Table of Contents block of the Gutenberg plugin, for sites without that plugin. Posts written with the block keep their table of contents, and the block stays in the editor. It steps aside when the Gutenberg plugin or WordPress itself provides the block.
* **YouTube privacy-enhanced mode**: YouTube videos in Embed blocks play from youtube-nocookie.com (YouTube's privacy-enhanced mode), whatever the form of the link: youtube.com (watch, embed, Shorts, live, playlists), youtu.be or youtube-nocookie.com. The video's title stays on the player (for screen readers), the link's start time is kept (`t=2117s`, `t=35m17s`...) and YouTube's share-tracking parameters (`si`, `feature`, `pp`) are left out. Players already on your pages change too, nothing to empty. Switched off, the players are shown as WordPress makes them.
* **Amazon SNS subscriptions from the AWS European Sovereign Cloud for FluentCRM** (off by default): FluentCRM does not confirm the Amazon SNS subscription of its SES bounce address when it comes from an amazonaws.eu host, so bounces and complaints never arrive. Switched on, the subscription is confirmed after checking FluentCRM's bounce key, the Amazon host and the message's signature; FluentCRM still answers and handles everything else. Remove it once FluentCRM accepts these hosts.
* **Levels in the Page List block** (off by default): a "Levels to display" setting on the Page List block, in its sidebar: how many levels of subpages the list shows below its parent page (or from the top). 0, the default, shows them all, as WordPress does. WordPress's own markup stays (submenus, toggles); the limit applies on the site, the editor keeps showing every level.
* **Settings**: on a single site, or activated on some sites of a network, each site has Settings, Ship Fixes (its administrators): one switch per fix. Activated for the whole network, it also has Network Admin, Settings, Ship Fixes: the fixes for every site, and whether site administrators may decide for their own site.

The Table of Contents block comes from the Gutenberg plugin (version 24.4.1, GPL-2.0-or-later).

Security: please report vulnerabilities privately through GitHub: https://github.com/webpresencecare/ship-fixes/security/advisories/new . Never in a public support thread.

== Privacy ==

Ship Fixes keeps no personal data, sets no cookies and keeps nothing in the visitor's browser. A page with a YouTube video loads YouTube's player in the visitor's browser: see External services.

== External services ==

**Amazon SNS** (Amazon SNS fix for FluentCRM, only when switched on): when Amazon SNS sends a subscription confirmation to FluentCRM's bounce address, your site fetches Amazon's signing certificate and the confirmation address named in the message, both on sns.<region>.amazonaws.eu. Nothing else is sent. AWS privacy notice: https://aws.amazon.com/privacy/

**YouTube** (YouTube privacy-enhanced mode fix): as WordPress does for every YouTube link, your site asks YouTube's oEmbed service (https://www.youtube.com/oembed) for the player and the video's title when a post with a YouTube video is saved or first shown, then keeps the answer; the request carries the video's link and your site's address, nothing about visitors. A page with a YouTube video loads YouTube's player from youtube-nocookie.com in the visitor's browser, which sends YouTube the visitor's address and the page's address; in privacy-enhanced mode YouTube says it stores no information about visitors unless they play the video. YouTube's terms: https://www.youtube.com/t/terms ; Google's privacy policy: https://policies.google.com/privacy

Updates are installed by hand (Plugins, Add Plugin, Upload Plugin).

== Uninstall ==

Deleting the plugin removes its settings from every site. It keeps nothing else (a signing certificate kept by the Amazon SNS fix expires within a day).

== Changelog ==

= 0.5.8 =
* Ready for PHP 8.6: an internal constant has a new name, because PHP 8.6 reports the old one as deprecated. No change in behavior.

= 0.5.7 =
* Translations: every hint for translators describes its own text. No change in behavior.

= 0.5.6 =
* French translation (fr_FR) completed: every text of the plugin, in the release zip. No change in behavior.

= 0.5.5 =
* The release zip now holds a translations template (languages/ship-fixes.pot) and build/third-party-notices.txt: the npm packages inside the built scripts, each with its version and license.
* No change in behavior.

= 0.5.4 =
* Tests and docs tidied (other example videos). No change in behavior.

= 0.5.3 =
* Built with the newest WordPress packages. The numbered list icon of the Table of Contents block is WordPress's newer drawing.

= 0.5.2 =
* A security policy: how to report a vulnerability privately (through GitHub, see the Description), what happens next and which versions get fixes. Nothing changes on sites.

= 0.5.1 =
* Shorter summary in readme.txt (150 characters, wordpress.org's limit).
* Code: translations load through WordPress's own loading (the plugin's Domain Path, WordPress 6.8 and later); the plugin no longer calls load_plugin_textdomain(). Nothing changes on sites.

= 0.5.0 =
* New fix, off by default: Levels in the Page List block, a "Levels to display" setting (0 shows every level, as WordPress does). The limit applies to the pages the block lists, not to its HTML.
* French translation of the new texts.

= 0.4.0 =
* New fix, off by default: Amazon SNS subscriptions from the AWS European Sovereign Cloud for FluentCRM, so SES bounces and complaints reach FluentCRM there (FluentCRM 3.3.5 confirms only amazonaws.com hosts). Checks FluentCRM's bounce key, the host and Amazon's signature before confirming.
* French translation of the new texts.
* YouTube privacy-enhanced mode handles links that arrive escaped for HTML (`&#38;t=`), as WordPress 7.3 in development passes some: the start time stays and YouTube is asked about the decoded link.

= 0.3.0 =
* YouTube privacy-enhanced mode (was: privacy-enhanced links): every YouTube link in an Embed block plays from youtube-nocookie.com (youtube.com, youtu.be, Shorts, live, embed and playlist links), with the video's own title, the link's start time and without share-tracking parameters. WordPress's oEmbed makes the players again; players cached before are changed too.
* French translation of the new texts.

= 0.2.0 =
* New fix: YouTube privacy-enhanced links (youtube-nocookie.com/embed/...) in the Embed block, shown as YouTube videos. On by default.

= 0.1.1 =
* Code: the generated script files (`*.asset.php`, `blocks-manifest.php`) stop when opened directly.

= 0.1.0 =
* First version: the Table of Contents block for sites without the Gutenberg plugin, switched on or off per site or for the whole network.
