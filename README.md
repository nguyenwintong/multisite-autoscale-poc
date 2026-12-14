# multisite-autoscale-poc

A multisite built by MAP to test our dev workflow on Autoscale (EMH) for demo and testing purposes.

This repository holds the **code** for a WordPress Multisite network of 100 fictional tour and experience operators (zipline parks, off-road tours, snorkel and sailing trips, fishing charters) from around the world. It is deployed to WP Engine Autoscale through Pipelines. The network's content (database and uploads) is **not** in this repo; it is migrated separately.

Everything is fictional: brands, addresses, phone numbers, prices and reviews are made up. The booking form is a demo that sends nothing anywhere.

## What's in the repo

| Path | Purpose |
|---|---|
| `themes/tourbook/` | Block theme shared by every subsite. |
| `themes/harbor/` | Block theme for the main site only: a network landing page with a live, searchable directory of every subsite. |
| `plugins/tourbook-core/` | `tour` post type, tour meta fields and the demo booking form. |
| `config/config.php`, `composer.json`, `mu-plugins/`, `.github/` | Layout files from the [WP Engine Pipelines site template](https://github.com/wpengine/pipelines-site-template), kept as the template ships them. |

`.gitignore` is an allow-list: only `themes/` and `plugins/` (plus `.gitignore` itself) are meant to be sent to GitHub. Files that were committed earlier stay tracked.

### Theme: `tourbook`

- One block theme for all 100 sites. Layout and content come from page content and per-site template parts, so every site looks different without a child theme.
- 11 colour variations in `themes/tourbook/styles/` (green, forest, teal, gold, red, sunset, slate, blue, aqua, purple, navy). Each site picks one through its global styles.
- System fonts and static CSS only. Nothing is written to disk at runtime, which Autoscale's read-only code filesystem requires.

### Theme: `harbor` (main site)

- Network home page: hero, platform overview, a searchable directory of every subsite, and the deploy workflow.
- The directory reads each subsite's name, tagline, front-page image and first tour location, and caches it in a site transient for 12 hours. The cache clears when a site is added, deleted, or renamed.
- Uses Manrope (SIL OFL, copied from `ipsum`). Static CSS and one small script for search; nothing is written to disk.
- Activate once: Network Admin > Themes > Network Enable "Harbor", then on the main site Appearance > Themes > Activate.

### Plugin: `tourbook-core`

- Registers the `tour` post type (taxonomy `tour_type`; meta: `price_from`, `duration`, `min_age`, `group_size`, `badge`, `difficulty`, `location`, `tour_kind`), exposed in REST.
- `[tourbook_booking]` shortcode: a demo booking form (experience, date, guests, name, email). It runs in the browser only and shows a confirmation; no data is stored or sent. Links such as `/<site>/book/?exp=<tour-slug>` preselect an experience.
- Rewrites the header "Book Now" button (`href="#book"`) to each site's own `/book/` page at render time.
- Network-activated.

## The network

The sites are modelled on four reference layouts, 25 sites each:

| Layout | Style | Typical content |
|---|---|---|
| A: Park | Eco-adventure park | 2 or 3 passes, "Why choose us", gallery strip, announcement bar |
| B: Multi-location operator | Bold, "mission" copy voice | 3 sectors, guided vs self-drive comparison, tour cards |
| C: Water | Warm travel-planner voice | 6 experience pathways, featured tours, combo bundles, plan-your-visit, FAQ |
| D: Charter | Friendly charter-boat voice | 4 charters, promo band, feature trio, testimonials |

- Install type: subdirectory, so each site lives at `/<slug>/` (for example `/monteverde-canopy-co/`).
- Each site has Home, Tours, 2 to 4 tour pages, About Us, Gallery, FAQ, Contact Us, Privacy Policy, Book, a Blog page and 2 posts, plus its own menu, header and footer.
- About 8 photos per site. Photos come from [Openverse](https://openverse.org) under CC0, CC BY, CC BY-SA or public-domain licences. Credits are listed on each site's Gallery page.

## Deploying

Code deploys through Autoscale Pipelines:

1. Push `themes/` and `plugins/` to the connected branch. The build does not run Composer, so commit anything it needs.
2. The pipeline merges WP Engine's required plugins and mu-plugins, packages the result and deploys it.

The Pipelines template's `composer.json` requires PHP 8.4 or newer. WordPress core is not in the repo; the platform supplies it and generates `wp-config.php`.

Content is migrated by hand, because Git carries only code:

1. Move the network database and `wp-content/uploads/` (including `uploads/sites/<id>/`) to the Autoscale environment.
2. Run `wp search-replace` network-wide from the local domain (`multisite-autoscale-poc.local`) to the Autoscale domain.
3. Confirm the `tourbook` theme is network-enabled and `tourbook-core` is network-activated. Both are stored in the database.
4. Load a few subsites and check the Gallery, Book and Tours pages.

## Autoscale notes

- Code is mounted read-only on ephemeral pods. Only `/wp-content/uploads/` is writable and shared.
- There is no SFTP and no plugin or theme installs from WP Admin. Change code in Git and redeploy.
- Do not add plugins that write files outside uploads (page caching, local backups, security scanners).
- Docs: <https://developers.wpengine.com/docs/managed-hosting-platform/autoscale>

## Local development

The network was built on a [Local](https://localwp.com) site (WordPress 7.2, subdirectory Multisite). The theme and plugin are symlinked from this repo into `wp-content/` so edits are live. The scripts that generated the 100 sites (site data, image cache, seeders and WP-CLI helpers) are kept locally and are not part of this repo.

## Licence

Theme and plugin: GPL-2.0-or-later. Template-provided files: MIT (see `LICENSE`). Photos keep their individual Creative Commons licences.
