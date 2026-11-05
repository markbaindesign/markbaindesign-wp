# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Personal portfolio/design studio WordPress site for Bain Design. A custom WordPress theme and companion plugin running on DDEV locally.

- **Local URL**: `https://bain.design.ddev.site`
- **Production URL**: `https://bain.design`
- **Production SSH**: `master_czajrvfzzm@178.62.31.106`
- **Theme**: `bain-design-theme` (custom, based on Underscores)
- **Plugin**: `bd-custom` (all site-specific business logic) — **must be active** for CPTs to be registered. If CPT queries return empty, check with `ddev wp plugin list`.
- **WP-CLI**: `ddev wp <command>` (runs inside DDEV container)

## Git Branching

- **Base branch:** `develop` — commit directly to `develop`; no feature branches or PRs
- `main` is the production branch; it is behind `develop` and must never be committed to directly

## Build Commands

```bash
ddev start           # start local environment
ddev stop            # stop local environment
ddev wp <cmd>        # run WP-CLI commands inside DDEV
```

## Project Structure

```
public_html/wp-content/
  themes/bain-design-theme/   # WordPress theme
    assets/css/tokens.css     # design tokens — CSS custom properties only; editor-safe
    assets/css/base.css       # element styles + brand utilities; front-end only
    assets/css/theme.css      # layout + components via @layer; depends on tokens + base
    assets/js/dist/main.min.js  # vanilla JS interaction layer (no build step)
    inc/bain-design-system.php  # PHP template-tag helpers (bain_ prefix)
    lib/                      # legacy theme setup helpers (not used by new templates)
    templates/                # template parts (postcard, portfolio, related-*)
    content-*.php             # legacy content templates by context
  plugins/bd-custom/          # custom plugin — all site business logic
    inc/
      post-types/register.php # CPT + taxonomy registration
      clients/                # client CPT queries and data
      projects/               # project CPT queries and data
      testimonials/           # testimonial CPT queries and data
      helpers/helpers.php     # shared utility functions
      acf.php                 # ACF configuration and local JSON setup
    acf-json/                 # ACF field group definitions (version-controlled)
```

## Custom Post Types & Taxonomies

All CPTs use the `bd324_` prefix:

| Post Type | Slug | URL | Notes |
|---|---|---|---|
| `bd324_clients` | `clients` | `/clients/` | |
| `bd324_projects` | `case-studies` | `/case-studies/` | |
| `bd324_testimonials` | `testimonials` | `/testimonials/` | |
| `bd324_services` | `services` | `/services/` | hierarchical; replaces old service pages |

Project taxonomies: `project-category-service`, `project-category-tool`, `project-category-tech-stack`, `project-category-profile`
Client taxonomy: `client-industry`

## Code Conventions

- **Plugin functions**: `bd324_` prefix (e.g. `bd324_get_client_data()`)
- **Theme functions**: `mb_` prefix (e.g. `mb_widgets_init()`)
- **Design system helpers**: `bain_` prefix (e.g. `bain_meta_bracket()`, `bain_button()`, `bain_check_list()`). Live in `themes/bain-design-theme/inc/bain-design-system.php` — brand-rendering helpers, not general theme plumbing.
- **PHP opening tag**: single `<?php` only, never `<?`
- **WordPress coding standards** throughout
- **ACF** for all custom meta fields; field group JSON lives in `plugins/bd-custom/acf-json/`
- **Debugging**: Use Xdebug (breakpoints + variable inspection); avoid `echo`/`var_dump` in PHP files

## Business Logic Pattern

Data retrieval for each CPT follows a consistent pattern in the plugin's `inc/<type>/business-logic.php`:
- `bd324_get_<type>_data($id)` — top-level aggregator, conditionally loads detail data on `is_singular()`
- `bd324_get_<type>_base_data($id)` — title, permalink, excerpt, thumbnail, breadcrumb data
- `bd324_get_<type>_meta($id)` — ACF fields (detail view only)
- Related data (e.g. `bd324_get_client_testimonials()`, `bd324_get_projects_by_client()`) queried separately

## CSS Architecture

Three flat CSS files in `assets/css/`, enqueued in dependency order via `functions.php`:

