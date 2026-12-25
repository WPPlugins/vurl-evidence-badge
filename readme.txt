=== Vurl Evidence Badge ===
Contributors: m2devio
Tags: citations, sources, fact checking, evidence, transparency
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Review external links in the editor, check published citations on demand and give readers an optional Vurl Evidence Badge.

== Description ==

**Before publishing:** Use the optional four-step checklist in the editor to review access, context, attribution and link text. Progress is local to the open page, resets on reload and never blocks publication.

**Across articles:** Choose Review sources in Posts or Pages, or compare up to ten published articles using Bulk actions. See which source domains they share. These counts are local, not verification.

**For editors:** Save and reload a post or page. Open Vurl · Citation review to see external domains and link counts in the saved HTML (WordPress 6.2+). This local list excludes relative links and dynamically rendered content.

**For publishers:** Open Tools → Vurl citations to review published articles, edit a post or check one public page at a time. See broken links, redirects and restricted sources separately. Restricted does not mean broken. Checks test reachability, not changes in wording. Results may include navigation links and are not stored by the plugin.

Open Vurl.ai from the dashboard for AI readiness, citation generation, publication review or optional monitoring. These tools run on Vurl.ai, not automatically on your site.

**For readers:** The optional Vurl Evidence Badge puts a small button on your site. A reader
who clicks it gets a short menu of tools for **the page they are on**:

* Check a claim
* Audit this page's citations
* Create a citation
* Learn how Vurl works

Turn off the public badge in Settings to use the editor tools alone.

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

No plugin analytics or automatic external scans.

* Badge settings are stored locally. Administrators may optionally register a public site in Tools → Vurl citations. This is not ownership verification. All tools remain free without registering.
* With explicit consent, Connect sends only your public hostname, consent, operation and a random installation key to https://vurl.ai/api/v1/wordpress/connect. WordPress stores the hostname, expiry and key. Vurl stores the hostname, key hash and expiry for registration and counting voluntary connections. Registration expires after 90 days without automatic renewal. Expired entries are purged on the next valid request. Disconnect sends the operation and key to remove the registration. This does not start monitoring or email alerts.
* The editor and dashboard check editing permissions and read saved content locally to count external links.
* Clicking Check published links sends the public permalink from your server to https://vurl.ai/api/v1/audit. Vurl fetches that page and checks links. The plugin does not send draft text, WordPress credentials or visitor cookies. Do not check member-only content.
* It sets no cookies and uses no local storage.
* It sends no analytics, no referrer and no page information automatically.

The badge script is bundled inside the plugin and loaded locally. It makes
**no network request** until a reader opens the badge. When a reader
chooses Audit or Create a citation, the link includes the page origin and path
and any numeric WordPress p or page_id. Other parameters and fragments are omitted.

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
4. Preview the badge or hide it, then save. Choose **Tools → Vurl citations** to review your published articles.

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

The script is bundled locally. Allow `https://vurl.ai` in `connect-src` if you list evidence passports. The badge
styles itself inside a shadow root using CSSOM, which is not subject to
`style-src`.

= Can I place it inside my content instead of a corner? =

Set placement to **Inline**. The badge renders where the script tag loads.

= What happens when I delete the plugin? =

Local options are deleted. Disconnect before uninstalling for immediate removal at Vurl; otherwise the remote registration expires as described above.

== Changelog ==

= 1.2.0 =
* Added a local pre-publication checklist with progress and reset.
* In Posts or Pages choose Review sources, or use Bulk actions to compare up to ten published articles and see shared source domains locally (WordPress 6.2+ for counts). Online checks remain manual.
* Refreshed citation dashboard and badge setup preview.
* Optional admin-only website registration with explicit consent and disconnect. No background requests or paid features.

= 1.1.0 =
* Adds saved-source review in the editor and a paginated Tools dashboard with explicit public link checks.
* Preview the Prism badge in Settings before saving. Optional settings are now under Advanced.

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

= 1.2.0 =
Optional connection under Tools → Vurl citations. Nothing connects automatically. Existing tools remain free.

= 1.1.0 =
Editor review, public link checks and a live local preview. Existing settings are retained. No automatic audits.

= 1.0.2 =
Refreshes the badge design and mobile panel. Existing settings are retained.

= 1.0.1 =
Directory-review update: the badge behavior is unchanged, while its script is now bundled locally.

= 1.0.0 =
First release.
