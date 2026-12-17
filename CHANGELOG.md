# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Note: entries dated before the v3 launch are grouped by development phase rather
than by release. Those phase headings carry no version number and are therefore
not linked below.

---

## [Unreleased]

## [3.3.1] - 2026-12-17

### Changed

- The Theme Review Team entry lists only approved themes that are published, and
  links each one's wordpress.org page. Its count reads "published themes"
  rather than "themes reviewed", on the entry, its card and the figures strip.

- The header collapses to the `[menu]` toggle at 1120px rather than 1000px, to
  fit a seventh menu item, "Open source". The clients index follows it.

### Removed

- The link to the Trac review ticket on a theme that is still in review. Most
  visitors cannot open it. The "in review" note stays.

## [3.3.0] - 2026-12-17

### Added

- Open source section at `/open-source/`: a post type for themes, plugins and
  contributions, an index, a page for each entry and structured data. Version,
  downloads and requirements come live from wordpress.org, cached for 12 hours,
  with the last good copy served through an outage (BD-206, BD-207).

- Themes gallery at `/open-source/themes/`: every published theme entry, shown
  large, with its download and live demo. `/open-source/` now shows the first
  three themes and links to it (BD-215).

- 301 redirects from `/ink-slip/`, `/contents-may-differ/`, `/hidden-income/`
  and the old Open Source Contributions page to their `/open-source/` pages.
  Each starts only once its new page is published (BD-215).

- Clients archive template (`archive-bd324_clients.php`). `/clients/` had no
  template of its own and fell through to the legacy `archive.php`, which
  rendered it as unstyled default-blue links under a "Work / Archives" heading,
  12 at a time across five pages. It is now a directory index: all 51 clients in
  one alphabetical list, grouped by initial, each row carrying its industries, a
  case-study count and a link to the client profile (BD-186).

- An empty state on client profiles that have no case study, testimonial or
  description. 31 of the 52 published clients hold nothing but a name and an
  industry term, and those pages put the hero straight on top of the pager with
  nothing to read in between (BD-188).

- Client names now link to the client profile in three places: the Client row
  on a case study, and the "Org" row plus the `at <org>` phrase on a
  testimonial (BD-187).

- `--header-h` and `--admin-bar-h` in `tokens.css`, the sticky site header's
  height and the WordPress admin bar's. Anything else that sticks has to clear
  them (BD-195).

- The empty search result now carries a `[0 results]` bracket, the search form
  prefilled with the term, and links to case studies, services, clients and
  nice words, so the page is a route rather than a dead end (BD-180).

- A cat runner mini-game on the 404 page (BD-068).

### Changed

- Client profiles with no case study, testimonial or description are marked
  noindex and left out of the sitemap. They stay linked from `/clients/`, and
  become indexable as soon as they have something to read (BD-194).

- Client profiles head the list of finished work "Case studies" rather than
  "Work together", and each card links with "view case study" (BD-197).

- Case study cards everywhere else now say "view case study" too, in place of
  "view project".

- `at <org>` in a testimonial's hero points at the client profile instead of
  the related case study. The case study is still reached from the Project
  row, the button under the quote, and the "project this is about" card
  (BD-187).

- The site header collapses to the `[menu]` toggle at 1000px rather than
  640px. It only fits on one line from 1000px up, and the clients index now
  switches to its stacked row at the same width rather than 760px, so the page
  changes shape at one point instead of two (BD-198).

- The empty search result is left-aligned in the content column. It centred
  itself while `base.css` left-aligns every heading outside any layer, so the
  heading hung on the left of a full-width box and the sentence sat in the
  middle of the page (BD-180).

- Both case study galleries take any number of images. Approach images were
  capped at 2 and the showcase gallery at 3. The approach grid wraps onto
  further rows, and the showcase gallery already counted the overflow on its
  third tile and opened the rest in the lightbox (BD-189).
- Client Location is a plain text field rather than an ACF `google_map`. The
  map field never worked: nothing registered a Google Maps API key, so it
  could not render or geocode, and no client has a location stored. Its only
  use is a Location line reading city and country, which does not justify a
  Google Cloud project with billing and a third-party script. Type it as it
  should read ("London, UK"). `bd324_get_client_meta()` and
  `single-bd324_clients.php` read it as a string, which also ends the meta
  list printing "Array" for it. The short-lived API-key filter and admin
  notice are gone (BD-191).