| File | Purpose | Editor-safe? |
|---|---|---|
| `tokens.css` | CSS custom properties only — colors, type, spacing, motion | Yes |
| `base.css` | Element styles + brand utilities (`.meta-bracket`, `.bain-btn`, `.bain-check`, layout helpers) | No |
| `theme.css` | Layout + component styles using `@layer` | No |

Enqueue chain: `bain-fonts` → `bain-tokens` → `bain-base` → `bain-theme` → `bain-main` (JS).

**New styles go in `theme.css`** inside the appropriate `@layer`. Layers defined (in order): `layout`, `header`, `footer`, `hero`, `sections`, `about`, `contact`, `services`, `about-page`, `archive`, `single`, `testimonials`, `error404`, `wp`. Add new named layers to the `@layer` declaration at the top of the file before using them.

The old `sass/` tree and Grunt Sass compilation are no longer used for the active design.

## Local DB setup (fresh clone or pre-migration dump)

If the database was taken before the CPT migration ran, rename the legacy types:

```sql
UPDATE wp_posts SET post_type = 'bd324_projects' WHERE post_type = 'portfolio_item';
UPDATE wp_posts SET post_type = 'bd324_testimonials' WHERE post_type = 'testimonial_item';
UPDATE wp_term_taxonomy SET taxonomy = 'project-category-service' WHERE taxonomy = 'portfolio';
UPDATE wp_term_taxonomy SET taxonomy = 'project-category-profile' WHERE taxonomy = 'project_cats';
```

Then `ddev wp rewrite flush`.

## Testimonial ↔ Project data model

`related_testimonials` is an ACF relationship field on **projects** — projects store which testimonials relate to them. `bd324_get_testimonial_related_projects()` queries all projects whose `related_testimonials` meta contains a given testimonial ID. The lookup direction is testimonial → projects (not projects → testimonials).

ACF relationship fields store post IDs as serialized PHP integers: `a:1:{i:0;i:1784;}`. Meta queries must search for `'i:{id};'` with `LIKE`, not `'"{id}"'`.

`bd324_get_projects_for_related_posts()` returns arrays, not objects. Use `$item['ID']`, not `$item->ID`.

## Nav walker

`inc/nav-walker.php` — `Bain_Nav_Walker extends Walker_Nav_Menu`. `header.php` must use `depth => 2` and `walker => new Bain_Nav_Walker()`. CSS handles `├──` vs `└──` via `:last-child` — no PHP counting needed.

## Contact Form 7

- Active version is the **mu-plugin** at `mu-plugins/contact-form-7/`. The regular plugin must stay deactivated.
- Meta keys: `_mail`, `_form`, `_messages` (not `_wpcf7_*`).
- `From:` must be a static address (`hello@bain.design`) — dynamic `[field-name]` in From breaks `wp_mail()`. Use `Reply-To` for the submitter's address.
- WP Mail SMTP must have Gmail credentials configured before being activated on production.

## Content inbox

`context/inbox/` receives content drops from the studio (copy, project briefs, etc.). A morning cron (8:47am) processes new files and moves them to `context/processed/`. The cron is session-only — reschedule at the start of each session.

## Gotchas

- `bain_meta_bracket()` applies `esc_html()` — never pass HTML into it. Use direct `echo` with a `<nav>` element for breadcrumbs.
- CPT archive URL takes precedence over a page with the same slug. Use `archive-{cpt}.php`, not `page-{slug}.php`.
- `ddev wp post create --post_parent=X` silently ignores `--post_parent`. Set it separately: `ddev wp post update ID --post_parent=PARENT_ID`.
- WP menu items of type `post_type` ignore `--url` overrides. To point them at a different URL, update `_menu_item_type` → `custom`, `_menu_item_object` → `custom`, `_menu_item_object_id` → `0`, and `_menu_item_url` in postmeta directly.
- All mu-plugins are required from `mu-plugins/load.php`. Removing a plugin directory without removing its `require` line causes a fatal error.

## Deployment

Production pulls from GitHub into a sparse-checkout git worktree. There is no
Gruntfile, no package.json and no import script — the section that described
those was a leftover from the pre-v3 Grunt/Sass era.

```
GIT_DIR         ~/applications/baindesign/public_html/.git-deploy
WORK_TREE       /home/87217-68015.cloudwaysapps.com/ymknrbhwuy
remote          https://github.com/markbaindesign/markbaindesign-wp.git
branch          main
sparse-checkout public_html/*
```

