# WPMovieLibrary — Claude Code Instructions

## Project context

WPMovieLibrary is a WordPress plugin to manage a personal movie library, published on WordPress.org (slug `wpmovielibrary`). Version 2.1.5 is the current public release (December 2026, 100+ active installs). This branch (`master`) is **3.x**, the successor of 2.1.x.

3.x is built on the "v6" rewrite (branch `resurrection`, May–December 2026), the last of several abandoned rewrites (v2 Backbone, v3 2017-19, v4 React, Watchrd spinoffs). Every previous rewrite died from scope creep and from having no real user. 3.x has real users: **a 2.1 site must upgrade to 3.0 in place, with its data untouched, and keep working.**

Other branches:

- `2.1` — maintenance of 2.1.x (security fixes only). Released to WordPress.org SVN by hand.
- `resurrection` — the v6 code as it was before becoming 3.x. Frozen.

`docs/roadmap-3.0.md` lists what the v6 code still has to change to meet this file. Keep it up to date as items land.

## Scope — 3.0.0

- **TMDb import** — search and import metadata, posters and backdrops, through the WPMovieLibrary relay by default (see "TMDb API")
- **Bulk importer** — first-class: parse a list of titles, create drafts, automatic and manual TMDb matching, bulk data and image download. It was lost in every previous rewrite: it is the feature 3.0 must not ship without.
- **Dashboard** — library management (search, quick add, recently added, quick categorization, statistics), including the marketing panels (discover, documentation, rating, support)
- **Minimal settings** — TMDb key (optional), language, country, and the few display options blocks need. Reads 2.1 settings as they are stored.
- **Blocks** — movie card, movie meta and movie grid blocks, with presets; a Block Bindings source exposing movie meta to core blocks
- **Block-theme templates** — single movie and movie archive templates
- **2.1 compatibility** — all 2.1 shortcodes and widgets as thin shells, 2.1 hooks kept or deprecated (see "2.1 compatibility")
- **Security audit** before release (WPCS security sniffs and Plugin Check at zero, as for 2.1.5)

### 3.1 (do not implement in 3.0)

- Quick details editing (DataViews)
- Details (status, media, format, language, subtitles) move from meta to taxonomies
- Crew taxonomies (director, composer, photography…)
- Big meta cleanup: the TMDb JSON snapshot makes many meta unnecessary
- Card patterns, gallery and statistics blocks

### Later (do not implement, do not scaffold)

- Person management (`person` post type) and credits — this is what bloated v3
- Interactivity API filters on grids
- TV series, seasons and episodes

### Dropped for good (never reintroduce unless Charlie asks)

- Own movie editors and metaboxes (the block editor is the editor)
- Grid custom post type
- Custom archive pages, rewrite rules and URL filters
- Own REST API, except the TMDb endpoints below
- AlloCiné / IMDb / vintage headboxes
- License key

New ideas go to 3.1 or later, not into 3.0.

## 2.1 compatibility

This is the contract with existing sites. When v6 code and this section disagree, this section wins.

### Data stays as 2.1 stored it

- Post type `movie`, unchanged.
- Taxonomies `actor`, `collection`, `genre` keep their **historical unprefixed slugs**. In 2.1, `collection` holds directors (one term per director). New taxonomies (3.1 onwards) may be prefixed `wpmoly_movie_*`.
- Movie meta keep their 2.1 keys and **2.1 formats**: `_wpmoly_movie_{key}` for `tmdb_id`, `title`, `original_title`, `tagline`, `overview`, `release_date`, `local_release_date`, `runtime`, `production_companies`, `production_countries`, `spoken_languages`, `genres`, `director`, `producer`, `cast`, `photography`, `composer`, `author`, `writer`, `certification`, `budget`, `revenue`, `imdb_id`, `adult`, `homepage`. People and lists are comma-separated strings, not arrays.
- Details are meta in 3.0, with 2.1 keys and values: `_wpmoly_movie_status`, `_wpmoly_movie_media`, `_wpmoly_movie_rating` (personal rating, `0.0`–`5.0` by half steps), `_wpmoly_movie_language`, `_wpmoly_movie_subtitles`, `_wpmoly_movie_format`.
- `_wpmoly_movie_data` (2.1 aggregate) is read if needed, never required.
- Image attachments imported by 2.1 carry `_wpmoly_image_related_tmdb_id`, `_wpmoly_poster_related_tmdb_id` or `_wpmoly_backdrop_related_tmdb_id`. 3.0 must recognise them so that it does not download the same image twice.
- New meta are allowed (e.g. `year`, `tmdb_rating`, `poster_path`, `backdrop_path`, a TMDb JSON snapshot) as long as no 2.1 meta changes meaning or format.
- No migration step is required to upgrade from 2.1. If a one-off upgrade routine ever becomes necessary, it must be idempotent and keep the 2.1 data readable by 2.1 (users may downgrade).

