=== wpMovieLibrary ===
Contributors: caercam
Tags: movies, movie library, movie collection, movie database, tmdb
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 3.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Manage your personal movie library: import movies from TMDb in one click or by whole lists, then show them on your site.

== Description ==

wpMovieLibrary turns your WordPress site into a movie library. Add a movie, pick it among TMDb's results, and its details, cast, poster and backdrop are filled in for you. Own hundreds of DVDs? Paste the list of titles, match them, and let the import queue do the rest.

= Everything about a movie in one place =
The movie editor is a block, or a meta box if you use the classic editor: search TMDb right from the movie, see what came from TMDb and what you edited, revert a field, choose the actors to keep, pick a poster or a backdrop among all of TMDb's images, and rate the movie. Refreshing a movie later never overwrites what you changed by hand.

= Bulk import =
Paste a list of titles, one per line, with the year or an IMDb id when you know them. Each becomes a draft, matched automatically when TMDb finds one obvious result; pick the right movie for the others in a few clicks, then queue them: data, poster, backdrop, published.

= Find any movie =
The movie list searches titles and original titles, filters by genre, director, actor, collection, year, runtime, rating, your own details and TMDb status, and sorts by title, year, runtime, rating or date. Click a genre, a director or a year in the list to filter by it; choose the columns you want; bookmark a search.

= Your own details =
Next to TMDb's data, keep what is yours: status (available, loaned…), media (DVD, Blu-ray, VOD…), format, language, subtitles and your rating, in half stars.

= On your site =
* A movie card on every movie page, in six styles: a modern card, or one of the poster, tabs, boxed tabs, sheet and vintage layouts.
* Block themes get movie, archive, genre, director, actor and collection templates; classic themes show the card in the content.
* The shortcodes and widgets of previous versions keep working, with their attributes and settings.
* Genres, directors, actors and collections have their own archive pages.

= A dashboard =
Recently added movies, best and worst rated, top genres, directors, actors and collections, at a glance.

