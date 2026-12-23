=== Vurl Evidence Badge ===
Contributors: m2devio
Tags: citations, sources, fact checking, evidence, transparency
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a small badge that lets your readers check your page's sources with Vurl. It does not certify your site or score your accuracy.

== Description ==

The Vurl Evidence Badge puts a small, unobtrusive button on your site. A reader
who clicks it gets a short menu of tools for **the page they are on**:

* Check a claim
* Audit this page's citations
* Create a citation
* Learn how Vurl works

That is the whole feature. No account, no dashboard, no tracking.

= What this badge is not =

This plugin does **not** display a trust mark, a seal, or a score. It will never
say "Vurl Verified", "Factually verified", "Trusted by Vurl", "Accuracy
certified", or anything similar, because Vurl does not produce such a judgement.

Every panel the badge opens carries this line:

> Vurl shows what cited sources say. It does not certify this publisher or
> determine whether every statement is true.

Vurl reads a page and reports what it says about a specific claim. That is
evidence a reader can check. It is not a verdict on a publisher, and this plugin
will not present it as one.

= Privacy =

This plugin collects nothing.

* It stores one option row containing your badge settings. Nothing else.
* It reads no WordPress user data, no post content and no visitor data.
* It sets no cookies and uses no local storage.
* It sends no analytics, no referrer and no page information automatically.

The badge script is bundled inside the plugin and loaded locally. It makes
**no network request** until a reader opens the badge. When a reader
chooses a tool, the address of the page they are on is included in the link they
followed, so that Vurl can act on that page. That is the only time any
information about your page leaves the reader's browser.

If you list evidence passport IDs in the settings, the badge fetches a public
summary of those passports from Vurl when a reader opens the panel. That request
carries no cookies and no referrer.

= Third-party service =

This plugin depends on Vurl, a service operated by m2Dev LLC.

* Service: https://vurl.ai
* Badge documentation: https://vurl.ai/webmasters
* Terms of use: https://vurl.ai/terms
* Privacy policy: https://vurl.ai/privacy

== Installation ==

1. Upload the `vurl-evidence-badge` folder to `/wp-content/plugins/`, or install
   it through the Plugins screen.
2. Activate the plugin.
3. Go to **Settings → Vurl Evidence Badge**.
4. Choose a label, a placement and a theme, then save.

No account or API key is required.

== Frequently Asked Questions ==

= Does this certify my website? =

No, and it never will. Vurl reports what a cited page says about a specific
claim. It does not assess publishers, and this plugin does not display any mark
that implies it does.

= Will it slow my site down? =

The script is around 20 KB uncompressed, has no dependencies, loads
asynchronously, and is cached. After that download, it makes no additional request until a reader opens
the badge.

= Will it cover my cookie banner? =

It is placed below the top of the stacking order so a banner can sit above it,
and there is a **Lift above other UI** setting to move it up by a number of
pixels if you need to.

= Does it work with a Content Security Policy? =

If your site sends a CSP, allow `https://vurl.ai` in `script-src`, and
`https://vurl.ai` in `connect-src` if you list evidence passports. The badge
styles itself inside a shadow root using CSSOM, which is not subject to
`style-src`.

= Can I place it inside my content instead of a corner? =

Set placement to **Inline**. The badge renders where the script tag loads.

= What happens when I delete the plugin? =

The single option row it created is deleted. It leaves nothing behind.

== Screenshots ==

1. The collapsed badge on a published page.
2. The panel a reader sees, including the disclaimer.
3. The settings screen.

== Changelog ==

= 1.0.2 =
* Adds the Prism mark, a rounded badge and subtle keyboard and hover effects that respect reduced motion.
* Improves readability and scrolling on small screens. No remote graphic or font is required.

= 1.0.1 =
* Bundles and enqueues the badge script locally using WordPress APIs.
* Passes sanitized configuration with `wp_add_inline_script()`.
* Updates compatibility and ownership metadata for directory review.

= 1.0.0 =
* First release. Label, placement, theme, compact mode, vertical offset and
  optional evidence passport IDs.

== Upgrade Notice ==

= 1.0.2 =
Refreshes the badge design and mobile panel. Existing settings are retained.

= 1.0.1 =
Directory-review update: the badge behavior is unchanged, while its script is now bundled locally.

= 1.0.0 =
First release.