Only paths under `public_html/` are materialised, so repo-root files
(`CLAUDE.md`, `CHANGELOG.md`, `.gitignore`, `.claude/`) never reach the server.
Third-party plugins are untracked and a reset does not touch them.

Two shell aliases, used throughout below:

```bash
G="git --git-dir=.git-deploy --work-tree=/home/87217-68015.cloudwaysapps.com/ymknrbhwuy"
WP="php8.3 $(which wp)"
```

`WP`, not a bare `wp`: the server's default CLI is PHP 8.2.35, and WP-CLI's
own Composer dependencies require 8.3, so a bare `wp` dies with "Composer
detected issues in your platform" before WordPress loads. Commands that do not
bootstrap WordPress (`wp db query`, `wp core version`) survive it, which makes
the problem easy to miss. Verified 2026-11-05: `wp option get siteurl` fails,
`php8.3 $(which wp) option get siteurl` returns `https://bain.design`.

### Steps

1. **Push `main` first.** The server pulls from GitHub, not from your machine.
   A release that is only merged locally will not deploy.

2. **Back up the two tracked directories:**

   ```bash
   ssh master_czajrvfzzm@178.62.31.106
   cd ~/applications/baindesign/public_html
   tar czf ~/bd-<version>-predeploy-$(date +%F).tar.gz \
       -C wp-content themes/bain-design-theme plugins/bd-custom
   ```

3. **Check for drift before resetting.** `reset --hard` discards modified
   tracked files:

   ```bash
   $G status --porcelain
   ```

   Untracked server-side entries (`logs/`, `conf/`, `ssl/`, `private_html/`,
   `.cw/`, dotfiles) are normal. Any `M` line is drift — stop and diff it.

4. **Deploy:**

   ```bash
   $G fetch origin main && $G reset --hard origin/main
   $WP cache flush && $WP rewrite flush
   ```

5. **Import ACF field groups.** ACF Pro does not reliably let `acf-json` beat
   the database copy on a cold request (see the dev-root `CLAUDE.md`), so any
   new or changed field group needs an explicit import. Skipping this is not
   theoretical: `group_portfolio_order` shipped in 3.1.0 and sat unimported
   until the 3.2.0 deploy.

   ```bash
   $WP eval-file wp-content/plugins/bd-custom/scripts/acf-sync.php
   ```

   It imports every JSON-sourced group unconditionally, rather than trusting
   ACF's own modified-timestamp check, which lives inside the JSON file and is
   not bumped by a hand edit. Locally the same script runs as
   `ddev wp eval-file public_html/wp-content/plugins/bd-custom/scripts/acf-sync.php`.

6. **Verify:**

   ```bash
   for u in / /about/ /case-studies/ /clients/ /services/ /testimonials/ /contact/; do
       printf "%s %s\n" "$(curl -s -o /dev/null -w '%{http_code}' https://bain.design$u)" "$u"
   done
   grep -i 'fatal error' ~/applications/baindesign/logs/backend_wordpress-*.error.log | tail
   ```

   Also confirm the theme and plugin report the same version:
   `grep -m1 Version wp-content/themes/bain-design-theme/style.css` and the
   same in `wp-content/plugins/bd-custom/bd-custom.php`.

### Things that bite

- **CLI PHP is not the PHP serving the site.** `php -v` over SSH reports 8.2.35.
  The app's FPM pool is `/etc/php/8.3/fpm/pool.d/ymknrbhwuy-83.conf`, so pages
  run on 8.3. Check the pool, not the CLI. The same mismatch is why every
  WP-CLI command that bootstraps WordPress needs the `$WP` prefix above.
- **Local Contact Form 7 is 3.8.1 (the mu-plugin); production runs 6.2.4.1.**
  CF7 behaviour tested locally does not predict production.
- Staging has its own app and would need its own worktree; not wired up yet
  (BD-159).

Worth doing: fold steps 1–6 into a deploy script in the repo so this is one
command rather than a remembered incantation.

## Asana

ASANA_PROJECT_GID: 1215368887959233
ASANA_TASK_PREFIX: BD
ASANA_PROJECT_NAME: Bain Website
DROPBOX_FOLDER: /media/data/Dropbox/Work/Projects/internal/my-website

## Studio PM

- **Tone:** Sweary, direct.