= No API key needed =
Movie data comes from [The Movie Database (TMDb)](https://www.themoviedb.org/), through the wpMovieLibrary relay: no account or key is needed. You can enter your own TMDb key to connect to TMDb directly. See "External services" below.

= Coming from version 2.1 =
Version 3.0 stores movies in a new, cleaner format. Your library is migrated automatically when you update, without changing or removing anything version 2.1 stored, so you can go back to 2.1.5 at any time. See the FAQ.

= Get involved =
Developers and translators can contribute on [GitHub](https://github.com/wpmovielibrary/wpmovielibrary) and [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/wpmovielibrary/).

= Credits =
Admin icons: [Material Symbols](https://github.com/google/material-design-icons) by Google (Apache License 2.0) and [Font Awesome Free](https://fontawesome.com/) brand icons (CC BY 4.0). Admin pages use [Alpine.js](https://alpinejs.dev/) (MIT).

== Installation ==

= Minimum requirements =

* WordPress 6.7 or greater
* PHP 8.1 or greater

Sites that do not meet these requirements are offered version 2.1.5 by WordPress, which keeps working as before.

= Installation =

1. In your WordPress administration, go to Plugins → Add New and search for "wpMovieLibrary".
2. Install and activate the plugin.
3. Open My Movie Library in the menu: add a movie, or import a list from the Importer.

== Frequently Asked Questions ==

= Do I need a TMDb API key? =
No. By default the plugin goes through the wpMovieLibrary relay, which uses its own key. If you prefer to connect to TMDb directly, enter your own key (v3 API key or v4 read access token) in My Movie Library → Settings.

= I am updating from version 2.1. What happens to my library? =
Your movies, their details, images, genres, actors, collections and settings are converted to the 3.0 format automatically, in the background, movie by movie; the dashboard shows the progress. Nothing version 2.1 stored is changed or deleted. Your shortcodes, widgets and URLs keep working (old 2.1 URLs that no longer exist are redirected). The dashboard also lists the 2.1 settings that 3.0 handles differently, with what to do to keep their behaviour.

Templates your theme overrides in a `wpmovielibrary` folder are not used by 3.0, which has new templates: the movie card and lists show in the 3.0 layout, styled after your 2.1 headbox theme. The migration report lists the overridden files, so you know which pages to check.

= Can I go back to version 2.1.5? =
Yes. Install 2.1.5 again (on the plugin's page on WordPress.org, "Advanced", then "Previous versions"): it finds your movies' details, genres, actors, collections, settings and widgets as they were before the update, since 3.0 never changes them.

* Titles, texts and posters are shared by both versions: a title or a poster changed with 3.0 stays changed in 2.1.5.
* Everything else 3.0 added or changed (details, ratings, directors, backdrops, card style, settings) is not seen by 2.1.5. Movies added or imported with 3.0 show in 2.1.5 with their title and poster only.
* Import drafts and queued movies of the 3.0 importer appear in the 2.1.5 importer, which can finish them the 2.1 way.

When you update to 3.0 again, movies added in 2.1.5 in the meantime are migrated; changes made in 2.1.5 to movies that were already migrated are not taken over.

= My migrated movies have fewer details than new ones =
Version 2.1 stored less than 3.0 does. From the dashboard, the "Complete your movies with TMDb" panel fetches the missing data and images of your migrated movies. It is never automatic, and it keeps the values you entered in 2.1 when they differ from TMDb's.

= How do I change the look of movie pages? =
In My Movie Library → Settings, choose the card style. With a block theme, you can also edit the movie templates in the Site Editor; with a classic theme, choose whether the card goes before or after the content, or is not shown.

= What happens to my movies if I delete the plugin? =
By default they stay: only the plugin's settings and caches are removed, so reinstalling it finds your library. To delete the whole library with the plugin, check "Delete the library" in the settings first. This also deletes what version 2.1 stored and cannot be undone.

= Can I import TV shows? =
Not yet. TV shows are planned for a later version.

== External services ==

wpMovieLibrary relies on The Movie Database (TMDb) for movie data and images. It only contacts external services from the WordPress administration, when you search, import, refresh or complete movies, or download their images. Visitors of your site never contact these services: movie pages only show images stored in your media library.

= wpMovieLibrary relay (api.wplibraries.com) =

Used when no personal TMDb API key is set in the plugin settings (the default). The relay forwards the plugin's requests to TMDb with its own key, caches the answers and applies rate limits.

* Sent with each request: the searched movie title and year, or the TMDb or IMDb movie identifier, the language set in the plugin settings, the URL of your site and its WordPress version (included by WordPress in every request it sends) and the plugin version.
* Kept: usage statistics per site URL (WordPress and plugin versions, days of use, request counts). IP addresses are not stored.
* Run by the author of the plugin. [Service](https://api.wplibraries.com/), [privacy policy](https://api.wplibraries.com/privacy).

Entering your own TMDb API key stops all use of the relay.

= The Movie Database (TMDb) =

Used directly when a personal TMDb API key is set: movie searches and data requests go to api.themoviedb.org, with your key. In both cases, posters and backdrops are downloaded from image.tmdb.org into your media library, and the movie editor and the importer display thumbnails from it.

* [TMDb terms of use](https://www.themoviedb.org/api-terms-of-use), [privacy policy](https://www.themoviedb.org/privacy-policy).

This product uses the TMDb API but is not endorsed or certified by TMDb.

== Screenshots ==

1. The dashboard
2. The movie editor block
3. The importer: drafts, matching and queue
4. The movie list, with filters
5. A movie page with the default card
6. The card styles, in the settings

== Changelog ==

= 3.0.0 =
* Feature - New data model: TMDb data kept with each movie, typed details, shared taxonomies with a new Directors taxonomy. Version 2.1 libraries are migrated automatically, without changing anything 2.1 stored, so going back to 2.1.5 stays possible.
* Feature - Movie editor block: TMDb search, per-field "from TMDb / edited" status and revert, cast selection, poster and backdrop picker with downloads of several images at once, half-star rating, refresh without losing your edits.
* Feature - Production companies, production countries, spoken languages and keywords from TMDb, editable and usable as filters in the movie list; companies, countries and languages have their own archives.
* Feature - Your own details (rating, status, media, format, languages, subtitles) in one panel, next to the movie.
* Feature - The same movie editor in the classic editor, as a meta box, for sites that do not use the block editor.
* Feature - Image galleries on every movie card style, with a lightbox (keyboard, swipe) for the backdrops and posters of the media library; optional backdrop slideshow behind the movie title.
* Feature - New importer: paste a list of titles, automatic and bulk matching, import queue, log.
* Feature - New movie list: search, filters, sortable columns, column choice, bulk actions; the classic list stays one click away.
* Feature - Complete migrated movies from TMDb, from the dashboard, keeping your 2.1 values.
* Feature - New dashboard: recent, best and worst rated movies, top genres, directors, actors and collections, migration progress.
* Feature - Movie card with six styles, including the poster, tabs, sheet and vintage layouts; templates for block themes.
* Feature - All 2.1 shortcodes and widgets kept, with their attributes and settings; old 2.1 URLs redirected.
* Feature - Option to delete the whole library when the plugin is deleted.
* Feature - Archive pages for every site: pages listing the movies as a poster grid, or the collections, genres, actors or directors, with a letter and sort menu; chosen or created in the settings.
* Feature - Movie grid block: your movies as posters or cards, filtered by genre, collection, director, actor, status, media, year or rating, sorted and paginated as you like.
* Feature - Your own movie card: compose it in the block editor from a ready-made model, with blocks for the rating, runtime, director, writers, photography, music, genres and other movie data, and use it everywhere cards are shown.
* Feature - Two block patterns to start a library page: latest movies, and a library overview with genres and collections.
* Feature - Back from 2.1: the My Movie Library menu in the admin bar, the About page (shown once after the update), and the Genres, Actors, Directors and Collections screens in the plugin menu.
* Tweak - Fewer settings: URL bases moved to Settings → Permalinks; most 2.1 display options are now filters, listed on the dashboard after the migration with ready-to-use code.
* Dev - Requires WordPress 6.7 and PHP 8.1.

= 2.1.5.1 =
* Security - Fix several vulnerabilities. Updating is strongly recommended.
* Fix - Fatal error on PHP 8 with the [movie] and [movies] shortcodes when the details attribute is not valid, eg. details=media,status instead of details=media|status
* Fix - PHP 8 warnings with an unconfigured Details widget, during movie imports, in AJAX requests and WP-CLI, and on plugin activation
* Fix - PHP 8 warnings with the runtime, release date, meta, language and subtitles shortcodes
* Fix - A poster that failed to download during a queued import was saved as an invalid featured image

= 2.1.5 =
* Security - Fix several vulnerabilities, including CVE-2024-13624. Updating is strongly recommended.
* Security - Permission checks on every AJAX action, nonce checks on every form, output escaping and input sanitization throughout the plugin
* Dev - Replace ReduxFramework with a lightweight built-in settings panel. Settings are kept as they are, and settings exported from previous versions can still be imported.
* Fix - API relay is back online, with a privacy policy
* Fix - API key check was not testing the submitted key
* Fix - Searching titles containing a slash
* Fix - TMDb error messages were not shown
* Fix - Images are always downloaded over HTTPS
* Fix - "Most rated movies" dashboard widget settings could not be saved
* Fix - Statistics widget removed all HTML from its format
* Fix - Upload nonce printed twice in the movie editor
* Fix - "Translation loading was triggered too early" notice on WordPress 6.7+
* Fix - PHP 8 warnings in the movie editor, the importer and the admin color scheme
* Tweak - No more Google Fonts, third-party scripts (Flattr, PayPal) or remote images in the administration
* Tweak - Country and language names are now part of the main translation files
* Tweak - Plugin files can no longer be accessed directly
* Dev - Requires WordPress 4.4 or greater
* Dev - Pass Plugin Check
* Dev - New `WPMOLY_API_RELAY_URL` constant to use another relay

= 2.1.4.9 =
* Fix - PHP notices
* Fix - Collections not filling automatically in movie editor

= 2.1.4.8 =
* Fix - Catch up with PHP and WordPress versions

= 2.1.4.7 =
* Fix - Previously badly fixed rating formatting bug

= 2.1.4.6 =
* Feat - Add API support for Catalan language
* Fix - JavaScript error when trying to import already queued movies
* Fix - Missing importer spinner icon
* Fix - JavaScript error on featured image import
* Fix - Poster modal style
* Fix - Rating formatting bug
* Dev - Update ReduxFramework to version 3.6.7.7

= 2.1.4.5 =
* Fix - Metadata import bug (directors, producers, directors of photography... not properly imported since 2.1.4.4)

= 2.1.4.4 =
* Feat - Add a 'clear search' button the movie search form in metabox
* Tweak - Update user capabilities
* Fix - PHP7.1 bug resulting in server errors preventing import of new movies
* Dev - First draft of the Diagnose Tool

= 2.1.4.3 =
* Fix - URL escaping bug causing the movie grid letter URL malformation
* Fix - Empty date bug in importer resulting in movies being dated from January 1st, 1970
* Dev - Term ordering updated to match the modifications brought by WordPress 4.4

= 2.1.4.2 =
* Tweak - Movies Widget available/unavailable status distinction
* Tweak - About page style
* Tweak - Disable outdated notice
* Fix - Duplicate Dashboard menu entry
* Fix - SQL bug on term ordering
* Fix - PHP Notice on deprecated Widget constructor
* Dev - New filter for vintage content
* Dev - Fix potential XSS vulnerabilities
* Dev - Update Movies Widget Admin to Backbone.js

= 2.1.4.1 =
* Tweak - Edit misleading Settings description
* Tweak - Minor grid ordering tweak #243
* Tweak - Update l10n
* Fix - Minor JS messing with Customizer
* Fix - WordPress 4.2 WP_List_Table Class incompatibilities

= 2.1.4 =
* Feat - New Headbox styles: Allociné and IMDb
* Feat - Add a 'convert to movie' button to pages and posts
* Feat - Grid sorting modes: rating, release date, local release date
* Feat - Grid content modes: now supports collections, genres and actors
* Feat - Implement new [movie_posters] Shortcode
* Feat - Custom Post Types selection for taxonomies
* Tweak - New Archives position option
* Tweak - Implement [movie_rating] Shortcode
* Tweak - Add title attribute to meta links
* Tweak - New 'None' option for subtitles
* Fix - URL parsing bug when permalinks are disabled
* Fix - Rating stars erroneous title when using 10-base rating
* Fix - Permalink bug when permalink translation is set off
* Fix - Movies Widget title overflow	
* Fix - Archive pages title separator
* Dev - get_movie() / get_movie_by_title() parameters fix
* Dev - Updated permalink translation process
* Dev - Font update + Metabox tweaks

= 2.1.3.1 =
* Fix - Terms ordering minor bug fix
* Fix - Minor archives menu bug fix
* Fix - Runtime formatting bug when using strings
* Tweak - Bulk edit and metabox minor updates
* Tweak - Font update + minor style tweaks
* Dev - Smoother terms ordering process

= 2.1.3 =
* Fix - Details not shown properly on archive pages
* Fix - Possible empty grid bug on movie archives pages
* Fix - Images sizes labels in settings panel
* Fix - Movies Widget order by rating/media/status bug
* Tweak - Update Grid style to display properly titles and ratings
* Tweak - New Grid setting: show titles/ratings/years
* Tweak - Add years to importer movies choice
* Tweak - Add director and original title support to posters/images title
* Tweak - Updated Icon font
* Dev - Add a safety to meta queries preventing from overriding existing subpages
* Dev - Minor editor metabox tweaks

= 2.1.2 =
* Fix - Countries/languages names missing translation
* Fix - Release date formatting bug
* Fix - Movie archives pages titles missing translations
* Fix - Remove ReduxFramework potential crash-triggering part
* Fix - Poster size ignored on import
* Fix - Pagination bug on movie archive pages
* Tweak - Implement local release date meta query
* Tweak - Add numbers to actor taxonomy archives menu
* Tweak - Informative message in metabox details panel
* Dev - Update permalinks handling

= 2.1.1.2 =
* Fix - Forgotten debug notice

= 2.1.1.1 =
* Fix - PHP 5.3 bug in taxonomy archive pages
* Fix - [movie_grid] Shortcode bug returning empty

= 2.1.1 =
* Feat - Movie meta/detail archives use movie custom archives page
* Feat - New movie grid list and archives views
* Tweak - Improved handling of terms with apostrophes
* Tweak - Add missing meta Shortcodes: tagline, budget, revenue, certification, writer, imdb_id, tmdb_id, adult, homepage
* Tweak - Better meta URL and translation handling
* Tweak - Archives pages title rewrite
* Tweak - Empty grid message
* Fix - Movie archives page not falling back to default with no page set

= 2.1.0.1 =
* Fix - Permalink issue causing 404 on movie archives page

= 2.1 =
* Feat - Custom Archives pages
* Feat - Implement page creation tool
* Feat - Headbox customization settings
* Feat - Meta query URL by value and range of values
* Tweak - New metadata: local release date
* Tweak - Add year to movie select list in editor
* Tweak - Implement [movies] Shortcode pagination
* Tweak - Save metadata once they’re collected
* Tweak - Add movies to categories/tags archive pages
* Tweak - Not rated message instead of stars
* Tweak - Exclude current movie from Movies Widget in single
* Tweak - Add label for unknown movie duration
* Fix - Undeletable movie details
* Fix - Missing search results (pages not included)
* Fix - Empty search query
* Fix - Missing format in details view
* Fix - Apostrophe in actor name breaking taxonomies links
* Fix - Poster showing with poster=’none’ param in [movies] Shortcode
* Fix - ‘actors’ meta not working in [movie] Shortcode
* Fix - Collections added automatically despite settings in editor

= 2.0.2.2 =
* Tweak - Icon Font updated
* Fix - bugs in legacy mode
* Fix - Movie Headbox missing menu arrow
* Fix - 'Add New' link blocked by JS in movie editor

= 2.0.2.1 =
* Fix - Movie certification not correctly fetched on some occasions

= 2.0.2 =
* Fix - Remove deprecated assets images
* Fix - Remove depretated files from SVN repo

= 2.0.1 =
* Tweak - Add some responsive to editor metabox
* Fix - Few activation/deactivation missing tweaks

= 2.0 =
* Feature - Complete reboot of Settings
* Feature - Include movies in search results
* Feature - Coutry names and languages translation
* Feature - Production countries flags
* Feature - Find movies by metadata
* Feature - Grid Shortcode
* Tweak - Dedicated icon font
* Tweak - Updated Admin Bar menu
* Tweak - Updated Metabox in editor
* Tweak - Attachment Editor Modal Window accessible for imported images in movie editor (WP4+)
* Tweak - Random sorting added to Movies Widget
* Tweak - Movies by Meta in Movies Widget
* Tweak - Added Language, Subtitles and Video Format details
* Tweak - Added Certification, Adult, Budget, Revenue, Tagline and Homepage metadata
* Dev - Work in progress: lots of hooks and tweaks to make the plugin more extendable
* Dev - Updated metadata format

= 1.2.2 =
* Tweak - Media Modals CSS fixes for WordPress 4.0
* Dev - Manually add 'movies' permalink structure as it seem to conflict with some themes/plugins
* Fix - Genres and Actors Shortcodes missing labels
* Fix - Cache cleaning updated for WordPress 4.0 (like_escape deprecated since WordPress 4.0)

= 1.2.1 =
* Tweak - Added color effects on status box
* Tweak - Dashboard now showing plugin version
* Fix - Minor bug when movie runtime is set to 0
* Fix - Images/Modal not showing if no movie metadata has been imported
* Fix - Caching feature generating fatal errors with PHP 5.3
* Fix - Caching feature messing with Shortcodes
* Fix - CSS bug causing crushed posters in Movies Widget
* Fix - PHP notice in Dashboard Movies Widget

= 1.2 =
* Feature - Implement caching
* Feature - Implement templates
* Feature - Complete Widgets reboot
* Tweak - AJAX Queue for movie images import
* Tweak - Runtime and Release date Shortcodes format support
* Tweak - Movie lang Shortcode alias
* Tweak - Updated default dashboard Movies Widget when no movies
* Tweak - No load more button if no movie in dashboard Movies Widget
* Tweak - Custom Dashboard movies poster size update
* Tweak - Import queue styling (progress bar) and i10n
* Tweak - WP < 3.8 icons update
* Tweak - Custom Dashboard Vendor Widget
* Dev - WP_List_Table compat with WP4.0
* Dev - Metaboxes now defined in config to allow filtering
* Dev - API and Shortcodes more extendable
* Dev - Images and Posters Shortcodes more extendable
* Dev - Better API request error handling
* Dev - i10n handling enhanced
* Fix - Images/Posters modal bug causing random empty modals
* Fix - Custom Dashboard multiple minor fixes
* Fix - Don’t import unchecked movies in importer
* Fix - Minor nonce error in detail metabox
* Fix - Taxonomies not removed when emptying metadata
* Fix - Erratic enqueue_admin_scripts/styles
* Fix - Widgets checkbox options update
* Fix - Taxonomies Widget minor style bug

= 1.1.2 =
* Fix - PHP Warnings with shortcodes when no attribute is passed
* Tweak - Movie Images shortcodes basic styling

= 1.1.1 =
* Fix - Default poster for movies only
* Fix - PHP Warning with runtime and release date

= 1.1 =
* Features - Implements shortcodes
* Features - Create 8 new shortcodes
* Features - Create 16+ aliases for specific shortcodes
* Features - New default poster
* Tweak - Better display of directors, actors and genres in fronted, metadata are now matched against existing taxonomies to provide relevant links
* Tweak - Custom archive pages pagination
* Tweak - Custom archive pages specific titles
* Tweak - Show a dash instead of empty metadata in frontend
* Tweak - Add default runtime and release date/time formats
* Tweak - Limited number of items in Collections and Actors Widgets to lighten loading time
* Tweak - Updated default poster
* Dev - Better use of filters to display movie metadata and details and handle shortcodes and metadata aliases
* Dev - Cleaner Widgets views
* Fix - JavaScript bug in the movie editor preventing from manually setting a featured image after metadata import
* Fix - missing links on directors when a movie has two or more directors
* Fix - frontend PHP Warning when movie runtime is empty
* Fix - JavaScript bug when setting collections in movie editor
* Fix - Warnings on plugin activation when updating settings

= 1.0.2 =
* Fix - Markup error in readme
* Fix - Wrong PHP version requirement (PHP 5.3 required, not 5.2) - Thanks Ravavamouna

= 1.0.1 =
* Dev - Check plugin requirements before loading
* Fix - Missing status icon in frontend
* Fix - JS Search error in Movie Meta metabox
* Fix - Missing nonce in importer
* Fix - 12-hour time format bug on runtime
* Fix - JS error with custom dashboard widgets
* Tweak - Add 20+ new language for the API
* Tweak - New item in Dashboard "Right Now" Widget
* Tweak - WordPress < 3.8 icons and styling update
* Tweak - Backend CSS
* Tweak - Add an admin notice in case of missing Archive page
* Tweak - Language packs updated

= 1.0 =
* First stable release

== Upgrade Notice ==

= 3.0.0 =
Major update: new movie editor, importer, dashboard and data format. Your 2.1 library is migrated automatically and left untouched, so you can go back to 2.1.5. Theme template overrides are not used. Requires WordPress 6.7 and PHP 8.1. Back up your site first.

= 2.1.5.1 =
Security release, also fixing PHP 8 errors and warnings. Please update as soon as possible.

= 2.1.5 =
Security release: fixes several vulnerabilities. Please update as soon as possible.
