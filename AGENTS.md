# wpMovieLibrary — instructions for coding agents

## Project context

wpMovieLibrary (written so, lowercase `wp`; PHP namespace `WPMovieLibrary` unchanged; shown as "My Movie Library" in the admin menu and page header) is a WordPress plugin to manage a personal movie library, published on WordPress.org (slug `wpmovielibrary`). Version 2.1.5 is the current public release (December 2026, 100+ active installs, after nearly ten dormant years). This branch (`master`) is **3.x**, the successor of 2.1.x.

3.x is built on the "v6" rewrite (branch `resurrection`, May–December 2026), the last of several abandoned rewrites (v3 2017-19, v4 React, Watchrd spinoffs). Every previous rewrite died from scope creep and from having no real user. 3.x has real users.

**3.0 introduces a new data model.** New sites start on it; 2.1 sites are migrated automatically and non-destructively (2.1 data is left untouched, so a downgrade to 2.1.5 keeps working). The rules below (data model, migration) are binding: read them before touching anything that stores data.

Other branches:

- `2.1` — maintenance of 2.1.x (security fixes only). Released to WordPress.org SVN by hand. Reference for everything 2.1 stored.
- `resurrection` — the v6 code as it was before becoming 3.x. Frozen.
- `origin/legacy-3.0` — the abandoned v3 rewrite (2017–19), source of the snapshot editor ideas.

## Scope

### 3.0.0

- **Data model**: TMDb snapshot, typed meta, shared taxonomies, new namespaces
- **Migration 2.1 → 3.0**: automatic, local, non-destructive; TMDb enrichment of migrated movies started by hand
- **Movie editor**: Gutenberg block `wpmovielibrary/movie`, built on the v3 snapshot editor concepts (search prefilled from the title, preview card, "synced n days ago · Refresh", per-field "from TMDb / edited" status, image picker)
- **Bulk importer**: first-class, the feature lost in every rewrite (paste a list, drafts, auto-match, bulk matching modal, sequential queue)
- **Movie list**: the plugin's own list over the core list table (search, filters, sortable columns, bulk actions), the core table kept behind "Classic list" and without JavaScript
- **Dashboard**: from v6, including the marketing panels (documentation, rating, support; the 2017-19 "Discover" block lives on as the library widget and the empty-library welcome panel) and migration/enrichment status
- **Minimal settings**
- **Limited public display — a migrating 2.1 user loses nothing**: single movie (block template for block themes, card injected in the content for classic themes), archives, the 13 2.1 shortcodes and the 4 widgets, redirects for 2.1 URLs that disappear
- **Movie grid block** (moved from 3.1, decided 2026-12-22): one block, posters or cards, with filters, order and pages chosen by the author
- **The user's own movie card** (decided 2026-12-22): a seventh card style, composed in the block editor from a model, with the movie data block. One model in 3.0; galleries, tabs and slideshow stay to the six styles
- **TMDb through the wpMovieLibrary relay** by default, personal key optional
- **Security audit** before release (WPCS security sniffs and Plugin Check at zero, as for 2.1.5)

### Next (tentative numbering) — do not implement in 3.0

- **3.1** — fuller front-end views: gallery and statistics blocks, filters for visitors in the movie grid, quick details editing (DataViews); watch providers (relay whitelist first; shown with their date and the JustWatch credit, never a taxonomy: they change and depend on the country)
- **3.2** — persons: `person` post type linked to people terms through term meta `person_id`; browse movies by person and job (written by Jonathan Nolan, shot by Hoyte van Hoytema) through an indexed movie/person/job relation filled from the snapshots, without a new import; close jobs grouped (Screenplay, Writer, Story → writing)
- **3.3** — TV series (`tv_show`), reusing the shared taxonomies
- Removal of 2.1 data (confirmed dashboard action, `docs/data-model-3.0.md` 5.5): not in 3.0 (decided 2026-12-19), a later version
- Later: Interactivity API filters, TMDb collections (franchises), crew taxonomies beyond directors

### Dropped for good (never reintroduce unless the maintainer asks)

