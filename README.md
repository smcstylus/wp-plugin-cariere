<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# SMCstylus Cariere

**A WordPress plugin for career listings: a Careers post type with start and expiry dates, an automatic active/inactive status, a filterable archive shortcode and a slider of related listings.**

[![WordPress](https://img.shields.io/badge/WordPress-6.0%20–%207.1%20tested-21759B?logo=wordpress&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](#requirements)
[![License: GPL v2 or later](https://img.shields.io/badge/License-GPLv2%20or%20later-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro-0a7bbb)

[What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Features](#features) · [Uninstall](#uninstall)

</div>

---

## What it does

- **Careers post type:** a public `cariere` post type with title, editor, excerpt, featured image and custom fields, available in the block editor and the REST API.
- **Listing details:** short description, recruitment start, expiry date and a manual status, all in one sidebar box.
- **Automatic expiry:** an hourly job flips an active listing to inactive once its expiry date has passed. The listing stays published.
- **Admin list:** one-click Activate / Deactivate and Duplicate (creates a draft copy with the same meta and terms).
- **Shortcodes:** a status badge, the recruitment period, a filterable archive and a slider of related listings.

## Requirements

- WordPress 6.0 or later (tested up to 7.1)
- PHP 7.4 or later
- The archive and slider shortcodes use Bootstrap card classes (`card`, `badge`, `d-flex`, ...); load Bootstrap in your theme for the intended look.
- The archive filters use two taxonomies named `categorie_cariera` and `qualification`. The plugin does not register them: add them in your theme or another plugin (and attach them to the `cariere` post type) and their dropdowns appear in the filter form; without them the form shows only title, expiry date and sort. Use the `cariere_archive_taxonomies` filter to offer other taxonomies.
- The filter form uses prefixed URL parameters (`cariere_title`, `cariere_date`, `cariere_sort`, `cariere_cat`, `cariere_qual`) so they never clash with WordPress's own `cat` or `date`.

## Install

Prerequisites: a working WordPress site and shell access to it (or the Plugins screen in the admin).

With WP-CLI, from the WordPress root:

```bash
git clone https://github.com/smcstylus/wp-plugin-cariere.git wp-content/plugins/smcstylus-cariere \
  && wp plugin activate smcstylus-cariere
```

<details>
<summary>Manual install from a zip</summary>

1. Download the repository as a zip from the GitHub page.
2. In the admin, open **Plugins > Add New > Upload Plugin**, choose the zip and install it.
3. Activate **SMCstylus Cariere**.

If you unzip by hand, put the folder in `wp-content/plugins/` and name it `smcstylus-cariere`.

</details>

**First run:** a **Careers** item appears in the admin menu. If the `/cariere/` archive returns a 404, open **Settings > Permalinks** and press **Save Changes** once to refresh the rewrite rules.

**Update:** replace the plugin folder with the new version (`git pull` if you cloned it) and reload the admin.

## Features

### Listings

Add a listing under **Careers > Add Job Listing**. The **Listing Details** box in the sidebar holds:

| Field | What it does |
|---|---|
| Short Description | Text shown in the admin list and on the archive cards. |
| Recruitment start | Date and time the recruitment starts. A new listing defaults to today at 08:30. |
| Expiry date | After this moment the hourly job sets the status to inactive. A new listing defaults to 14 days ahead at 16:00. |
| Manual status | Active or Inactive. You can change it at any time; the admin list also has a one-click toggle. |

<a href="media/readme/meta-box.png"><img src="media/readme/meta-box.png" alt="The Listing Details box in the editor sidebar: short description, recruitment start, expiry date and manual status" width="280"></a>

<sub>The Listing Details box in the editor sidebar.</sub>

<a href="media/readme/admin-list.png"><img src="media/readme/admin-list.png" alt="The Careers list in the admin: title, short description, status with an Activate or Deactivate button, a Duplicate button and the date" width="720"></a>

<sub>The admin list: status toggle and Duplicate on every row.</sub>

### Shortcodes

| Shortcode | Output |
|---|---|
| `[cariere_status]` | A badge, "Listing active" or "Listing deactivated", for the current listing. |
| `[cariere_period]` | The recruitment period as `start - expiry`, in the site language. |
| `[cariere_archive]` | A filter form (title, expiry date, sort by date / title / status, category, qualification) and a grid of cards with pagination. |
| `[cariere_related_gallery]` | On a single listing: a scrollable slider with the latest 10 active listings, without the current one. "Active" is the effective status: the manual one, or not yet expired when none was saved. |

<a href="media/readme/archive.png"><img src="media/readme/archive.png" alt="The archive shortcode: a filter form with title, expiry date, sort, category and qualification, above a grid of listing cards with a status badge" width="560"></a>

<sub>[cariere_archive]: the filter form and the listing cards (Bootstrap styling comes from the theme).</sub>

<a href="media/readme/single.png"><img src="media/readme/single.png" alt="A single listing with the status badge, the recruitment period and the Related Listings slider" width="640"></a>

<sub>On a single listing: [cariere_status], [cariere_period] and [cariere_related_gallery].</sub>

### Translations

Source strings are English. A Romanian translation ships in `languages/`; other languages can be added with the `languages/cariere.pot` template (text domain `cariere`).

## Configuration

There is no settings page. The archive slug is `cariere` (translatable through the `cariere` text domain). The expiry job runs on the WordPress cron (`cariere_hourly_event`); on a site with cron disabled, trigger `wp-cron.php` from a system cron.

## Uninstall

Deactivating the plugin removes the hourly cron event. Deleting it leaves the listings (post type `cariere`) and their meta (`_cariere_short_desc`, `_cariere_start_date`, `_cariere_expiry_date`, `_cariere_manual_status`) in the database; export or delete them from **Careers** first if you do not need them.

## Links

- Repository: <https://github.com/smcstylus/wp-plugin-cariere>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/wp-plugin-cariere/issues>

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

© Mihai Calin Simion · [simion.mihai.calin@gmail.com](mailto:simion.mihai.calin@gmail.com) · [smcstylus.com](https://smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