`includes/config/wpmoly-movies.php` on branch `2.1` is the reference for 2.1 meta and details.

### Settings

2.1 stores its settings in the `wpmoly_settings` option, as a **flat** array of Redux-style keys (`wpmoly-api-key`, `wpmoly-api-language`…; `WPMOLY_Settings::get()` in 2.1 accepts keys with or without the `wpmoly-` prefix). 3.0 keeps that option name and that flat format. It reads the 2.1 keys it needs and adds its own keys in the same style. Settings 3.0 no longer uses are left in place.

### Shortcodes and widgets

The 13 shortcodes of 2.1 and their aliases are kept: `movie_grid`, `movies`, `movie`, `movie_meta`, `movie_runtime`, `movie_release_date`, `movie_local_release_date`, `movie_actors`, `movie_genres`, `movie_poster`, `movie_images`, `movie_rating`, `movie_detail` (see `includes/config/wpmoly-shortcodes.php` on branch `2.1` for attributes and aliases). The 4 front-end widgets are kept: Details, Movies, Statistics, Taxonomies. Both are **thin shells**: they translate their attributes and render the matching block. No logic of their own.

### Formatting and hooks

One formatter service formats every movie value, and feeds blocks, the Block Bindings source, shortcodes and widgets alike. It applies the 2.1 formatting filters (`wpmoly_format_movie_*` and the like), so existing customisations keep working.

Of the ~70 2.1 hooks, the ~35 formatting, data and list hooks are kept with their 2.1 signatures. The ~35 tied to removed UI are listed in a `deprecated` file and fire `_deprecated_hook()` when something is attached to them.

## Architecture

### Pages & interfaces

- **Dashboard** — admin page (`/wp-admin/admin.php?page=wpmovielibrary`), server-side rendered HTML, Alpine.js for interactivity
- **Importer** — admin page, React app with three parallel columns (list parsing, TMDb matching, import queue)
- **Movie editor** — Gutenberg block `wpmovielibrary/movie`, default block of the `movie` post type; metadata display/editing, TMDb search, poster/backdrop download through the REST endpoints below
- **Settings** — admin page, server-side rendered
- **Front end** — blocks and block-theme templates; shortcodes and widgets as shells

### Directory structure

```
wpmovielibrary.php   # Plugin bootstrap — defines constants, loads class-library.php and Activator, registers activation hook, instantiates the main class
includes/
  class-library.php  # Main plugin class (Library) — bootstraps rehearsal/background/foreground
  registrars/        # WordPress object registrars (one class per concern)
    class-post-types.php
    class-post-statuses.php
    class-post-meta.php
    class-taxonomies.php
    class-term-meta.php
  tmdb/              # TMDb layer (server-side only)
    class-client.php
    class-mapper.php
    class-movie-importer.php
    class-images.php
  rest/              # REST routes (wpmovielibrary/v1)
    class-controller.php
  support/           # Stateless infrastructure shared across the plugin
    class-activator.php
    class-template.php
    helpers.php
config/              # Plain-PHP arrays defining post types, taxonomies, meta, statuses, defaults, l10n
admin/
  class-backstage.php
  pages/             # Single-action page classes (one per admin page)
  traits/            # Shared traits for admin classes
  templates/         # Server-side PHP templates (Blade-inspired engine)
    partials/
  assets/
public/
  class-frontstage.php
  templates/
  assets/
blocks/              # Gutenberg blocks — built by @wordpress/scripts
src/
  importer/          # Importer React app
  shared/            # Shared hooks, components, utilities
languages/           # .pot / .po / .mo files
docs/                # Roadmap and developer notes
```

New directories for the formatter, Block Bindings source, shortcode and widget shells follow the same pattern (one class per file, namespace matching the directory). Add them to this tree when they are created.

### JavaScript entry points

- `src/importer/index.js`
- `blocks/{block}/index.js` (one per block)
- Shared hooks and components in `src/shared/` (`hooks/`, `components/`, `utils/`)