- A custom editor page (the block editor is the editor; the classic editor gets the same movie editor in a meta box, decided 2026-12-22)
- Grid custom post type
- Custom rewrite rules and new URL filters on meta (2.1's own filtered URLs, `/movies/{meta}/{value}/` and the archive page sorts, are served again since 2026-12-21 for the sites that had them: `Display\Legacy_Archives`)
- Own REST API, except the TMDb/import endpoints (actors of the snapshot cast included), the migration endpoints and the movie list query (`GET /movies`, decided 2026-12-19: also the base of dynamic front-end lists later)
- License key
- Conversion of movies to posts on uninstall (2.1's `convert`), and its reversal

New ideas go to a later version, not into 3.0.

## Data model (summary)

| | 3.0 | 2.1 (read only, for migration) |
|---|---|---|
| Post type | `movie`, rewrite slug from the 2.1 setting (default `movies`) | `movie` |
| Post meta | `_wpmovielibrary_{key}` — no post-type segment, the same key serves `movie` and later `tv_show`/`person` | `_wpmoly_movie_{key}` (comma strings, entities, serialized details) |
| TMDb data | `_wpmovielibrary_snapshot`: TMDb JSON (trimmed: key crew jobs, unused fields dropped, all images) + `_fetched` envelope, written server-side only | none |
| Taxonomies | `wpmoly_{key}`: `genre`, `actor`, `director`, `collection` (hand-managed), production `production_company`, `production_country`, `spoken_language`, `keyword` (not public), details `status`, `media`, `format`, `language`, `subtitles`; object types as arrays | `actor`, `collection` (filled with directors by the 2.1 importer), `genre` |
| Images | attachments with `post_parent`, `_wpmovielibrary_image_type`, `_wpmovielibrary_image_tmdb_path`; poster = featured image, backdrop = `_wpmovielibrary_backdrop_id` | `_wpmoly_{poster,image}_related_tmdb_id` |
| Settings | `wpmovielibrary_settings` (nested) | `wpmoly_settings` (flat Redux keys) |

Rules:

- **Never write a 2.1 key** (`_wpmoly_*` meta, `actor`/`collection`/`genre` terms, `wpmoly_*` options). 3.0 only reads them, for migration and as display fallback for unenriched movies.
- **Never reuse a historical key with a new meaning**: 2.1, v3, v4 and v6 all wrote `_wpmoly_movie_*`; the 2.1 importer writes `_wpmoly_tmdb_id`.
- Meta hold **effective values** (what the site displays). The snapshot holds TMDb's values. On refresh, a field equal to the previous snapshot value is updated; a field that differs was edited and is kept.
- Only scalar, typed meta, for what must be queried or sorted. Lists come from taxonomies or from the snapshot, never from comma strings.
- Personal rating `_wpmovielibrary_rating`: number 0–5 by half steps; absent = not rated.
- Taxonomy names are prefixed; rewrite slugs are not (`wpmoly_actor` served at `/actor/…`, slug from the 2.1 setting when present).

## Migration (summary)

- Triggered by a version check at boot (`wpmovielibrary_version`), **not** by the activation hook (updates do not fire it).
- Unit of work = one movie, idempotent; done when `_wpmovielibrary_schema` ≥ 1. No TMDb call.
- Drivers: admin batches (time-boxed), WP-Cron as backup, on-read migration of a single movie on the front end, `wp wpmoly migrate`.
- State in `wpmovielibrary_migration`, shown on the dashboard.
- Enrichment from TMDb (snapshot for migrated movies) is a separate job **started by hand** from the dashboard, never automatic: `Import\Enrichment`, one movie at a time (`Movie_Importer` with the first sync rule, so 2.1 values that differ from TMDb are kept; then the missing poster and backdrop). Candidates: library movies (not import drafts/queued) with a TMDb id and no snapshot. Failures in `wpmovielibrary_enrichment`, skipped until a retry. Drivers: the dashboard panel (all movies or a chosen list; pause; waits on 429) and `wp wpmoly enrich --user=<admin> [--retry] [--limit=]`.
- Removing 2.1 data is a separate, later, confirmed action; never automatic.

Implementation (`includes/migration/`):

- `Migration::check_version()` runs at `init` priority 1 (translations can load, the registrars have not read the settings yet). The version is written before anything else runs, so a fatal error cannot rerun a step on every request. First run of 3.x on a 2.1 site → `start()`: the state first (batches run whatever happens next), then settings seeded (`Settings_Migrator::seed()`, a 3.0 value already set wins), settings report and default detail terms at `init` 20, each caught on its own (a failure is kept in the state's `errors` and shown on the dashboard); `rewrite_rules` deleted (rebuilt with the 2.1 bases), WP-Cron scheduled. First run on a site without 2.1 data: default terms and rewrite rules, as activation (network activation runs it on the main site only). Once an hour, an admin page load reopens a finished migration that has movies left (added after a return to 2.1.5).
- `Legacy` only reads 2.1: detection, `setting()` with the 2.1 defaults of `config/legacy.php` (2.1 stores only saved settings), hidden registration of the 2.1 taxonomies that hold terms of movies, on a 2.1 site only (`actor`, `collection`, `genre` are common names).
- `Movie_Migrator::migrate( $id, $dry_run )` never overwrites 3.0 data: a 3.0 meta that exists or a 3.0 taxonomy that has terms is kept, so a movie imported or edited before its turn is safe. Images: first backdrop → `backdrop_id`, first poster → featured image when there is none.
- `Migration::batch()`: lock (`INSERT IGNORE` of the lock option, released in a `finally`), one transaction per movie (per-write commits make it 3× slower), `wpmovielibrary_migration_current` marks a movie a dead batch was on so it is failed instead of retried forever (its post and taxonomy caches dropped first: a persistent object cache survives the rollback), term counting deferred (every plugin term recounted after a dead batch and at the end), dashboard stats invalidation suspended. A movie whose schema meta cannot be written fails.
- Drivers: `admin_init` (2 s), WP-Cron (10 s), dashboard panel through REST, `wp wpmoly migrate [--dry-run] [--retry]`, and single movies on `the_post`, `load-post.php` and `save_post_movie` (which also marks movies created in 3.0); on `the_post`, besides the movie of a single movie page, five movies a request at most, so a list right after the update does not migrate them all before it is served. A single movie skips failed movies and records its own failures; a `wpmovielibrary_migrating_{id}` transient marks it meanwhile, so another request leaves it alone and a request that died on it (older than 10 minutes) leaves a failure, not a fatal error on every view.
- The settings report stores rule ids, keys and snippets; labels come from `config/legacy.php` at display time.

## Architecture

### Pages & interfaces

- **Dashboard** — admin page (`/wp-admin/admin.php?page=wpmovielibrary`), server-side rendered HTML, Alpine.js for interactivity
- **Importer** — admin page, server-side HTML + Alpine.js (`admin/templates/importer.php`, `admin/assets/js/importer.js`), the 4.0-alpha1 logic in two columns: titles input and drafts manager (auto-match, matching dialog, bulk actions) on the left; counters, queue and log on the right. Drafts are `import-draft` movies holding the movie block; matching runs the editor's import (snapshot, meta, terms) and takes TMDb's title; queued movies (`import-queued`, `menu_order`) are completed step by step by the page (`data` when there is no snapshot, `poster`, `backdrop`, `publish`) and published directly. 2.1 drafts and queued movies are taken over as they are. `Import\Manager` holds the logic; every write suspends the dashboard stats invalidation and flushes once.
- **Movie editor** — `MovieEditor` (`blocks/movie/editor/`), everything about a movie in one place after the 3.0.0-beta editor: headbox (backdrop, poster, title, directors, rating), details (read/edit, per-field TMDb status and revert; the local release date and certification show the country they are from, `tmdb_values.release_country`, as a code: Windows browsers draw no flag emoji), cast (snapshot cast, toggles the actor taxonomy), crew (snapshot, by department, read only: no crew taxonomies beyond directors, decided 2026-12-22), terms (`terms-field.js`, token fields in the details for directors, genres, production companies, countries, spoken languages and keywords, whose core boxes and panels are hidden; suggestions searched for the large ones; actors and collections keep core's), posters and backdrops (pick from the snapshot; language, size and ratio filters, each shown only when it tells images apart; a click selects images, downloaded together, two at a time, with a progress bar and a stop; only "Use as poster" / "Use as backdrop" changes the movie's image). It needs only a movie id and core-data — never a block editor API — so it can be mounted elsewhere (the classic editor's meta box, below). Mounted by the Gutenberg block `wpmovielibrary/movie` (`blocks/movie`), dynamic: the movie editor in the editor, the movie card on the site (`render.php`, lot 8). It is the `template` of the `movie` post type and stays out of the inserter (`inserter: false`); an editor plugin (`registerPlugin`, so it runs inside the block editor provider, after its sync) inserts it at the top of movies without it, not persisted. The classic-theme card injection only serves movies without the block. The editor edits the meta (`_wpmovielibrary_` keys in REST, unprefixed in the editor; prefix and taxonomy names/REST bases from `window.wpmovielibraryMovieEditor`, printed by `Registrars\Blocks`); choosing a poster or backdrop downloads it if needed (immediate) and edits `featured_media` / `backdrop_id` (saved with the movie); after `/import` or `/images` the block receives the record again and keeps the user's unsaved meta edits; after an import it downloads the poster and backdrop the movie lacks. A movie without TMDb id shows its details below the search as soon as it has some, or after "Fill in by hand".
- **My details** — `blocks/movie/editor/my-details.js`: rating, status (one), media, format, language, subtitles (`FormTokenField`, new terms allowed). One component mounted in three places over the same edited record: a classic meta box below "Publish", the movie inspector (`PluginDocumentSettingPanel`) and the block inspector. Core's boxes and panels for the details taxonomies are hidden. Creating a term holds saving (`use-save-lock.js`, or the classic form's lock).
- **Classic editor meta box** — `Admin\Metabox` (`admin/class-metabox.php`) and `blocks/movie/metabox.js` (extra entry in `webpack.config.js`): the same `MovieEditor` for movies opened without the block editor. Loaded only when `use_block_editor_for_post()` is false (Classic Editor plugin, its per-post choice included, or the block editor turned off for movies); with `show_in_rest` off, the box only explains that the editor needs the REST API. The classic form is the only thing that saves: on `formdata`, the script adds the editor's changed meta and terms (ids) as JSON (`wpmovielibrary_movie`), which `Metabox::save()` writes on `save_post_movie`, validated by the REST meta schema. The title and the featured image box are kept in sync both ways; what the editor does to actors shows in their box (terms without a box go as ids), and a box the user did not touch is not sent (core would match terms by name and split names on commas). The form is held while the editor writes through the plugin's routes.
- **Movie list** — the movie list screen (`edit.php?post_type=movie`): `Backstage::indexes()` renders `Admin\Movies` (`admin/templates/movies.php`, `admin/assets/js/movies.js`) in the `movies` layout variant, which covers the core list table (`body.js … .is-movies + .wrap` hidden). Without JavaScript, or with `mode=classic` ("Classic list" link), the core table shows under the plugin header. Alpine over `GET /wpmovielibrary/v1/movies`: search (title and original title), filters (taxonomy terms: listed when a taxonomy has at most 60 terms, else searched through the core term endpoint; year, runtime and rating ranges, not rated, TMDb state), status tabs, sortable columns (chooser remembered in `localStorage`), terms, years and TMDb states in cells add their filter, removable filter chips, pages; bulk publish / trash (core REST) and TMDb enrichment (`/enrichment/{id}`, waits on 429). The query lives in the URL fragment (`#genre=12,14&year=1990-1999&orderby=year&order=desc`), so the core list query of the page is untouched and back/bookmarks work. Links made for the core list keep their meaning: without a fragment, `post_status`, `s` and taxonomy query vars (`wpmoly_genre=slug`, `taxonomy`+`term`) seed the first query (`Admin\Movies::initial()`), and filters the list cannot show (`author`, `m`, trash and other statuses) open the core list (`Backstage::is_classic_list()`).
- **Admin menu** — "My Movie Library": Dashboard, the movie list (the post type's `show_in_menu`), the four general taxonomies, collections first (`Backstage::menu()`, slugs spelled with `&amp;` as core's own so the current entry is found; `parent_file` opens the menu on every plugin taxonomy screen), Importer, Settings. The About page is registered in the menu for its title and taken out at `admin_head`.
- **Admin bar** — `Admin_Bar` (`includes/class-admin-bar.php`, both sides, users who can edit movies): Dashboard, then a movies group (all movies, add new, import) and a plugin group (settings, about); items per capability, filter `wpmovielibrary/admin_bar/items`; icon = the menu icon as a CSS mask, inline on core's `admin-bar` stylesheet.
- **About** — admin page `wpmovielibrary-about` (`Admin\About`, `admin/templates/about.php`, `about.css`, screenshots in `admin/assets/images/about/`, taken in English from the local site): what's new in 3.0, a "Coming from 2.1" panel on 2.1 sites, credits (2.1 contributors, TMDb notice), links. Opened once by `Backstage::about_redirect()` when `Migration::check_version()` set `Migration::ABOUT` (first run of 3.x, or a new minor version; not inside update screens nor after a bulk activation); then from the admin bar, the version in the plugin header and the plugins screen (Settings and About action links).
- **Settings** — admin page, server-side rendered; the URL bases are on the core Settings → Permalinks screen (`Admin\Permalinks`, invoked on `load-options-permalink.php`, saved with the core nonce before core redirects and flushes)
- **Front end** — `Frontstage` wires it; everything reads movies through `Display\Formatter` (2.1 keys → 3.0 meta, taxonomies or snapshot; 2.1 list meta as fallback for unenriched movies; `movie()` migrates an unmigrated movie on read). The movie card (`Display\Card`, `public/templates/card.php`) is the block's `render.php` and is injected in the content of movies without the block (`display.card` on classic themes, always first on block themes). Its style is the `display.theme` setting (filter `wpmovielibrary/card/theme`): `card` (3.0) or one of the 2017-19 headboxes reintroduced at the maintainer's request, `poster`, `tabs`, `tabs-boxed`, `sheet`, `vintage` (`card-{theme}.php`, `tabs-boxed` shares `card-tabs.php`; neutral names, 2.1 `headbox-theme` mapped by `Settings_Migrator`), or `custom`, the user's composition (below), with `public/assets/js/card.js` for tabs and "Show details" (everything visible without JavaScript) and inline SVG icons from `Card::icon()`. Every style lists the movie's images of the media library (`Card::gallery()`; the card, poster and sheet styles only when there are others than the poster and backdrop above), opened, like `[movie_images]`, in a lightbox (`public/assets/js/gallery.js`: a native `<dialog>` and CSS scroll snapping, no library; plain links without JavaScript or with the filter `wpmovielibrary/display/lightbox` off). `display.slideshow` (off by default) shows up to four other backdrops in turn behind the title on movie pages (card, poster and vintage styles; held in a `<template>`, loaded one at a time by `card.js`, pause button, none with reduced motion); the settings page shows each style as a radio card with a wireframe (`admin/assets/images/card-styles/{style}.svg`) and a description. Block themes get `single-movie`, `archive-movie` and taxonomy archive templates (`public/templates/block-*.php`, `register_block_template`). `Display\Shortcodes`: the 13 2.1 shortcodes and aliases with their 2.1 attributes. `includes/widgets/`: the 4 2.1 widgets under their 2.1 ids (WordPress drops placed widgets whose class is missing). `Display\Legacy_Archives` (2.1 sites only): 2.1's filtered and sorted archive URLs, matched on `parse_request` (keys and values untranslated through `wpmoly_l10n_rewrite`), served as 2.1 served them — the archive page or the movie archive filtered (`filter()`: 3.0 meta and terms, snapshot or 2.1 meta for countries, languages, companies and crew); `redirect_canonical` off for them, titles as 2.1 ("Movies by Rating: 3.5"). `Display\Archive_Pages` (every site): the pages chosen in the `archives.*` settings (movie, collection, genre, actor, director; seeded from 2.1's `*-archives`, and on a 2.1 site with none stored its 2.1 settings stand for them; "Create the missing pages" on the settings screen) show the movie poster grid (or titles, or cards) or a taxonomy's terms, with 2.1's letter and sort menu and pages, around the page content; grid size, sorts and menus from the 2.1 settings or their 2.1 defaults. On 2.1 sites their links are 2.1's URLs (`Legacy_Archives::url()`); elsewhere query arguments (`?letter=B&orderby=count&order=DESC`, `Legacy_Archives::query_route()`, no meta filters) and the list's page variable. The settings screen warns when the movie page has the movie base as address (the archive wins on non-2.1 sites). Block patterns (`Registrars\Patterns`, `config/patterns.php`, markup in `public/patterns/{key}.php`, category "Movie Library"): "Latest movies" and "Movie library", on the movie grid block and core blocks (Terms List with `taxonomy`). The movie grid block `wpmovielibrary/movies` (`blocks/movies/`, dynamic, `Display\Movie_Grid`): published movies from `Query\Movies::published()`, as posters (`Shortcodes::movie_list()`, a blank poster for the movies without one) or as cards in the site's style (`Card::render()` with `linked`, the title linking to the movie); terms of any plugin taxonomy (ids in the `terms` attribute, by taxonomy key; list printed as `window.wpmovielibraryMovieGrid`), years, lowest rating, order, pages with `Shortcodes::page_var()`; filter `wpmovielibrary/grid/query`; previewed in the editor with `ServerSideRender`. The user's own card (`Display\Composition`, `display.theme` = `custom`): a synced pattern (`wp_block`, ID in `display.composition`) created from the pattern `wpmovielibrary/movie-card` by the "Create my composition" button of the settings (which does not change the style), edited in the block editor, rendered by `Card::render()` for each movie with `postId`/`postType` as context and the movie as current post; title and poster link in lists only, the title is an h1 where the page has no other. Without a published composition, the style is `card`; cards inside a composition are in the `card` style, a movie's own card is empty in its composition (no nesting). The movie data block `wpmovielibrary/movie-field` (`blocks/movie-field/`, `Display\Movie_Field::FIELDS`): one `Formatter` key (crew jobs of the snapshot included, `Formatter::CREW`) or the backdrop, nothing when the movie has no value; its variations are in the inserter for synced patterns and in the Site Editor only. Not block bindings: an empty value must leave no empty paragraph, and their editor API is incomplete in WordPress 6.7. `Display\Redirects`: on 404s only, 301 to the term for a taxonomy key under the movie base, 302 to the movie archive for what cannot be read. Paginated lists of one page each read their own variable (`_page` as in 2.1, then `_page2`…, `Shortcodes::page_var()`). One stylesheet, `public/assets/css/public.css` (handle `wpmovielibrary`, enqueued by what renders), colours from the theme; `public/assets/js/widgets.js` for the widget menus.

### Directory structure

```
wpmovielibrary.php   # Plugin bootstrap — defines constants, loads class-library.php and Activator, registers activation/deactivation hooks, instantiates the main class
uninstall.php        # Runs Support\Uninstaller (procedural bootstrap, like the main file)
includes/
  class-library.php  # Main plugin class (Library) — bootstraps rehearsal/background/foreground
  class-admin-bar.php # Admin bar menu (both sides)
  registrars/        # WordPress object registrars (one class per concern)
  tmdb/              # TMDb layer (server-side only): Client, Mapper, Movie_Importer, Images
  import/            # Bulk importer: Manager (drafts, matching, queue steps); Enrichment (TMDb data for migrated movies); Term_Backfill (new taxonomies from stored snapshots)
  rest/              # REST routes (wpmovielibrary/v1)
  query/             # Movies: search, filter, sort and page the library (admin list, movie grid block)
  migration/         # 2.1 → 3.0 migration: Legacy (2.1 reader), Settings_Migrator, Movie_Migrator, Migration (state, drivers)
  cli/               # WP-CLI commands (`wp wpmoly migrate`)
  support/           # Stateless infrastructure: Activator, Uninstaller, Template, helpers.php
  display/           # Front end: Formatter, Card, Shortcodes, Redirects, Archive_Pages, Legacy_Archives, Movie_Grid, Movie_Field, Composition
  legacy/            # The 2.1 PHP API for 2.1 themes: API (logic), functions.php and WPMOLY_* shims (2.1 sites only)
  widgets/           # The 2.1 widgets: Widget (base), Details, Movies, Statistics, Taxonomies
config/              # Plain-PHP arrays defining post types, taxonomies, meta, statuses, defaults, l10n
admin/
  class-backstage.php
  class-metabox.php  # The movie editor in the classic editor
  pages/             # Single-action page classes (one per admin page)
  traits/
  templates/         # Plain PHP templates: layout, pages, partials/
  assets/
public/
  class-frontstage.php
  templates/         # Plain PHP: card and card-{theme}, movies (lists), block-single / block-archive (block template markup)
  patterns/          # Block pattern markup, one file per pattern of config/patterns.php
  assets/
blocks/              # Gutenberg blocks — built by @wordpress/scripts
languages/
bin/                 # Development tools, not released: i18n.sh (translation files), package.sh (release zip in dist/, files listed in .distignore left out)
```

New directories follow the same pattern: one class per file, namespace matching the directory. Add them to this tree when they are created.

### REST API

Custom namespace `wpmovielibrary/v1`, registered by `REST\Controller`. Everything else goes through core REST endpoints (meta registered with `show_in_rest`; read-only fields of `/wp/v2/movies` in the `edit` context: the snapshot as `tmdb_snapshot`, what it maps to as `tmdb_values` (`meta`, term names), the TMDb images already downloaded as `tmdb_images` (attachment `id`, `type`, `url` by TMDb path)).

| Route | Permission | Purpose |
|---|---|---|
| `GET /tmdb/search?query=&year=&page=` | movie `edit_posts` | TMDb search, normalized by `Mapper::search_results()`; `tt…` (IMDb, through `find`), `tmdb:{id}` or a bare number look the movie up directly |
| `GET /tmdb/movies/{tmdb_id}` | movie `edit_posts` | Normalized TMDb details, preview only, nothing written |
| `GET /movies?search=&{taxonomy key}=&year=&runtime=&rating=&unrated=&tmdb=&post_status=&orderby=&order=&page=&per_page=` | movie `edit_posts` | `Query\Movies`: taxonomy keys take term ids (any of them; several taxonomies all match), ranges are `min-max` with either end optional, `tmdb` is `synced`/`pending`/`none`, `post_status` among publish/future/draft/pending/private (private only with `read_private_posts`; `status` is the detail taxonomy), `orderby` `title`/`year`/`runtime`/`rating`/`date` (numeric sorts keep movies without the value, last). Returns `items` (`Movies::item()`: id, titles, year, runtime, rating, `tmdb`, status, date, poster, `terms` by taxonomy key, links), `total`, `pages`, `filters` (names of the filtered terms) and `counts` by status |
| `POST /movies/{id}/import` (`tmdb_id`, `update_title`, `refresh`) | `edit_post` | Fetch TMDb (`refresh` skips the cache), write snapshot + effective meta + terms with the refresh rule; returns effective `meta`, `terms`, `images`, `kept` (fields kept because edited) and `fetched` |
| `POST /movies/{id}/images` (`type`: `poster`\|`backdrop`, `path`, `featured`) | `edit_post` + `upload_files` | Download an image into the media library (size from `wpmovielibrary/import/image_size`, default `original`); `featured` makes it the poster (featured image) or the backdrop (`backdrop_id`), default only when the movie has none; 201 when created, 200 when reused |
| `POST /movies/{id}/actors` (`person_id`) | `edit_post` | Find or create the actor term of a member of the movie's snapshot cast (`Movie_Importer::cast_term()`), so authors can add actors from Casting without `edit_terms`; returns `id`, `name`, `meta`; the movie itself is not changed |
| `GET /import?status=&page=&per_page=&search=&exclude=&orderby=&order=` | `manage_options` | Import drafts or queued movies (`exclude`: ids left out, the queue runner's failed movies) (`Manager::item()`: id, title, `tmdb_id`, `synced`, year, directors, poster, `duplicate`) with the importer `counts` |
| `POST /import` (`titles`, at most 100) | `manage_options` | Create import drafts |
| `POST /import/{enqueue\|dequeue\|delete}` (`ids`) | `manage_options` + `edit_post` / `delete_post` per movie | Queue matched drafts, put queued movies back, delete drafts with their images |
| `POST /import/{id}/match` (`tmdb_id`) | `manage_options` + `edit_post` | Import the TMDb movie into the draft, TMDb title included |
| `POST /import/{id}/step` (`step`: `data`\|`poster`\|`backdrop`\|`publish`) | `manage_options` + `edit_post` (+ `publish_post` to publish) | One queue step; TMDb errors keep their status and `retry_after`; `publish` refuses a movie without snapshot (409) |
| `GET /enrichment` | `manage_options` | Enrichment state (`Enrichment::summary()`): `message`, `pending`, `enriched`, `without_id`, `failed` |
| `GET /enrichment/movies?page=&per_page=` | `manage_options` | Movies to enrich (TMDb id, no snapshot, not failed), by title |
| `POST /enrichment/{id}` | `manage_options` + `edit_post` | Enrich one movie (first sync rule, missing poster/backdrop); returns `kept` labels; a 429 is returned as is, other errors mark the movie failed |
| `POST /enrichment/retry` | `manage_options` | Forget the failures |
| `GET /migration` | `manage_options` | Migration state (`Migration::summary()`): progress, failed movies, settings report with labels |
| `POST /migration/batch` (`retry`) | `manage_options` | Migrate a batch (2 s, 50 movies); `retry` clears the failures first |
| `POST /migration/dismiss` | `manage_options` | Hide the settings report |

`/movies/{id}/import` and `/movies/{id}/images` refuse a trashed movie (409).

The TMDb → plugin mapping lives **only** server-side (`Mapper`), shared by the editor block, the importer and enrichment. `/import` writes meta outside the editor's entity store: the block must refresh the edited record from the response, or a later editor save writes stale meta back.

### TMDb API

- The plugin must work **without any personal TMDb key**. By default, calls go through the relay, `https://api.wplibraries.com/3/…` (repository `wpmovielibrary/wpmovielibrary-relay`), which forwards a whitelisted subset of TMDb v3 (`src/Routes.php` in the relay). Any new TMDb call must be on that list, or the list extended in the relay first.
- Every relay request sends the WordPress User-Agent and an `X-WPMoly-Version` header. The `WPMOLY_API_RELAY_URL` constant overrides the relay URL.
- A personal key is optional; with one, calls go straight to `api.themoviedb.org` (v3 key as `api_key`, v4 token as Bearer).
- TMDb is called server-side only. The key never reaches the browser.
- The readme's "External services" section documents the relay. Keep it accurate when what is sent changes: WordPress.org requires it.
- `TMDb\Client` caches successful responses in `wpmovielibrary_tmdb_{md5}` transients for a day, searches for ten minutes (the key includes the source, relay or TMDb; filter `wpmovielibrary/cache/expiration` with the path, 0 = no cache). A 429 becomes a `wpmoly_tmdb_rate_limited` error with `retry_after` (seconds, from a `Retry-After` in seconds or an HTTP date) in its data, for the import queue.
- The snapshot request is `movie/{id}` with `append_to_response=credits,release_dates,external_ids,alternative_titles,images,videos,keywords`. `Movie_Importer::trim()` trims it before it is stored and mapped: key crew jobs only (`wpmovielibrary/snapshot/crew_jobs`), unused people and image fields dropped, every image kept (`wpmovielibrary/snapshot/image_limit`, 0 = all). Mapping reads the trimmed response, so a refresh compares like with like.
- Local release date and certification come from the country setting (theatrical release preferred), with the US release as fallback (`wpmovielibrary/tmdb/fallback_country`). `vote_average` → `tmdb_rating`; `rating` is personal and never written by the importer.
- Terms are matched by TMDb id (term meta `_wpmovielibrary_tmdb_id`) when known, else by name (a term matched by name gets the id). Actors: first 20 in billing order (`wpmovielibrary/import/actor_limit`). Countries and spoken languages have no TMDb id: matched by slug, their ISO code, and named in the site language. All imported terms pass through `wpmovielibrary/import/terms`. A taxonomy the snapshot says nothing about (`keyword` before 2026-12-22) is left out of the mapping, not emptied.
- `Import\Term_Backfill` fills taxonomies added after movies were imported (production companies and countries, spoken languages) from their stored snapshots, without TMDb: one second per admin page load until done, once by `VERSION` (raise it when a snapshot-fed taxonomy is added). `Formatter` reads the snapshot for the movies not filled yet. Keywords come with the next refresh.
- Refresh rule (`Movie_Importer`): a meta, taxonomy or the post title whose current value still equals what the previous snapshot of the same TMDb movie gave (the mapped meta and terms stored with it in `_fetched.values`, so that a later change of country, filter or mapping does not make fields look edited) is updated; otherwise it was edited and is kept (reported in `kept`). First sync without any snapshot (migrated or hand-typed movie, same TMDb id or none): non-empty values that differ are kept, only empty ones filled. After another TMDb id was picked, everything is written.

## Requirements

- WordPress 6.7+, PHP 8.1+, in the readme and the plugin header: WordPress.org withholds 3.0 from sites that cannot run it, and they stay on 2.1.5.
- `WPMOLY_VERSION` is `3.0.0`, `@since 3.0.0` on everything new; existing `@since 6.0.0` become `3.0.0`.

## Templating system

Admin pages are plain PHP templates in `admin/templates/`, rendered by `WPMovieLibrary\Support\Template` (`includes/support/class-template.php`, not a singleton). It includes a template with its data as local variables (`extract`, `EXTR_SKIP`) and returns the output; nothing is compiled or cached. A plain-PHP engine replaced the Blade-like one before 3.0 was released (decided 2026-12-19): make-pot, the WPCS sniffs and Plugin Check read the templates as they are.

```php
use WPMovieLibrary\Support\Template;

$engine  = new Template( WPMOLY_PATH . 'admin/templates' );
$content = $engine->render( 'dashboard', $data );
echo $engine->render( 'layout', array_merge( $data, [ 'content' => $content ] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
```

- `render( $name, $data )` returns a template's output; inside it, `$this->partial( 'partials/…', $data )` echoes a partial with the page data plus its own. Names are slash paths without `.php` (`[a-z0-9/-]` only).
- The `Renderable` trait renders a page then `layout` (plugin header, menu, `$content`, optional `$variant` as `is-{variant}`). On the movie list, `Backstage::indexes()` renders `Admin\Movies` (variant `movies`), or with `mode=classic` `layout` alone, without content (`is-header`, in the page flow), above the core list table.
- Each template starts with a docblock listing its variables (`@var`), the `ABSPATH` guard, then `// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound` when it assigns variables (they are local to `Template::load()`), defaults for optional data (`$x ??= …`) and what it computes, then the markup.
- Escape at output, per context: `esc_html_e()` / `esc_attr_e()` for strings, `esc_html()`, `esc_attr()`, `esc_url()` for values; `selected()`, `checked()`, `wp_nonce_field()` echo. Raw output only for HTML built escaped (static SVG, escaped initials, `$content`, core image markup), each with a justified `phpcs:ignore`.
- JSON in an attribute (Alpine `x-data`): `esc_attr( wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) )`. Without the flags, an entity already in the data (`&quot;`) survives `esc_attr` (no double encoding) and closes the JSON string once the browser decodes the attribute.

## Dashboard caching

- **`wpmovielibrary_dashboard_totals`** — cheap aggregate counts (`wp_count_posts`, `wp_count_terms`). Expiry-based (`MINUTE_IN_SECONDS`), never invalidated by hand.
- **`wpmovielibrary_dashboard_taxonomy_stats`** — per-term aggregation for the taxonomy panels (movie count, distinct genre count, average rating), flat array indexed by `{taxonomy}_{term_id}`, each entry `[ 'movie_count' => int, 'genre_count' => int|null, 'avg_rating' => float|null ]`. Never expires; busted explicitly.

The stats transient is invalidated by static callbacks in `WPMovieLibrary\Admin\Dashboard`, wired once by `Dashboard::register_cache_invalidation()` from `Library::rehearsal()` (not `background()`, so REST changes from the editor and importer also bust it). Hooks: `save_post_movie`, `deleted_post` (movies), `set_object_terms` (the plugin's public taxonomies).

Every mutation drops the whole transient: batch jobs call `Dashboard::suspend_cache_invalidation( true )`, run, resume and call `flush_stats_cache()` once (the migration and every `Import\Manager` write do).

## Dashboard taxonomy panels

Three leaderboards side by side (`col-span-4`, as in 2.1: less scrolling): collections, genres, actors. The directors leaderboard is commented out in `Admin\Dashboard`, to come back with persons (3.2). `Admin\Dashboard` builds `$leaderboards` (key → `title`, `empty`, `view_all` (an `_n()` string with `%s`), `total`, `taxonomy`, `terms` (top 12 by count), `max` (count of the leader)); `dashboard.php` loops it into the generic `partials/leaderboard`, which picks each row's visual and renders `partials/taxonomy-row`, then a footer "View all *n* …" link to `edit-tags.php?taxonomy={taxonomy}&post_type=movie`.

`partials/taxonomy-row` variables: `term`, `rank`, `visual` (raw HTML), `variant`, `movie_count`, `genre_count`, `avg_rating`, `bar_width` (integer percentage), `bar_color` (hex). A long name pushes the counts to a second line instead of being cut.

`variant`, rendered as `is-{variant}` on the visual element:

- `portrait` — hatched disc standing in for a person photo: directors with monospace initials (`wpmovielibrary-taxonomy-row-initials`, first and last meaningful words), actors with a shared silhouette SVG.
- `icon` — solid rounded tile holding a monochrome glyph: genres from `admin/includes/genre-icons.php`, by slug, else by the term's TMDb genre id (`Dashboard::GENRE_TMDB_IDS`, so translated or renamed genres keep their icon); collections share a stack glyph.

`taxonomy_stats` (per-term aggregation, see Dashboard caching) and `term_colors` (bar color by term ID, `Dashboard::get_term_colors()` on the eight-step `Dashboard::$bar_shades` ramp) are shared by the panels.

Bar width and color are passed as `--wpmovielibrary-bar-width` / `--wpmovielibrary-bar-color` custom properties; every style rule stays in `dashboard.css`. No other inline styles.

An empty library (no published movie) shows `partials/welcome` (import or add a movie, movies waiting in the importer) instead of the movie panels and leaderboards. The sidebar's library widget counts movies, drafts, import drafts and queued imports, and links the four taxonomies; every label is a complete translatable string.

## Admin colours

The teal of the 3.0 identity ("Alien³") is kept for the brand only, so the plugin does not stand out of wp-admin:

- **Brand** (`--wpmovielibrary-accent*`, `-night`, `-glow`): plugin header and menu, night surfaces (rating widget, matcher dialog, editor headbox), leaderboard icons and bars, migration progress, and the calls to action of the plugin's features: `button-primary is-brand` (start import, enrich, import from the welcome panel or the empty movie list, rate the plugin). Other primary buttons stay WordPress primary buttons.
- **Interface**: links, focus, selection, active tabs and sorts, toggles follow the user's admin colour scheme, `var(--wp-admin-theme-color, #3858e9)` and its `-darker-10/-20`. The plugin never overrides `--wp-admin-theme-color`. Status markers use the WordPress notice colours.
- **Neutral**: surfaces, borders and text in WordPress greys (`#f0f0f1`, `#f6f7f7`, `#dcdcde`, `#c3c4c7`, `#1d2327`, `#50575e`), no tinted backgrounds.

## Admin icons

Material Symbols, Sharp, filled (Apache 2.0), inline SVG in the templates, coloured by the CSS `fill`: the square, solid look of WordPress. One set only, never mixed with another (Font Awesome Pro is not GPL-compatible; Font Awesome Free and WordPress icons were tried and rejected: rounded or outlined). The Facebook link keeps its Font Awesome Free brand icon (CC BY 4.0, attribution comment kept in the SVG). Provenance, licence and the icon of each use in `admin/assets/icons/` (README, LICENSE); credits in the readme.

## PHP code conventions

- PHP 8.1+, strict WordPress coding standards
- Root namespace `WPMovieLibrary` with grouped sub-namespaces (see below)
- All classes follow the singleton pattern with `private __construct()`, `private static $_instance`, and `public static get_instance()` calling a `private init()`
- Hooks are registered in `init()`, never in the constructor — registrar classes hook their own `register()` callback to the `init` action from their own `init()` method
- Class files named `class-{name}.php`, one class per file
- Docblocks on every class, method and property — include `@since`, `@access`, `@param`, `@return`; `@static` for static properties and methods
- No procedural code outside of the main plugin file `wpmovielibrary.php`
- Constants: `WPMOLY_VERSION`, `WPMOLY_PATH`, `WPMOLY_URL`
- Dependencies loaded explicitly via `require_once` in `load_dependencies()`, no autoloader. Feature-specific files may be required lazily at first use.
- No static utility methods, no helper functions — logic belongs in dedicated classes
- Every PHP file starts with an `ABSPATH` guard (config files and templates included), every folder holds a silence `index.php`. Output escaped, input sanitized, nonces and capabilities checked on every write: zero errors on the WPCS security sniffs and Plugin Check.
- **Exception:** the 2.1 PHP API in `includes/legacy/` (decided 2026-12-21): `functions.php` (the `wpmoly_*` functions 2.1 themes call) and the global `WPMOLY_Movies`, `WPMOLY_Utils`, `WPMOLY_Settings` classes, each guarded by `function_exists`/`class_exists`, thin shims over `Legacy\API`, which holds the logic and hooks the 2.1 format filters (`wpmoly_format_movie_{key}`, `wpmoly_movie_rating_stars`, `wpmoly_movie_meta_link`). Loaded by `Library::legacy()` only on a site that ran 2.1 and while `display.legacy_api` is on (default on, shown as "Compatibility mode" in the settings on 2.1 sites only). Read-only, values in their 2.1 shape from 3.0 data. Never add 3.0 features there.
- **Exception:** `config()` in `includes/support/helpers.php` (namespace `WPMovieLibrary\Support\Helpers`) — the only permitted procedural helper. Do not add others.
- **Exception:** admin page classes under `admin/pages/` (`Dashboard`, `Settings`, `Importer`, `Movies`, `About`, namespace `WPMovieLibrary\Admin`) are **single-action classes**: one public `__invoke()` that collects data and renders the matching template, instantiated on demand by `Backstage` (`( new Dashboard )()`). Template wiring lives in the `Renderable` trait (`admin/traits/trait-renderable.php`), `protected render( string $template, array $data = [] ) : void`. `WPMovieLibrary\Admin\Settings` (the page) imports the business class as `use WPMovieLibrary\Settings as SettingsManager;`.
- **Exception:** widgets (`includes/widgets/`) extend `WP_Widget` and are instantiated by WordPress: no singleton. Their fields are declared once in `fields()` (form, saving, defaults).
- **Exception:** `Activator` (`includes/support/class-activator.php`) is fully static, registered with `register_activation_hook()` and `register_deactivation_hook()` (deactivation only unschedules the migration and drops the rewrite rules). Activation does **not** run on updates: anything an update needs (migration, new defaults) runs from the version check at boot, never from `Activator`.
- **Exception:** `Uninstaller` (`includes/support/class-uninstaller.php`) is fully static and runs from `uninstall.php` without the plugin loaded (no plugin class, hook or config may be used). Always: 3.0 options and transients (`wpmovielibrary_*`), the migration cron, rewrite rules, on every site of a network. With `uninstall.delete_data` (decided 2026-12-19: the whole library), also every `movie` post with the images 3.0 or 2.1 downloaded (other attachments are kept, detached), the terms of the `wpmoly_*` taxonomies and those of the 2.1 ones listed in `wpmovielibrary_legacy_taxonomies` that are set on nothing but movies (only terms set on movies when another active plugin registers the name), the 2.1 options (`wpmoly_*`, `_wpmoly_*`) and the placed widgets' options: the only place 3.x removes 2.1 data, at the user's explicit request. Without it, no 2.1 key is touched.

### Namespaces

| Namespace | Directory | Members |
|---|---|---|
| `WPMovieLibrary` | `includes/`, `admin/`, `public/` | `WPMovieLibrary` (main), `Backstage`, `Frontstage`, `Settings`, `Admin_Bar` |
| `WPMovieLibrary\Admin` | `admin/pages/` | `Dashboard`, `Settings`, `Importer`, `Movies`, `Permalinks`, `About` (single-action page classes) |
| `WPMovieLibrary\Registrars` | `includes/registrars/` | `Post_Types`, `Post_Statuses`, `Post_Meta`, `Taxonomies`, `Term_Meta`, `Blocks` (from `build/`, skipped when not built), `Patterns` |
| `WPMovieLibrary\Support` | `includes/support/` | `Activator`, `Uninstaller`, `Template` |
| `WPMovieLibrary\TMDb` | `includes/tmdb/` | `Client`, `Mapper`, `Movie_Importer`, `Images` |
| `WPMovieLibrary\Import` | `includes/import/` | `Manager`, `Enrichment`, `Term_Backfill` |
| `WPMovieLibrary\REST` | `includes/rest/` | `Controller` |
| `WPMovieLibrary\Query` | `includes/query/` | `Movies` |
| `WPMovieLibrary\Migration` | `includes/migration/` | `Legacy`, `Settings_Migrator`, `Movie_Migrator`, `Migration` |
| `WPMovieLibrary\CLI` | `includes/cli/` | `Command` |
| `WPMovieLibrary\Display` | `includes/display/` | `Formatter`, `Card`, `Shortcodes`, `Redirects`, `Archive_Pages`, `Legacy_Archives`, `Movie_Grid`, `Movie_Field`, `Composition` |
| `WPMovieLibrary\Legacy` | `includes/legacy/` | `API` (2.1 PHP API; global `wpmoly_*` functions and `WPMOLY_*` classes beside it) |
| `WPMovieLibrary\Widgets` | `includes/widgets/` | `Widget` (abstract), `Details_Widget`, `Movies_Widget`, `Statistics_Widget`, `Taxonomies_Widget` |
| `WPMovieLibrary\Support\Helpers` | `includes/support/helpers.php` | `config()` (function) |

Cross-namespace consumers import via `use` (`use function WPMovieLibrary\Support\Helpers\config;`). Add new classes to the sub-namespace matching their role; new sub-namespaces (e.g. `Migration`) only for a new role.

### Configuration files

Plugin data is defined in `config/` as plain PHP arrays:

- `config/post-types.php`, `config/post-statuses.php` — the movie rewrite slug comes from the `permalinks.movie` setting, set by `Post_Types`.
- `config/settings.php` — the settings schema: `group → key → { type, default, choices, sanitize, legacy }` (`legacy` = the 2.1 key(s) it is seeded from). Groups `tmdb`, `display`, `archives` (archive page IDs), `uninstall`, `permalinks`; the plugin settings form never saves `permalinks`. Checkboxes send a hidden `0` first. Keep it short ("decisions, not options"): every other 2.1 setting is a decision with a `wpmovielibrary/{area}/{name}` filter.
- `config/taxonomies.php` — see below
- `config/post-meta.php` — `post_type → key → register_post_meta args`; `Post_Meta` stores `_wpmovielibrary_{key}`, sets `single` and a default `auth_callback`. Must match the data model above. Never hardcode a meta key: `Post_Meta::key( 'rating' )`.
- `config/patterns.php` — block patterns: `key → register_block_pattern() properties` without `content` (read from `public/patterns/{key}.php`)
- `config/term-meta.php` — `key → args + taxonomies` (taxonomy keys); stored as `_wpmovielibrary_{key}` (`tmdb_id` on genre, actor, director, production company and keyword terms)
- `config/defaults.php` — default detail terms (status, media, format, language, subtitles), slug → translated label, matching the 2.1 values. Seeded on install and on migration.
- `config/l10n.php` — ISO country and language tables, for the formatter and settings.
- `config/legacy.php` — 2.1 setting defaults and the migration report rules (2.1 keys → label + snippet restoring the 2.1 behaviour through a filter).

Taxonomies: `group → key → args`, plus the object types they attach to. Groups set visibility defaults (`general`: public; `production`: companies, countries and spoken languages public, keywords not, none in the admin menu; `details`: per the data model table; others private). `Taxonomies` registers each as `wpmoly_{key}`; rewrite slugs come from the `permalinks.{key}` settings (2.1 values when migrated), details taxonomies live under the movie base (`/movies/media/dvd/`, as 2.1). Never hardcode a taxonomy name in code: `Taxonomies::name( 'genre' )`, `Taxonomies::names( 'details' )`. Object types go through the `wpmovielibrary/taxonomies/object_types` filter.

Taxonomy keys are singular (`actor`, `genre`, `director`, `spoken_language`…), never plural.

Registrar classes are thin: load config and loop. Each `init()` hooks `register()` to `init`; the main class only calls `get_instance()` from `rehearsal()`. **Taxonomies are registered before post types**: rewrite rules follow registration order, and the details archives must match before the movie attachment rule. `Settings` is loaded before the registrars (they read the permalink settings).

## JavaScript code conventions

### Tooling

- `@wordpress/scripts` (Webpack), not Vite. `npm run build` / `npm run start` run `wp-scripts` with `--webpack-src-dir=blocks`: blocks are discovered from their `block.json` and built to `build/{block}/`. Each output has an `index.asset.php` for registering/enqueueing.
- `@wordpress/scripts` is the only npm dependency; `@wordpress/*` packages are externalized to `wp.*` and must not be installed.
- Alpine.js 3.17.6 shipped in `admin/assets/js/vendor/alpinejs/` (WordPress.org forbids CDN scripts; provenance and update steps in its README), handle `wpmovielibrary-alpine`, deferred, minified unless `SCRIPT_DEBUG`. Page scripts load before it and register their components with `Alpine.data()` on `alpine:init`; templates use `x-data="wpmovielibrary…"`.
- `build/` is not committed (ignored); the release package includes it along with the sources. `npm run lint:js` reports `import/no-unresolved` on `@wordpress/*`: expected, they are externals.
- `useDebounce` (`@wordpress/compose`) cancels its pending call whenever its callback changes: pass a stable (`useCallback`) callback.

### React (blocks only)

- Functional components and hooks only
- `@wordpress/components` and `@wordpress/dataviews` where appropriate; no external UI libraries
- TMDb data only through the plugin's REST endpoints
- WordPress REST calls via `@wordpress/api-fetch` / `@wordpress/core-data`
- No inline styles

### Admin pages (dashboard, importer, movie list, settings)

- Server-side HTML, Alpine.js, no React. Write `x-on:`/`x-bind:`, not the `@`/`:` shorthands (one spelling across the templates).
- Without JavaScript the page must still work: hide Alpine-only markup with `x-cloak`, keep native fields as the submitted ones (`partials/searchable-select`)
- REST calls through `wp.apiFetch` (script dependency `wp-api-fetch`), which carries the nonce
- Importer: drafts are created through `POST /import` (100 titles a request, the page chunks longer lists); TMDb lookups and queue steps run one at a time, and a `wpmoly_tmdb_rate_limited` error waits `retry_after` before retrying

### General

- No jQuery, no direct `fetch()`
- Nonces via `wp_localize_script` or `@wordpress/api-fetch` middleware

## Text domain & i18n

A single text domain, `wpmovielibrary`, for every string including ISO country and language names (the `wpmovielibrary-iso` domain was merged in 2.1.5 and must not come back). Reuse 2.1 wordings where possible so existing translations apply.

Translations load at `init` 0 (`Library::load_textdomain()`): the translate.wordpress.org language pack first, then the translations shipped in `languages/`, which fill in what the pack lacks. 3.0 ships `fr_FR` (complete, decided 2026-12-19) and `de_DE` (the strings 2.1.5 had): `.po`, `.mo` and the JSON files of `build/movie/index.js`, `build/movies/index.js`, `build/movie-field/index.js`, `admin/assets/js/importer.js` and `admin/assets/js/movies.js` (`wp_set_script_translations` with the `languages/` path).

`bash bin/i18n.sh` regenerates the POT (make-pot, which translate.wordpress.org also runs on the released code), merges the shipped `.po` files onto it and rebuilds their `.mo` and JSON files (block strings mapped to the built script): run it after changing strings, with the block built, then translate the new French strings. `bin/` is a development folder, left out of the release package.

## Instructions for agents

### General behavior

- Analyze existing code before writing new code; follow the patterns
- Anything that stores data: check it against the data model above first. Never write a 2.1 key.
- Guard the 3.0 scope: items listed for 3.1+, later or dropped are not implemented without an explicit request
- When in doubt about a design decision, ask before implementing
- No new dependencies (Composer, npm) without explicit approval
- Prefer simple and explicit over clever and implicit

### PHP

- Singleton pattern as in existing classes; no procedural code outside `wpmovielibrary.php`; no static utilities or helper functions; explicit `require_once`
- Complete docblocks (`@since 3.0.0`, `@access`, `@param`, `@return`)

### JavaScript

- No jQuery, no `fetch()`, no React outside blocks, no inline styles, functional components only

### Testing

- Migration and downgrade are tested against a 2.1.5 fixture: a fresh WordPress + 2.1.5 with movies imported by 2.1.5, details, images, a shortcode page and widgets. Never test them on a development database.

### Language

- All code, comments, docblocks, variable names, `AGENTS.md` and commit messages in English, whatever the language of the conversation
