=== SMCstylus Cariere ===
Contributors: smcstylus
Tags: careers, jobs, job listings, custom post type, shortcode
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.6.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A WordPress custom post type for career listings with expiry dates, a filterable archive shortcode and a related listings slider.

== Description ==

SMCstylus Cariere adds a public "Careers" post type (`cariere`) to WordPress.

* Listing details: short description, recruitment start, expiry date and a manual active/inactive status.
* An hourly job marks a listing inactive after its expiry date; the listing stays published.
* Admin list with one-click Activate / Deactivate and Duplicate.
* Shortcodes: `[cariere_status]`, `[cariere_period]`, `[cariere_archive]` and `[cariere_related_gallery]`.
* English source strings with a Romanian translation.

The shortcodes use Bootstrap card classes. The archive filters can use two taxonomies, `categorie_cariera` and `qualification`, registered by your theme or another plugin and attached to the `cariere` post type; their dropdowns appear only when they exist.

== Installation ==

1. Upload the `smcstylus-cariere` folder to `/wp-content/plugins/`, or install the zip from Plugins > Add New > Upload Plugin.
2. Activate the plugin through the Plugins screen.
3. If the `/cariere/` archive returns a 404, open Settings > Permalinks and press Save Changes once.

== Changelog ==

= 1.6.2 =
* Changed: author identity and contact details (name Mihai-Călin SIMION, smcstylus@gmail.com, www.smcstylus.com); single author. No change in behaviour.

= 1.6.1 =
* Licence changed from MIT to GPLv2 or later, the licence of WordPress. No change in behaviour.

= 1.6.0 =
* Fix: the related listings slider uses the effective status like the archive and the badge: a listing without a manual status is shown, an expired one is not.
* Fix: the slider respects the language filter of WPML and Polylang.
* Fix: the archive filter form no longer keeps /page/2/ in the address, so a new filter opens its first page.
* Fix: the duplicate action also copies the categories, qualifications and any other terms of the listing.
* Fix: the slider cards grow with a larger theme font instead of cutting the text, and the navigation dots keep their size.
* Fix: the title, dates and pagination of the archive and the slider are escaped.
* Dev: PHPUnit tests (17) and WordPress coding standards checks; the Romanian translation is complete.

= 1.5.0 =
* Security: duplicating a listing now requires permission to edit the source listing, creates a draft owned by the current user without the password or internal meta, and keeps the text unchanged (no stripped backslashes).
* Security: stricter request and input handling (status limited to active/inactive, dates validated, escaped labels).
* Fix: /cariere/ works right after activation (rewrite rules flushed).
* Fix: default dates use the site time zone.
* Fix: filter form parameters are prefixed (cariere_*) and no longer clash with WordPress's cat and date; taxonomy dropdowns appear only when the taxonomies exist.
* Fix: listings without a manual status are no longer dropped when sorting by status, and the badges use the expiry date as the shortcode does.
* Slider and archive CSS/JS are enqueued instead of printed into the content.

= 1.4.0 =
* First public release, under the MIT licence.
* Source strings are English; Romanian translation added.