### REST API

Custom namespace `wpmovielibrary/v1`, registered by `REST\Controller`. These are the only custom routes: everything else goes through core REST endpoints (post meta are registered with `show_in_rest`).

| Route | Permission | Purpose |
|---|---|---|
| `GET /tmdb/search?query=&year=&page=` | `edit_posts` | TMDb search, normalized by `Mapper::search_results()` |
| `GET /tmdb/movies/{tmdb_id}` | `edit_posts` | Normalized TMDb details (`meta` + `terms`), preview only, nothing written |
| `POST /movies/{id}/import` (`tmdb_id`, `update_title`) | `edit_post` | Fetch TMDb details and write meta + terms to the movie; returns what was written |
| `POST /movies/{id}/images` (`type`: `poster`\|`backdrop`, `path`, `featured`) | `edit_post` + `upload_files` | Download an image into the media library; returns `attachment_id`, `url`, `existing`, `featured` (201 when created, 200 when reused) |

The TMDb → plugin mapping lives **only** server-side, so the block editor and the bulk importer share it. Note for the block editor: `/import` writes meta outside the editor's entity store — the block must refresh the edited record from the response, or a subsequent editor save will write stale meta back.

### TMDb API

- The plugin must work **without any personal TMDb key**. By default, calls go through the WPMovieLibrary relay, `https://api.wplibraries.com/3/…` (repository `wpmovielibrary/wpmovielibrary-relay`). The relay forwards a whitelisted subset of TMDb v3 (`src/Routes.php` in the relay: `search/*`, `movie/{id}` and its sub-resources, `collection/*`, `person/*`, `configuration/*`, `find/{ext}`, `genre/movie/list`). Any new TMDb call must be on that list, or the list must be extended in the relay first.
- Every relay request sends the WordPress User-Agent and an `X-WPMoly-Version` header. The `WPMOLY_API_RELAY_URL` constant overrides the relay URL (local testing).
- A personal key is optional. When set, calls go straight to `api.themoviedb.org`. Both v3 API keys (sent as `api_key`) and v4 read access tokens (JWT, sent as a Bearer header) are accepted.
- TMDb calls are made server-side only. The key is never exposed to the client.
- The readme's "External services" section documents the relay (what is sent, when, links to the privacy policy and TMDb terms). Keep it accurate whenever what is sent changes: WordPress.org requires it.
- `TMDb\Client` caches successful responses in `wpmoly_tmdb_{md5}` transients for a day (key includes the language).
- `TMDb\Mapper` is a pure transform and writes 2.1 formats (see "2.1 compatibility"). `vote_average` → `tmdb_rating` meta (`rating` is the personal rating, never written by the importer). The local release date and certification come from the country setting (theatrical release preferred). Directors populate the `director` meta and the `collection` taxonomy; the cast populates the `cast` meta and `actor` terms (billing order).
- `TMDb\Movie_Importer` treats an import as a sync: TMDb-sourced meta and taxonomies are overwritten. Terms are matched by name, so homonyms share a term (known limitation until person management lands).
- `TMDb\Images` sideloads `original`-size images, tags each attachment with `_wpmoly_image_tmdb_path` / `_wpmoly_image_type`, recognises 2.1 attachments (see above), and by default sets a poster as featured image only when the movie has none.

## Data structure

### Custom post type

- Slug: `movie`, managed by `Post_Types`.

### Taxonomies

- 3.0: `actor`, `collection` (directors), `genre`, unprefixed (2.1 slugs). Managed by `Taxonomies`.
- 3.1 onwards: crew and details taxonomies, prefixed `wpmoly_movie_*`.

### Post meta

- Meta keys follow the pattern `_{plugin_slug}_{post_type}_{key}` — e.g. `_wpmoly_movie_title`. The leading underscore hides them from native WordPress UI; the post-type segment is applied automatically by `Post_Meta`. `config/post-meta.php` is the source of truth, and must match the 2.1 list above.
- `Post_Meta` gives every meta a default `auth_callback` (`edit_post` on the object): protected (underscore) meta are otherwise not editable over REST.

## Templating system

Admin pages use a custom Blade-inspired template engine (`includes/support/class-template.php`, class `WPMovieLibrary\Support\Template`). It is **not** a singleton — it is instantiated explicitly with a template directory and a cache directory.

