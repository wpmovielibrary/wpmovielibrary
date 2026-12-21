<?php
/**
 * About page: what 3.0 brings, the 2.1 migration, credits.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var bool   $legacy Whether the site ran 2.1.
 * @var string $images URL of the page's screenshots, with a trailing slash.
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$legacy ??= false;
$images ??= '';
$manage   = current_user_can( 'manage_options' );

$features = [
	[
		'image'  => 'editor.jpg',
		'height' => 642,
		'title' => __( 'Everything about a movie in one place', 'wpmovielibrary' ),
		'text'  => [
			__( 'The movie editor is a block: search TMDb right from the movie, see what came from TMDb and what you edited, revert a field, choose the actors to keep, pick a poster or a backdrop among all of TMDb’s images, and rate the movie.', 'wpmovielibrary' ),
			__( 'Refreshing a movie later never overwrites what you changed by hand.', 'wpmovielibrary' ),
		],
		'alt'   => __( 'The movie editor, with the backdrop, poster, title, director and rating of a movie, and its details below.', 'wpmovielibrary' ),
	],
	[
		'image' => 'importer.jpg',
		'title' => __( 'Import whole lists', 'wpmovielibrary' ),
		'text'  => [
			__( 'Paste a list of titles, one per line, with the year or an IMDb id when you know them. Each becomes a draft, matched automatically when TMDb finds one obvious result; pick the right movie for the others in a few clicks, then queue them: data, poster, backdrop, published.', 'wpmovielibrary' ),
		],
		'alt'   => __( 'The importer: a list of titles to paste, the import drafts and the queue.', 'wpmovielibrary' ),
	],
	[
		'image' => 'movies.jpg',
		'title' => __( 'Find any movie', 'wpmovielibrary' ),
		'text'  => [
			__( 'The movie list searches titles and original titles, filters by genre, director, actor, collection, year, runtime, rating, your own details and TMDb status, and sorts by title, year, runtime, rating or date.', 'wpmovielibrary' ),
			__( 'Click a genre, a director or a year in the list to filter by it; choose the columns you want; bookmark a search.', 'wpmovielibrary' ),
		],
		'alt'   => __( 'The movie list, with posters, years, directors, genres, runtimes and ratings.', 'wpmovielibrary' ),
	],
	[
		'image' => 'dashboard.jpg',
		'title' => __( 'Your library at a glance', 'wpmovielibrary' ),
		'text'  => [
			__( 'Recently added movies, best and worst rated, top genres, directors, actors and collections, at a glance.', 'wpmovielibrary' ),
		],
		'alt'   => __( 'The dashboard, with recently added and best rated movies.', 'wpmovielibrary' ),
	],
	[
		'image' => 'card.jpg',
		'title' => __( 'On your site', 'wpmovielibrary' ),
		'text'  => [
			__( 'A movie card on every movie page, in six styles: a modern card, or one of the poster, tabs, boxed tabs, sheet and vintage layouts.', 'wpmovielibrary' ),
			__( 'Block themes get movie, archive, genre, director, actor and collection templates; classic themes show the card in the content.', 'wpmovielibrary' ),
		],
		'alt'   => __( 'A movie page on the site: backdrop, poster, title, details, overview and actors.', 'wpmovielibrary' ),
	],
];
?>
<div class="wpmovielibrary-panels wpmovielibrary-about">

	<div class="wpmovielibrary-panel col-span-12 wpmovielibrary-about-intro">
		<div class="wpmovielibrary-panel-content">
			<h1><?php /* translators: %s: plugin version number */ echo esc_html( sprintf( __( 'Welcome to wpMovieLibrary %s', 'wpmovielibrary' ), WPMOLY_VERSION ) ); ?></h1>
			<p class="wpmovielibrary-about-lead"><?php esc_html_e( 'wpMovieLibrary has been rebuilt from the ground up: a new movie editor, an importer for whole lists, a movie list that finds anything, a dashboard, and cleaner data underneath. Here is what changed.', 'wpmovielibrary' ); ?></p>
			<p class="wpmovielibrary-about-actions">
				<?php if ( $manage ) : ?>
					<a class="button button-primary button-hero is-brand" href="<?php echo esc_url( admin_url( 'admin.php?page=wpmovielibrary' ) ); ?>"><?php esc_html_e( 'Go to your library', 'wpmovielibrary' ); ?></a>
					<a class="button button-hero" href="<?php echo esc_url( admin_url( 'admin.php?page=wpmovielibrary-importer' ) ); ?>"><?php esc_html_e( 'Import movies', 'wpmovielibrary' ); ?></a>
				<?php else : ?>
					<a class="button button-primary button-hero is-brand" href="<?php echo esc_url( admin_url( 'edit.php?post_type=movie' ) ); ?>"><?php esc_html_e( 'Go to your library', 'wpmovielibrary' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
	</div>

	<?php if ( $legacy ) : ?>
	<div class="wpmovielibrary-panel col-span-12 wpmovielibrary-about-legacy">
		<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'Coming from version 2.1', 'wpmovielibrary' ); ?></div>
		<div class="wpmovielibrary-panel-content">
			<ul>
				<li><?php esc_html_e( 'Your library is migrated automatically, in the background: movies, details, ratings, images and settings. Nothing version 2.1 stored is changed or removed, so you can go back to 2.1.5 at any time.', 'wpmovielibrary' ); ?></li>
				<li><?php esc_html_e( 'Your movie pages, archives, shortcodes and widgets keep working, at the same addresses.', 'wpmovielibrary' ); ?></li>
				<li><?php esc_html_e( 'To get everything TMDb knows about your movies (cast, all posters and backdrops, later refreshes), start the enrichment from the dashboard. It runs only when you ask, and keeps every value you edited in 2.1.', 'wpmovielibrary' ); ?></li>
			</ul>
			<?php if ( $manage ) : ?>
				<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpmovielibrary' ) ); ?>"><?php esc_html_e( 'See the migration on the dashboard', 'wpmovielibrary' ); ?></a></p>
			<?php endif; ?>
		</div>
	</div>
	<?php endif; ?>

	<div class="wpmovielibrary-panel col-span-12 wpmovielibrary-about-features">
		<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'What’s new', 'wpmovielibrary' ); ?></div>
		<div class="wpmovielibrary-panel-content">
			<?php foreach ( $features as $feature ) : ?>
				<div class="wpmovielibrary-about-feature">
					<div class="wpmovielibrary-about-feature-text">
						<h2><?php echo esc_html( $feature['title'] ); ?></h2>
						<?php foreach ( $feature['text'] as $paragraph ) : ?>
							<p><?php echo esc_html( $paragraph ); ?></p>
						<?php endforeach; ?>
					</div>
					<figure class="wpmovielibrary-about-feature-image">
						<img src="<?php echo esc_url( $images . $feature['image'] ); ?>" width="1120" height="<?php echo (int) ( $feature['height'] ?? 613 ); ?>" alt="<?php echo esc_attr( $feature['alt'] ); ?>" loading="lazy" decoding="async" />
					</figure>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="wpmovielibrary-panel col-span-4">
		<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'Your own details', 'wpmovielibrary' ); ?></div>
		<div class="wpmovielibrary-panel-content">
			<p><?php esc_html_e( 'Next to TMDb’s data, keep what is yours: status (available, loaned…), media (DVD, Blu-ray, VOD…), format, language, subtitles and your rating, in half stars.', 'wpmovielibrary' ); ?></p>
		</div>
	</div>

	<div class="wpmovielibrary-panel col-span-4">
		<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'No API key needed', 'wpmovielibrary' ); ?></div>
		<div class="wpmovielibrary-panel-content">
			<p><?php esc_html_e( 'Movie data comes from The Movie Database (TMDb), through the wpMovieLibrary relay: no account or key is needed. You can enter your own TMDb key in the settings to connect to TMDb directly.', 'wpmovielibrary' ); ?></p>
		</div>
	</div>

	<div class="wpmovielibrary-panel col-span-4">
		<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'Genres, directors, actors', 'wpmovielibrary' ); ?></div>
		<div class="wpmovielibrary-panel-content">
			<p><?php esc_html_e( 'Genres, directors, actors and collections have their own archive pages on your site, and their own screens under My Movie Library.', 'wpmovielibrary' ); ?></p>
		</div>
	</div>

	<div class="wpmovielibrary-panel col-span-8 wpmovielibrary-about-credits">
		<div class="wpmovielibrary-panel-header"><?php echo esc_html_x( 'Credits', 'about page section', 'wpmovielibrary' ); ?></div>
		<div class="wpmovielibrary-panel-content">
			<dl>
				<dt><?php esc_html_e( 'Lead developer', 'wpmovielibrary' ); ?></dt>
				<dd><a href="https://www.caercam.org/" target="_blank" rel="noopener noreferrer">Charlie Merland</a></dd>
				<dt><?php esc_html_e( 'Faithful Contributors', 'wpmovielibrary' ); ?></dt>
				<dd>lesurfeur, Ravavamouna, xdarkevil, zack06007, stargatehome, Fjellz, raicabogdan, mstashev, andyshears</dd>
				<dt><?php esc_html_e( 'German translation', 'wpmovielibrary' ); ?></dt>
				<dd>Mario Winkler</dd>
				<dt><?php esc_html_e( 'Built with', 'wpmovielibrary' ); ?></dt>
				<dd><a href="https://github.com/google/material-design-icons" target="_blank" rel="noopener noreferrer">Material Symbols</a>, <a href="https://fontawesome.com/" target="_blank" rel="noopener noreferrer">Font Awesome Free</a>, <a href="https://alpinejs.dev/" target="_blank" rel="noopener noreferrer">Alpine.js</a></dd>
			</dl>
			<p class="wpmovielibrary-about-tmdb"><?php esc_html_e( 'This product uses the TMDB API but is not endorsed or certified by TMDB.', 'wpmovielibrary' ); ?></p>
		</div>
	</div>

	<div class="wpmovielibrary-panel col-span-4">
		<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'Get involved', 'wpmovielibrary' ); ?></div>
		<div class="wpmovielibrary-panel-content">
			<ul class="wpmovielibrary-about-links">
				<li><a href="https://wplibraries.com/documentation/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'wpmovielibrary' ); ?></a></li>
				<li><a href="https://wordpress.org/support/plugin/wpmovielibrary/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support forum', 'wpmovielibrary' ); ?></a></li>
				<li><a href="https://wordpress.org/support/plugin/wpmovielibrary/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Rate wpMovieLibrary', 'wpmovielibrary' ); ?></a></li>
				<li><a href="https://github.com/wpmovielibrary/wpmovielibrary" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Contribute on GitHub', 'wpmovielibrary' ); ?></a></li>
				<li><a href="https://translate.wordpress.org/projects/wp-plugins/wpmovielibrary/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Translate wpMovieLibrary', 'wpmovielibrary' ); ?></a></li>
			</ul>
		</div>
	</div>

</div>
