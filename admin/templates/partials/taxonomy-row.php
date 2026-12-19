<?php
/**
 * Dashboard leaderboard row: rank, visual, term name, counts and bar.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var WP_Term    $term        Term.
 * @var int        $rank        Rank, from 1.
 * @var string     $visual      Visual, HTML built escaped by the leaderboard.
 * @var string     $variant     `portrait` or `icon`.
 * @var int        $movie_count Number of movies.
 * @var int|null   $genre_count Number of distinct genres, if any.
 * @var float|null $avg_rating  Average rating, if any.
 * @var int        $bar_width   Bar width, percentage.
 * @var string     $bar_color   Bar colour, hex.
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rank        ??= 1;
$visual      ??= '';
$variant     ??= 'portrait';
$movie_count ??= 0;
$genre_count ??= null;
$avg_rating  ??= null;
$bar_width   ??= 100;
$bar_color   ??= '#0a5f56';

// The meta line shares a single row with the term name, so it is kept to
// two segments: the movie count, then the average rating when the term has
// one — falling back to the distinct genre count otherwise. The complete
// breakdown goes to the link title, which has no width constraint.
/* translators: %s: number of movies */
$movies = sprintf( _n( '%s movie', '%s movies', $movie_count, 'wpmovielibrary' ), number_format_i18n( $movie_count ) );
/* translators: %s: number of genres */
$genres = null === $genre_count ? '' : sprintf( _n( '%s genre', '%s genres', $genre_count, 'wpmovielibrary' ), number_format_i18n( $genre_count ) );
/* translators: %s: average rating, e.g. "3.25". The leading character is a black star. */
$rating = null === $avg_rating ? '' : sprintf( __( '★ %s', 'wpmovielibrary' ), number_format_i18n( $avg_rating, 2 ) );

$meta  = implode( ' · ', array_filter( [ $movies, $rating ?: $genres ] ) );
$title = implode( ' · ', array_filter( [ $term->name, $movies, $genres, $rating ] ) );
$style = sprintf( '--wpmovielibrary-bar-width: %d%%; --wpmovielibrary-bar-color: %s;', (int) $bar_width, sanitize_hex_color( $bar_color ) ?: '#0a5f56' );
?>
<a href="<?php echo esc_url( get_edit_term_link( $term->term_id, $term->taxonomy ) ); ?>" class="wpmovielibrary-taxonomy-row" title="<?php echo esc_attr( $title ); ?>" style="<?php echo esc_attr( $style ); ?>">
	<span class="wpmovielibrary-taxonomy-row-rank"><?php echo esc_html( number_format_i18n( $rank ) ); ?></span>
	<span class="wpmovielibrary-taxonomy-row-visual is-<?php echo esc_attr( $variant ); ?>"><?php echo $visual; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG or escaped initials, see partials/leaderboard ?></span>
	<span class="wpmovielibrary-taxonomy-row-body">
		<span class="wpmovielibrary-taxonomy-row-head">
			<span class="wpmovielibrary-taxonomy-row-name"><?php echo esc_html( $term->name ); ?></span>
			<span class="wpmovielibrary-taxonomy-row-meta"><?php echo esc_html( $meta ); ?></span>
		</span>
		<span class="wpmovielibrary-taxonomy-row-bar"><span class="wpmovielibrary-taxonomy-row-bar-fill"></span></span>
	</span>
</a>