**Key directives supported:** `@extends`, `@section`, `@endsection`, `@yield`, `@include`, `@props`, `@if / @elseif / @else / @endif`, `@foreach / @endforeach`, `@for / @endfor`, `@while / @endwhile`, `{{ }}` (escaped output), `{!! !!}` (raw output), `{{-- --}}` (comments).

**Cache behavior:**
- `$cache = true` (production) — compiles templates to disk, executes via `include`
- `$cache = false` (development) — compiles in memory, executes via `eval()` to avoid writing broken templates to disk

The compiled cache lives in `wp-content/uploads/wpmovielibrary/cache`, never in the plugin folder (replaced on every update, possibly read-only). Both call sites currently force `cache: false`; production must use `cache: true`.

**Usage:**
```php
use WPMovieLibrary\Support\Template;

$template = new Template( WPMOLY_PATH . 'admin/templates', wp_upload_dir()['basedir'] . '/wpmovielibrary/cache', WP_DEBUG ? false : true );
echo $template->render( 'dashboard', [ 'movies' => $movies ] );
```

Templates use dot or slash notation: `'dashboard'`, `'partials/recently-added-movies'`. Never add `.php` extension manually.

## Dashboard caching

The dashboard uses two distinct transients with different lifecycles:

- **`wpmovielibrary_dashboard_totals`** — cheap aggregate counts (`wp_count_posts`, `wp_count_terms`). Short-lived, **expiry-based** (`MINUTE_IN_SECONDS`). Never manually invalidated; staleness is bounded by the one-minute TTL.
- **`wpmovielibrary_dashboard_taxonomy_stats`** — expensive per-term aggregation for the taxonomy panels (associated movie count, distinct genre count, average rating). Stored as a flat array indexed by `{taxonomy}_{term_id}`, each entry `[ 'movie_count' => int, 'genre_count' => int|null, 'avg_rating' => float|null ]` (`genre_count` is null for `genre` terms; `avg_rating` is null when no associated movie carries a rating). **Never expires** (`set_transient( …, 0 )`) — it is busted explicitly.

The stats transient is invalidated by static callbacks in `WPMovieLibrary\Admin\Dashboard`, wired by `Dashboard::register_cache_invalidation()`. That method is called once from `Library::rehearsal()` (not the admin-only `background()`) so that REST-driven changes from the block editor and importer — which run outside `is_admin()` — also bust the cache. The callbacks are static, so the page class is never instantiated merely to register the hooks. The three invalidation hooks are `save_post_movie`, `deleted_post` (filtered to the `movie` post type) and `set_object_terms` (filtered to the `collection`, `genre` and `actor` taxonomies).

**Known limitation:** every single mutation drops the whole transient, so bulk imports thrash the cache. Suspending invalidation during a bulk import is in scope for 3.0 if the importer makes it a real problem.

## Dashboard taxonomy panels

The three taxonomy panels (`partials/my-collections`, `partials/my-genres`, `partials/my-actors`) render a scrollable leaderboard. Each panel is a `wpmovielibrary-panel wpmovielibrary-panel-leaderboard`, iterates its top terms into the shared `partials/taxonomy-row` partial, and closes with a `wpmovielibrary-panel-footer` holding a single "View all *n* …" link to `edit-tags.php?taxonomy={taxonomy}&post_type=movie`.

`partials/taxonomy-row` `@props`: `term`, `rank`, `visual` (raw HTML), `variant`, `movie_count`, `genre_count`, `avg_rating`, `bar_width` (integer percentage), `bar_color` (hex).

`variant` selects one of the two visual treatments, rendered as `is-{variant}` on the visual element:

- `portrait` — hatched disc, a stand-in for the TMDb photo the plugin does not download yet. Used for the taxonomies denoting people: collections (monospace initials, `wpmovielibrary-taxonomy-row-initials`) and actors (a shared silhouette SVG). The hatch is shared by every row — there is deliberately no per-term color.
- `icon` — solid purple rounded tile holding a monochrome glyph from `admin/includes/genre-icons.php`. Used for genres.

Template variables provided by `Admin\Dashboard` on top of `top_{genres,collections,actors}`, `taxonomy_stats` and `genre_icons`:

