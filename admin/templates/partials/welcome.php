<?php
/**
 * Dashboard panel shown while the library is empty.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var array $totals Library counts.
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$totals ??= [];
$pending = (int) ( $totals['imported'] ?? 0 ) + (int) ( $totals['queued'] ?? 0 );
?>
<div id="wpmovielibrary-welcome" class="wpmovielibrary-panel wpmovielibrary-welcome">
	<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'Welcome to your movie library', 'wpmovielibrary' ); ?></div>
	<div class="wpmovielibrary-panel-content">
		<p><?php esc_html_e( 'Your library is empty for now. Add movies one by one, or paste a whole list of titles into the importer: wpMovieLibrary finds them on TMDb and fills in their details, cast, posters and backdrops.', 'wpmovielibrary' ); ?></p>
		<?php if ( $pending ) : ?>
			<p><?php /* translators: %s: number of movies */ echo esc_html( sprintf( _n( '%s movie is waiting in the importer.', '%s movies are waiting in the importer.', $pending, 'wpmovielibrary' ), number_format_i18n( $pending ) ) ); ?></p>
		<?php endif; ?>
		<div class="wpmovielibrary-welcome-actions">
			<a class="button button-primary button-hero is-brand" href="<?php echo esc_url( admin_url( 'admin.php?page=wpmovielibrary-importer' ) ); ?>"><?php esc_html_e( 'Import movies', 'wpmovielibrary' ); ?></a>
			<a class="button button-hero" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=movie' ) ); ?>"><?php esc_html_e( 'Add a movie', 'wpmovielibrary' ); ?></a>
		</div>
	</div>
</div>