- The 404 page had no heading at all. The message is an H1 now, with the
  weight and alignment `base.css` applies to headings undone so it looks the
  same (WCAG 1.3.1, BD-203).
- Each case study gallery button held nothing but an image with an empty
  `alt`, so a screen reader announced "button" and no more. They carry an
  `aria-label` naming the screen and the total (WCAG 4.1.2, BD-201).
- Heading levels skipped on three templates: H1 to H3 on the about page and a
  case study, and H1, H3, H4, H3 on a testimonial. Section headings are H2 and
  card titles H3 throughout (WCAG 1.3.1, BD-202).
- `prefers-reduced-motion` appeared nowhere in the theme. A blanket override
  now drops every transition and animation; the pet script parks the cats
  asleep where they spawn rather than walking them across the viewport; and
  the hero headline stops retyping itself, losing its caret and settling on
  the words already in the markup (WCAG 2.2.2, BD-204).

- `CLAUDE.md`'s Deployment section now describes the sparse-checkout git
  worktree production actually pulls into, with the backup, drift check, ACF
  import and verification steps. It documented a Grunt build and an import
  script, none of which exist in the repo (BD-174).

- `bd-custom/scripts/acf-sync.php`, which imports every JSON-sourced ACF field
  group into the database unconditionally. ACF's Local JSON does not reliably
  beat the database copy on a cold request, and its own modified-timestamp
  check lives inside the JSON file and is not bumped by a hand edit. Ported
  from the NORE project, as the dev-root `CLAUDE.md` asks (BD-174).

- A "Show large on the archive" toggle per testimonial. When it is on, the
  card's excerpt renders at 27px rather than 18px — one and a half times the
  base — on the Nice Words archive only (BD-190).

### Fixed

- A project's "Related projects" chooser offered the project being edited as one
  of its own choices. It is now excluded, and a value saved before this fix that
  names the project itself is dropped at render, falling back to the taxonomy
  auto-pick rather than linking a card to the page you are already on. No
  published case study on production currently holds such a value, checked
  across all 16 on 4 November 2026 (BD-192).
- A case study with no related client showed "Client —" and put an em dash in
  its eyebrow. Both are now omitted, matching how the template already skips
  Duration and Role (BD-187).
- The last card in a case study's Related row rendered its "See all work"
  heading in ink on its own ink fill, leaving the card as a bare
  "cat case-studies.md" strip beside two normal cards (BD-182).
- Client profiles reserved a 240px column for a logo on every page, though only
  two clients have a featured image, so the hero lost a quarter of its width to
  an empty column and titles wrapped early against nothing (BD-188).
- Project cards on a client profile rendered their title and excerpt in link
  blue. The card is an anchor and declared no text colour, so it inherited
  `a { color: var(--link) }` (BD-188).
- Client profiles printed the industry twice, once as the hero's eyebrow and
  again as the only row of the meta list (BD-188).
- The site header's nav ran past the page edge between 641px and 720px, so
  every template scrolled sideways there, and it wrapped to two and three
  lines from 760px to 980px (BD-198).
- The contact hero's title was held at a flat 96px and measured 705px, running
  past the page edge from 760px down to the 640px breakpoint that already
  shrank it (BD-198).
- Beside its thumbnail, a case-study card's text column could not go narrower
  than its longest title, because a flex item's minimum size is its content's,
  so the archive scrolled sideways below about 440px (BD-198).
- The home page's card grid used a bare 300px track minimum, wider than the
  column on a 320px screen (BD-198).
- A URL quoted in a testimonial measured 578px at 28px mono inside a 327px
  column, taking the single testimonial page sideways on a phone (BD-198).
- The footer's five links and their separators measured 293px and were held on
  one line (BD-198).
- A long unbroken client name ran 39px past the page edge on a 320px screen
  (BD-188).
- The last card in a case study's Related row held its `cat case-studies.md`
  link under the heading rather than on the card's bottom edge, where every
  sibling card puts "view project". The wrapper div around the two is
  dissolved with `display: contents` (BD-182).
- `.services-sidebar` and `.bain-project__rail` stuck at 32px while
  `.site-header` sticks at 0 and stands 68px tall, so both scrolled underneath
  it. Both now clear the header, and the admin bar as well when it is there
  (BD-195).
- The contact form's response message took the plugin's default borders — a
  yellow box on a validation error, and an empty blue one — because the
  theme's styling for it sat inside a layer, and a layered rule loses to the
  plugin's unlayered stylesheet whatever its specificity. An output with no
  message in it is hidden (BD-184).