- `max_genre_count`, `max_collection_count`, `max_actor_count` — count of the leading term of each ranking. The templates derive each bar width from it as `round( $term->count / $max * 100 )`.
- `total_genres`, `total_collections`, `total_actors` — library-wide `wp_count_terms()` results for the footer links, reused from the `wpmovielibrary_dashboard_totals` transient rather than counted again.
- `term_colors` — bar fill color indexed by **term ID** (unique across taxonomies, hence a single flat map for the three panels). Computed by `Dashboard::get_term_colors()`, which places each term on the eight-step `Dashboard::$bar_shades` ramp (`#c9b8dd` → `#7b1fa2`, interpolated linearly in RGB) by the same count ratio that drives the bar width.

Bar width and color are the only per-term values that cannot live in `dashboard.css`. They are passed as the `--wpmovielibrary-bar-width` / `--wpmovielibrary-bar-color` custom properties on the row element; every actual style rule stays in the stylesheet. Do not add other inline styles to the templates.

## Requirements

- PHP 8.1+, WordPress 6.7+ (Block Bindings API with editor support) — proposed, to confirm (see `docs/roadmap-3.0.md`). Set `Requires at least` / `Requires PHP` in the readme and plugin header accordingly: WordPress.org then withholds the 3.0 update from sites that cannot run it, and they stay on 2.1.5.
- Versions: `WPMOLY_VERSION` is `3.0.0`, `@since 3.0.0` on everything new. Existing `@since 6.0.0` docblocks are changed to `3.0.0`.

## PHP code conventions

- PHP 8.1+, strict WordPress coding standards
- Root namespace `WPMovieLibrary` with grouped sub-namespaces (see below)
- All classes follow the singleton pattern with `private __construct()`, `private static $_instance`, and `public static get_instance()` calling a `private init()`
- Hooks are registered in `init()`, never in the constructor — registrar classes hook their own `register()` callback to the `init` action from their own `init()` method
- Class files named `class-{name}.php`, one class per file
- Docblocks on every class, method and property — include `@since`, `@access`, `@param`, `@return`; `@static` for static properties and methods
- No procedural code outside of the main plugin file `wpmovielibrary.php`
- Constants: `WPMOLY_VERSION`, `WPMOLY_PATH`, `WPMOLY_URL`
- Dependencies loaded explicitly via `require_once` in `load_dependencies()`, no autoloader. Heavyweight or feature-specific files may be lazily required at first use (e.g. the template engine is required from `Backstage::template()`) rather than at boot.
- No static utility methods, no helper functions — logic belongs in dedicated classes
- Every PHP file starts with an `ABSPATH` guard. Output is escaped, input sanitized, nonces and capabilities checked on every write: the code must pass the WPCS security sniffs and Plugin Check with zero errors.
- **Exception:** `config()` in `includes/support/helpers.php` (namespace `WPMovieLibrary\Support\Helpers`) — a minimal global helper to read config files from `config/`. This is the only permitted procedural helper. Do not add others.
- **Exception:** admin page classes under `admin/pages/` (`Dashboard`, `Settings`, `Importer`, namespace `WPMovieLibrary\Admin`) follow a **single-action class** pattern, not the singleton pattern. Each one exposes a single public `__invoke()` method that collects the data for its page and renders the matching template; they hold no shared state and are instantiated on demand by `Backstage` (`( new Dashboard )()`), which keeps the WordPress menu callbacks (`Backstage::dashboard()`, `::settings()`, `::importer()`) as thin one-liners. The template-engine wiring shared by all three lives in the `Renderable` trait (`admin/traits/trait-renderable.php`, namespace `WPMovieLibrary\Admin`), which exposes a single `protected render( string $template, array $data = [] ) : void`; each page class does `use Renderable;` and calls `$this->render( ... )`. `Backstage` `require_once`s the trait and the three page files in `load_dependencies()` (trait first). Note the deliberate name collision: `WPMovieLibrary\Admin\Settings` (the settings page) consumes the unrelated business class `WPMovieLibrary\Settings` via the import alias `use WPMovieLibrary\Settings as SettingsManager;`.
- **Exception:** `Activator` (`includes/support/class-activator.php`, namespace `WPMovieLibrary\Support`) is intentionally a fully-static class, not a singleton. It is registered as a WordPress activation callback (`register_activation_hook( __FILE__, [ 'WPMovieLibrary\Support\Activator', 'activate' ] )`), which requires a stable callable that doesn't depend on the regular plugin bootstrap order — `plugins_loaded` and our `wpmovielibrary/run` action don't fire during the activation request. Note that activation hooks do **not** run on plugin updates: anything a 2.1 → 3.0 update needs must run from a version check at boot, not from `Activator`. All other classes must follow the singleton pattern.

