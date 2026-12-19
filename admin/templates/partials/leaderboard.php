<?php
/**
 * Dashboard leaderboard: the most used terms of a taxonomy.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var array    $leaderboard    `key`, `title`, `empty`, `view_all`, `total`, `taxonomy`, `terms`, `max`; see Admin\Dashboard.
 * @var array    $taxonomy_stats Per-term statistics, by `{taxonomy}_{term_id}`.
 * @var string[] $term_colors    Bar colours, by term ID.
 * @var string[] $genre_icons    Genre icons (static SVG), by slug.
 * @var string[] $genre_tmdb_ids Genre slugs, by TMDb genre ID.
 */

use WPMovieLibrary\Registrars\Post_Meta;

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$taxonomy_stats ??= [];
$term_colors    ??= [];
$genre_icons    ??= [];
$genre_tmdb_ids ??= [];

// Row visuals: genres get their icon (by slug, else by TMDb genre id),
// collections a shared stack glyph, both on a solid tile; directors their
// initials and actors a silhouette, on the hatched disc standing in for a
// photo.
$key        = $leaderboard['key'];
$variant    = in_array( $key, [ 'genre', 'collection' ], true ) ? 'icon' : 'portrait';
$silhouette = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="48" height="48" aria-hidden="true" fill="currentColor"><circle cx="24" cy="15" r="9"/><path d="M7 42c0-9.5 7.5-15 17-15s17 5.5 17 15z"/></svg>';
$stack      = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="48" height="48" aria-hidden="true" fill="currentColor"><rect x="8" y="20" width="32" height="20" rx="3"/><rect x="11" y="14" width="26" height="4" rx="2" opacity=".75"/><rect x="14" y="8" width="20" height="4" rx="2" opacity=".5"/></svg>';
$edit_link  = admin_url( 'edit-tags.php?taxonomy=' . $leaderboard['taxonomy'] . '&post_type=movie' );
?>
<div id="wpmovielibrary-top-<?php echo esc_attr( $key ); ?>" class="wpmovielibrary-panel wpmovielibrary-panel-leaderboard col-span-4">
	<div class="wpmovielibrary-panel-header"><?php echo esc_html( $leaderboard['title'] ); ?></div>
	<div class="wpmovielibrary-panel-content">
		<?php if ( ! $leaderboard['terms'] ) : ?>
			<p class="wpmovielibrary-panel-empty"><?php echo esc_html( $leaderboard['empty'] ); ?></p>
		<?php else : ?>
			<?php
			foreach ( $leaderboard['terms'] as $index => $term ) {
				if ( 'genre' === $key ) {
					$tmdb_id  = (int) get_term_meta( $term->term_id, Post_Meta::PREFIX . 'tmdb_id', true );
					$icon_key = isset( $genre_icons[ $term->slug ] ) ? $term->slug : ( $genre_tmdb_ids[ $tmdb_id ] ?? 'default' );
					$visual   = $genre_icons[ $icon_key ] ?? $genre_icons['default'];
				} elseif ( 'collection' === $key ) {
					$visual = $stack;
				} elseif ( 'actor' === $key ) {
					$visual = $silhouette;
				} else {
					// Initials: first letter of the first two words, leading
					// articles aside; first two letters of a single word.
					$words      = preg_split( '/\s+/', trim( (string) $term->name ) );
					$meaningful = array_values( array_filter( $words, fn( $word ) => ! in_array( mb_strtolower( $word ), [ 'the', 'a', 'an', 'le', 'la', 'les' ], true ) ) ) ?: $words;
					$initials   = 1 < count( $meaningful ) ? mb_substr( $meaningful[0], 0, 1 ) . mb_substr( end( $meaningful ), 0, 1 ) : mb_substr( $meaningful[0], 0, 2 );
					$visual     = '<span class="wpmovielibrary-taxonomy-row-initials" aria-hidden="true">' . esc_html( mb_strtoupper( $initials ) ) . '</span>';
				}
				$stats = $taxonomy_stats[ $term->taxonomy . '_' . $term->term_id ] ?? [];

				$this->partial( 'partials/taxonomy-row', [
					'term'        => $term,
					'rank'        => $index + 1,
					'visual'      => $visual,
					'variant'     => $variant,
					'movie_count' => $stats['movie_count'] ?? 0,
					'genre_count' => $stats['genre_count'] ?? null,
					'avg_rating'  => $stats['avg_rating'] ?? null,
					'bar_width'   => 0 < $leaderboard['max'] ? round( (int) $term->count / $leaderboard['max'] * 100 ) : 100,
					'bar_color'   => $term_colors[ $term->term_id ] ?? '#0a5f56',
				] );
			}
			?>
		<?php endif; ?>
	</div>
	<?php if ( $leaderboard['terms'] ) : ?>
		<div class="wpmovielibrary-panel-footer">
			<a href="<?php echo esc_url( $edit_link ); ?>" class="wpmovielibrary-panel-view-all"><?php echo esc_html( sprintf( $leaderboard['view_all'], number_format_i18n( $leaderboard['total'] ) ) ); ?> &rarr;</a>
		</div>
	<?php endif; ?>
</div>