### Removed

- The Testimonial tab on the case study field group, with its Quote, Author
  and Author role fields. The quote section of a case study renders the
  related testimonial post, not these; nothing read them (BD-183).
- The Stack repeater on the case study field group. The stack pills come from
  the `project-category-tech-stack` taxonomy via `bain_project_terms_pills()`,
  not this field (BD-185).
- The dead code behind both in `bd324_get_project_meta()`. Existing postmeta
  is left in the database untouched.

---

## [3.2.0] - 2026-11-02

### Changed

- Single tool pages (`/tools/{slug}/`) now redirect to the tools timeline at
  `/tools/` with a 301, and are excluded from site search. The timeline lives
  entirely on the archive; individual tools have no template, so these URLs
  rendered an indexable blank page. `publicly_queryable => false` was tried
  first and rejected: it removes the singles but also breaks the archive,
  because `WP::parse_request()` drops the `post_type` query var for any type
  that is not publicly queryable, sending `/tools/` to the home page (BD-167)

### Removed

- `content-page.php`, whose only caller was `page.php`
- `content.php`, `content-single.php`, `content-archive.php` and `content-test.php`.
  All four were unreachable: `content.php` is only the fallback for
  `get_template_part( 'content', $slug )`, and every variant it could fall back
  from (`content-home.php`, `content-none.php`, `content-featured.php`) exists,
  while the other three had no callers at all. Each one carried calls to
  `mbdmaster_posted_on()`, `mbdmaster_post_meta()` or
  `_mbbasetheme_categorized_blog()`, which live in the unloaded legacy `lib/`
  tree and would have been fatal the moment a template rendered — the same bug
  as BD-167. No live template now calls any `lib/` function (BD-172)

### Fixed

- Pages without a dedicated template now use the site's branded page header.
  `page.php` was never updated in the v3 redesign: it opened a second `#main`
  inside the one `header.php` already provides, and wrapped content in
  `.section`/`.container`, which only exist in the unenqueued legacy
  `style.css`. The result was an unwrapped, full-bleed title and an empty
  `#secondary` sidebar for a widget area that is not registered. Affects
  `/ink-slip/` on production (BD-171)
- Attachment and `/tools/` pages no longer return HTTP 500. `single.php` called
  `mbdmaster_post_nav()`, which lives in the legacy `lib/` tree that is no
  longer loaded, making the call fatal. This affected ~235 attachment pages
  whose parent is a post or CPT, and all 28 published `bd324_tools` singles,
  which have no `single-bd324_tools.php` and fall through to `single.php`.
  Attachments parented to a page resolve to `page.php` and were unaffected
  (BD-167)

---

## [3.1.0] - 2026-09-23

### Added
- Case study ordering on the portfolio archive, driven by an ACF repeater on the
  BD Settings page (BD-135)

### Changed
- Outgoing email is blocked on non-production environments (staging, development)

### Fixed
- Contact form submissions now arrive in the inbox: mail is sent through Postmark
  instead of the Gmail mailer, which filed messages to `hello@` under Sent only
  (BD-156)

---

## [3.0.0] - 2026-08-03

First production launch of the v3 rebuild (design system, CPT migration, and
all work below since v2.6.4), plus git-based deploys to staging and
production and GA4 tracking.

### Added
- Testimonials admin list: thumbnail, related client, and related projects columns
- Template-source metabox on all template-driven pages, pointing editors to the correct PHP file
- Custom dashicons for each CPT (clients, projects, testimonials, services)
- QA workflow under `qa/` — inbox, wip, review, review-passed folders with tracking log
- Git-based deploy to staging and production (`staging`/`main` branches, sparse-checked-out on each Cloudways app)
- GA4 tracking (`inc/analytics.php`), gated to fire only when `wp_get_environment_type()` is `production` via a `DB_NAME`-keyed `WP_ENVIRONMENT_TYPE` switch in each environment's `wp-config.php`
- Production branch renamed `master` → `main`

### Fixed
- Homepage services block now links through to individual service pages
- Pager navigation (← prev / next →) on project and client singles — dir label and title now stack on two lines at all viewport widths
- Duplicate contact page (ID 125) permanently removed; contact page now unique

---

## 2026-06-06 — v3 mobile polish

Mobile layout pass across all sections following design review.