### Namespaces

The plugin uses the following namespaces, each tied to a directory:

| Namespace | Directory | Members |
|---|---|---|
| `WPMovieLibrary` | `includes/`, `admin/`, `public/` | `WPMovieLibrary` (main), `Backstage`, `Frontstage`, `Settings` |
| `WPMovieLibrary\Admin` | `admin/pages/` | `Dashboard`, `Settings`, `Importer` (single-action page classes) |
| `WPMovieLibrary\Registrars` | `includes/registrars/` | `Post_Types`, `Post_Statuses`, `Post_Meta`, `Taxonomies`, `Term_Meta` |
| `WPMovieLibrary\Support` | `includes/support/` | `Activator`, `Template` |
| `WPMovieLibrary\TMDb` | `includes/tmdb/` | `Client`, `Mapper`, `Movie_Importer`, `Images` |
| `WPMovieLibrary\REST` | `includes/rest/` | `Controller` |
| `WPMovieLibrary\Support\Helpers` | `includes/support/helpers.php` | `config()` (function, not a class) |

Cross-namespace consumers import via `use` at the top of the file:

```php
use WPMovieLibrary\Support\Template;
use function WPMovieLibrary\Support\Helpers\config;
```

Add new classes to the sub-namespace matching their role. Don't introduce new top-level namespaces without good reason.

### Configuration files

Plugin data (post types, taxonomies, post meta, post statuses) is defined in `config/` as plain PHP arrays returning data:

- `config/post-types.php`
- `config/post-statuses.php`
- `config/taxonomies.php`
- `config/post-meta.php` — see meta config structure below
- `config/term-meta.php` — same shape as `post-meta.php`; currently empty
- `config/defaults.php` — default values for the details (`status`, `media`, `rating`, `format`, `language`, `subtitles`), slug as key and translated label as value. They must match the 2.1 values (`includes/config/wpmoly-movies.php` on branch `2.1`). In 3.0 they are meta values; in 3.1 they seed the details taxonomies.
- `config/l10n.php` — ISO country and language tables (`countries.supported`, `countries.standard`, `languages.native`, `languages.supported`, `languages.standard`), used by the formatter and the settings page.

Taxonomies use a three-level structure: `post_type → group → taxonomy_key → args`. Four groups are distinguished:

- `general` — content taxonomies (`actor`, `genre`, `collection`). Public by default. **Registered with their bare key as slug** (2.1 compatibility).
- `crew` — technical crew (`director`, `composer`, `editor`...). Private by default — `public`, `publicly_queryable`, `show_ui`, `show_in_nav_menus` all default to `false`. Override explicitly in config if needed. 3.1.
- `details` — personal data (`rating`, `media`, `status`...). Private by default, same as `crew`. 3.1.
- `technical` − technical data (`spoken_language`, `production_country`...). Private by default. 3.1.

The `Taxonomies` class applies visibility automatically based on the group — no special flag needed in the config. Config values contain only standard `register_taxonomy()` args.

```php
// config/taxonomies.php
return [
    'movie' => [
        'general' => [
            'actor' => [
                'hierarchical' => false,
                'sort'         => true,
                'show_in_rest' => true,
                // ... standard register_taxonomy args
            ],
        ],
    ],
];
```

**Naming convention:** taxonomy slugs are always singular — `actor`, `genre`, `director`, `spoken_language`, `production_country`, etc. Never use plural slugs for taxonomies, even when WordPress examples do.

**Slug prefixing:** taxonomies of the `general` group keep their bare slug (`actor`, `collection`, `genre`). Taxonomies of every other group are prefixed by the `Taxonomies` class at registration, as `wpmoly_{post_type}_{key}` (e.g. `wpmoly_movie_director`); do not include the prefix in config keys. Never hardcode a slug in code: ask `Taxonomies` for the registered slug of a key.

#### `config/post-meta.php`

Config files use a two-level structure for meta: `post_type → meta_key → args`. The `post_type` and meta key prefix are applied automatically by the `Post_Meta` class — do not include them in the config:

```php
// config/post-meta.php
return [
    'movie' => [
        'director' => [
            'type'         => 'string',
            'description'  => 'Movie director(s), comma-separated (2.1 format)',
            'single'       => true,
            'show_in_rest' => [
                'schema' => [
                    'type'    => 'string',
                    'context' => [ 'view', 'edit' ],
                ],
            ],
        ],
    ],
];
```

