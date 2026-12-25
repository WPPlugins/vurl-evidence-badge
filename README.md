# Vurl Evidence Badge — WordPress plugin

Adds a small badge that lets your readers check your page's sources with Vurl.

**It does not certify your site.** It will never display "Vurl Verified", a
trust mark, or an accuracy score, because Vurl does not produce one. Every panel
carries the line: *"Vurl shows what cited sources say. It does not certify this
publisher or determine whether every statement is true."*

## Files

| File | Purpose |
|---|---|
| `review.php`, `online.php` | Editor, Tools dashboard and opt-in public audits |
| `assets/review.js`, `assets/review.css`, `assets/setup.css` | Local admin controls and preview styling |
| `vurl-evidence-badge.php` | Plugin header, settings, sanitiser, admin page, enqueue |
| `assets/vurl-badge.js` | Human-readable, locally bundled public badge script |
| `uninstall.php` | Deletes local settings and optional connection, multisite included |
| `connect.php` | Admin-only consent and registration. Disconnect before uninstall; no automatic renewal. |
| `readme.txt` | WordPress.org format, for directory review |
| `README.md` | This file |

## Install for development

```bash
cp -r integrations/wordpress/vurl-evidence-badge /path/to/wp-content/plugins/
```

Activate it, then open **Settings → Vurl Evidence Badge**.

## Settings

| Setting | Stored as | Validation |
|---|---|---|
| Show the badge | `enabled` | `0` or `1` |
| Button label | `label` | tags stripped, trimmed, capped at 60 characters, falls back to the default when empty |
| Placement | `position` | must be `bottom-right`, `bottom-left` or `inline` |
| Colour theme | `theme` | must be `auto`, `light` or `dark` |
| Compact | `compact` | `0` or `1` |
| Lift above other UI | `offset` | `absint`, clamped to 0–400 |
| Evidence passports | `passports` | each ID must match `^[0-9bcdfghjkmnpqrstvwxyz]{4,16}$`, deduplicated, capped at 20 |

All seven live in a single option, `vurl_evidence_badge_settings`.

## Security notes for review

- **Capability.** The settings page is registered with `manage_options` and
  re-checks `current_user_can( 'manage_options' )` before rendering.
- **Nonce.** The form posts to `options.php` through the Settings API;
  `settings_fields( 'vurl_badge' )` supplies the nonce and the referer check.
- **Sanitisation.** `register_setting` declares `vurl_badge_sanitize`, which is
  the only path by which anything is stored. Values are matched against
  allowlists or a strict pattern; nothing arbitrary is kept.
- **Escaping.** Every value is escaped again on output — `esc_attr` in the admin
  form and in the script tag, `esc_html` for text, `esc_url` for URLs.
- **No direct file access.** Both PHP files bail unless `ABSPATH` (or
  `WP_UNINSTALL_PLUGIN`) is defined.
- **Editorial privacy.** Saved articles are read locally under WordPress editing permissions.
  An explicit online check sends a public permalink to Vurl. No reports are saved by the plugin.
- **No remotely executed code.** The human-readable badge script is bundled
  locally and enqueued with `wp_enqueue_script()`. Sanitized configuration is
  passed with `wp_add_inline_script()`. No background scans.

## Uninstall

`uninstall.php` deletes `vurl_evidence_badge_settings`, iterating every site on
a multisite network and also clearing any network-wide option. The plugin
creates no tables, transients, cron events, post meta or user meta.

## Content Security Policy

If your site sends a CSP, add:

```
connect-src https://vurl.ai      # only if you list evidence passport IDs
```

The JavaScript is loaded locally by WordPress. The badge styles itself inside a shadow root using constructed stylesheets
(CSSOM), which is not governed by `style-src`.

## License

GPL-2.0-or-later, matching WordPress.