### Fixed
- Hero headline wrapping, overflow, and indent on small viewports
- Services list overflow on mobile
- Contact page layout — added mobile breakpoints
- Portfolio archive — 2-column internal card layout on mobile
- Pager links on mobile — dir and title stacked (now extended to all breakpoints in Unreleased)
- Testimonial quote mark size on mobile
- Low-contrast meta-bracket on dark "See all work" card
- About-page CTA band eyebrow contrast
- Testimonial card grid overflow using `minmax(0, 1fr)`

---

## 2026-05-25 to 2026-06-03 — v3 design system build

Complete rebuild of the theme with a new flat-CSS design system. Old Sass compilation replaced with three flat CSS files (`tokens.css`, `base.css`, `theme.css`).

### Added
- New design system: CSS custom properties (tokens), element styles (base), layout/components (theme)
- About page template — full editorial layout: hero, bio letter, principles, timeline, tools, off-clock
- Services page template — tree-structured service hierarchy from CPT
- Services CPT (`bd324_services`, hierarchical)
- Single project template with case study layout and pager
- Portfolio archive with card grid and related content
- Single client template with testimonial/project links
- Tip tooltip system — hover tooltips on meta items, checklist bullets
- Logo mark easter egg — cycles glyphs on click, toast on discovery
- Nav dropdowns with tree character alignment (`├──`, `└──`)
- Services linked to testimonials via `project-category-service` taxonomy
- 404 page with cat animation placeholder
- ADRs for design decisions (`docs/adr/`)

### Changed
- Replaced legacy Sass/Grunt build with direct flat CSS authoring
- Replaced legacy ACF project fields with new case study field group
- Migrated from VVV to DDEV local environment

### Removed
- Legacy `archive-bd324_project.php` (wrong CPT slug)
- Bower dependency

---

## 2025-10-22 to 2025-11-06 — CPT migration

Custom post types rebuilt with `bd324_` prefix, content migrated.

### Added
- `bd324_projects`, `bd324_clients`, `bd324_testimonials` CPTs replacing legacy types
- Post and taxonomy factories for content migration
- Client single template with related testimonials and projects
- Testimonial template

### Changed
- Migrated all `portfolio_item` posts to `bd324_projects`
- Migrated all `testimonial_item` posts to `bd324_testimonials`
- Renamed `portfolio` taxonomy to `project-category-service`
- Renamed `project_cats` taxonomy to `project-category-profile`

---

## [2.6.4] - 2025-09-10

Sass module migration.

### Changed
- Migrated all Sass partials to `@use` / `@forward` module syntax
- Modularised Gruntfile — separate config files per task

---

## [2.6.0] - 2024-02-21

Visual refresh and archive improvements.

### Added
- Social accounts in footer
- Styled portfolio archive with pagination

### Fixed
- Hero white text
- Favicon set
- Page container width

---

## [2.5.0] - 2017-05-10

Font update.

### Changed
- Body and header fonts switched to Lota Grotesque

---

## 2.4.x — 2017-02-18 to 2017-02-22

### Added
- Tisa fonts for body text
- Hero image

### Changed
- Font weights and spacing in header
- Hero section spacing

---

## 2.3.x — 2016-04-28

### Changed
- Restructured project directory layout
- Removed legacy themes

---

## Initial release — 2014-11-21

First commit. Custom theme built on Underscores with Grunt build pipeline. Sass compilation, image optimisation, JS concat.

[Unreleased]: https://github.com/markbaindesign/markbaindesign-wp/compare/3.3.1...HEAD
[3.3.1]: https://github.com/markbaindesign/markbaindesign-wp/compare/3.3.0...3.3.1
[3.3.0]: https://github.com/markbaindesign/markbaindesign-wp/compare/3.2.0...3.3.0
[3.2.0]: https://github.com/markbaindesign/markbaindesign-wp/compare/3.1.0...3.2.0
[3.1.0]: https://github.com/markbaindesign/markbaindesign-wp/compare/3.0.0...3.1.0
[3.0.0]: https://github.com/markbaindesign/markbaindesign-wp/compare/2.6.4...3.0.0
[2.6.4]: https://github.com/markbaindesign/markbaindesign-wp/compare/2.6.0...2.6.4
[2.6.0]: https://github.com/markbaindesign/markbaindesign-wp/compare/2.5.0...2.6.0
[2.5.0]: https://github.com/markbaindesign/markbaindesign-wp/compare/2.4.1...2.5.0