`Post_Meta` builds the final meta key as `_{plugin_slug}_{post_type}_{key}` (e.g. `_wpmoly_movie_director`) and injects `post_type` automatically. Use `config( 'post-meta.movie.director' )` or `config( 'post-meta.movie.rating.enum' )` to read nested values.

Registrar classes (`Post_Types`, `Post_Statuses`, `Post_Meta`, `Taxonomies`, `Term_Meta`) live under `WPMovieLibrary\Registrars` and are thin — they load config and loop, nothing more. Each one's `init()` hooks its `register()` callback to the `init` WordPress action, so the main plugin class only has to call `get_instance()` on each from `rehearsal()`.

## JavaScript code conventions

### Tooling

- `@wordpress/scripts` for build tooling (Webpack), not Vite
- Multiple entry points, one per app
- `npm run build` / `npm run start` run `wp-scripts` with `--webpack-src-dir=blocks`: every block is discovered from its `block.json` under `blocks/` and built to `build/{block}/` (block.json copied alongside, so blocks are registered from `build/{block}`). `webpack.config.js` extends the default config only to add the importer, which is not a block, as an explicit entry (`src/importer/index.js` → `build/importer/index.js`). Each output comes with an `index.asset.php` (dependencies + version) to use when registering/enqueueing.
- `@wordpress/scripts` is the only npm dependency. `@wordpress/*` packages imported in code are externalized to the `wp.*` globals and must not be installed.
- Alpine.js loaded via `wp_enqueue_script` from a copy shipped in the plugin (WordPress.org forbids loading scripts from a CDN), not bundled with `@wordpress/scripts`
- `build/` is not committed; the release package includes it, along with the sources (WordPress.org requires human-readable source for built code)

### React (Importer & blocks)

- Functional components only, no class components
- Hooks for all state and side effects
- Prefer `@wordpress/components` for UI elements where appropriate
- No external React UI libraries (no MUI, no Ant Design, etc.)
- TMDb data via the plugin's REST endpoints, through custom hooks in `src/shared/hooks/`
- WordPress REST API calls via `@wordpress/api-fetch`
- No inline styles — CSS classes only

### Dashboard

- Plain HTML rendered server-side
- Alpine.js for interactivity
- No React on the dashboard page

### General

- No jQuery, ever
- No direct `fetch()` calls — use `@wordpress/api-fetch`
- Nonces handled via `wp_localize_script` or `@wordpress/api-fetch` middleware

## Text domain & i18n

A single text domain, `wpmovielibrary`, declared in the plugin header, for every string including ISO country and language names (the separate `wpmovielibrary-iso` domain was merged into `wpmovielibrary` in 2.1.5 and must not come back). Translations are loaded at `init`, not earlier. Strings that 2.1 already translates keep their exact wording where possible, so existing translations still apply.

## Instructions for Claude Code

### General behavior

- Always analyze existing code before writing new code — understand the structure, follow the patterns
- Before changing anything that touches stored data (meta, terms, options, attachments), check it against "2.1 compatibility" and the `2.1` branch. If unsure, ask.
- Guard the 3.0 scope: anything listed under 3.1, later or dropped is not implemented without an explicit request
- When in doubt about a design decision, ask before implementing
- Never introduce new dependencies (Composer packages, npm packages) without explicit approval
- Prefer simple and explicit over clever and implicit

### PHP

- Always follow the singleton pattern defined in existing classes
- Never use procedural code outside of `wpmovielibrary.php`
- Never use static utility methods or helper functions — create a dedicated class instead
- Always use `require_once` explicitly, never assume autoloading
- Always add complete docblocks (`@since 3.0.0`, `@access`, `@param`, `@return`)

### JavaScript

- Never use jQuery
- Never use `fetch()` directly — use `@wordpress/api-fetch`
- Never introduce React on the dashboard page
- Never use inline styles
- Always use functional components and hooks, never class components

### Testing against 2.1 data

The local site (`~/Dev/www.wpmovielibrary.local`) holds 2.1 data. A 3.x change that reads or writes movies is checked against a library created by 2.1.5: existing movies display correctly, a 3.x import leaves data 2.1 can still read.

### Language

- All code, comments, docblocks and variable names in English
- This file (`CLAUDE.md`), `docs/` and commit messages in English
- The language of the conversation with Claude Code does not influence the language of the code it produces
