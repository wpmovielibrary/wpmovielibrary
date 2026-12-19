<?php
/**
 * Movie card template: tabs and boxed tabs themes.
 *
 * Variables: see card.php, plus `$field( $key )` (escaped HTML), `$row(
 * $key, $label )` (a labelled value, empty without value), `$label( $key )`,
 * `$icon( $name )` (inline SVG), `$rating_value`, `$full_cast`,
 * `$backdrops` and `$posters` (`thumbnail` HTML, `url`), `$link`.
 *
 * @package WPMovieLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $row(), $field() and $icon() return escaped HTML


$wpmovielibrary_tag   = 'h' . (int) $heading;
$wpmovielibrary_sub   = 'h' . min( 6, (int) $heading + 1 );
$wpmovielibrary_id    = 'wpmovielibrary-card-' . (int) $post_id;
$wpmovielibrary_tabs  = [
	'overview' => [ 'icon' => 'home', 'label' => __( 'Overview', 'wpmovielibrary' ), 'hidden' => true ],
	'details'  => [ 'icon' => 'details', 'label' => __( 'Details', 'wpmovielibrary' ), 'hidden' => false ],
	'cast'     => [ 'icon' => 'cast', 'label' => __( 'Casting', 'wpmovielibrary' ), 'hidden' => false ],
];
if ( $backdrops || $posters ) {
	$wpmovielibrary_tabs['images'] = [ 'icon' => 'images', 'label' => __( 'Images', 'wpmovielibrary' ), 'hidden' => false ];
}
?>
<article <?php echo $attributes; ?> data-wpmovielibrary-card>
	<?php // The page title on a block theme's movie page (its template has no other); the theme shows one elsewhere. ?>
	<<?php echo esc_attr( $wpmovielibrary_tag ); ?> class="wpmovielibrary-card-title<?php echo 1 === (int) $heading ? '' : ' screen-reader-text'; ?>"><?php echo esc_html( $title ); ?></<?php echo esc_attr( $wpmovielibrary_tag ); ?>>
	<div class="wpmovielibrary-headbox-menu" role="tablist" aria-label="<?php echo esc_attr( $title ); ?>" hidden data-wpmovielibrary-tabs>
		<?php foreach ( $wpmovielibrary_tabs as $wpmovielibrary_key => $wpmovielibrary_tab ) : ?>
		<button type="button" role="tab" id="<?php echo esc_attr( $wpmovielibrary_id . '-tab-' . $wpmovielibrary_key ); ?>" aria-controls="<?php echo esc_attr( $wpmovielibrary_id . '-' . $wpmovielibrary_key ); ?>" aria-selected="<?php echo 'overview' === $wpmovielibrary_key ? 'true' : 'false'; ?>"<?php echo 'overview' === $wpmovielibrary_key ? '' : ' tabindex="-1"'; ?>>
			<?php echo $icon( $wpmovielibrary_tab['icon'] ); ?>
			<span<?php echo $wpmovielibrary_tab['hidden'] ? ' class="screen-reader-text"' : ''; ?>><?php echo esc_html( $wpmovielibrary_tab['label'] ); ?></span>
		</button>
		<?php endforeach; ?>
	</div>

	<section class="wpmovielibrary-headbox-panel is-overview" id="<?php echo esc_attr( $wpmovielibrary_id . '-overview' ); ?>" role="tabpanel" aria-labelledby="<?php echo esc_attr( $wpmovielibrary_id . '-tab-overview' ); ?>" data-wpmovielibrary-panel>
		<div class="wpmovielibrary-headbox-summary">
			<?php if ( $poster ) : ?>
			<div class="wpmovielibrary-headbox-poster"><?php echo $poster; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?></div>
			<?php endif; ?>
			<div class="wpmovielibrary-headbox-fields">
				<?php
				$wpmovielibrary_release = $field( 'release_date' );
				$wpmovielibrary_runtime = $field( 'runtime' );
				if ( $wpmovielibrary_release ) :
					?>
				<div class="wpmovielibrary-field is-release_date"><span class="wpmovielibrary-field-label"><?php esc_html_e( 'Release date', 'wpmovielibrary' ); ?></span> <span class="wpmovielibrary-field-value"><?php echo wp_kses_post( $wpmovielibrary_release ); ?><?php echo $wpmovielibrary_runtime ? ' (' . wp_kses_post( $wpmovielibrary_runtime ) . ')' : ''; ?></span></div>
				<?php endif; ?>
				<?php
				echo $row( 'director', __( 'By', 'wpmovielibrary' ) );
				echo $row( 'cast', __( 'Starring', 'wpmovielibrary' ), [ 'count' => 4 ] );
				echo $row( 'genres' );
				echo $row( 'production_countries', __( 'Countries', 'wpmovielibrary' ) );
				if ( $rating ) :
					?>
				<div class="wpmovielibrary-field is-rating"><span class="wpmovielibrary-field-label"><?php echo esc_html( $label( 'rating' ) ); ?></span> <span class="wpmovielibrary-field-value"><?php echo wp_kses_post( $rating ); ?></span></div>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( $overview ) : ?>
		<div class="wpmovielibrary-headbox-synopsis">
			<<?php echo esc_attr( $wpmovielibrary_sub ); ?> class="wpmovielibrary-headbox-heading"><?php esc_html_e( 'Synopsis and details', 'wpmovielibrary' ); ?></<?php echo esc_attr( $wpmovielibrary_sub ); ?>>
			<?php echo wp_kses_post( $overview ); ?>
		</div>
		<?php endif; ?>
		<button type="button" class="wpmovielibrary-headbox-more" aria-expanded="false" aria-controls="<?php echo esc_attr( $wpmovielibrary_id . '-more' ); ?>" data-wpmovielibrary-toggle hidden>
			<span data-wpmovielibrary-toggle-label data-more="<?php esc_attr_e( 'Show details', 'wpmovielibrary' ); ?>" data-less="<?php esc_attr_e( 'Hide details', 'wpmovielibrary' ); ?>"><?php esc_html_e( 'Show details', 'wpmovielibrary' ); ?></span>
			<?php echo $icon( 'chevron' ); ?>
		</button>
		<div class="wpmovielibrary-headbox-striped" id="<?php echo esc_attr( $wpmovielibrary_id . '-more' ); ?>" data-wpmovielibrary-more>
			<?php
			echo $row( 'production_companies' );
			echo $row( 'year', __( 'Release year', 'wpmovielibrary' ) );
			echo $row( 'budget' );
			echo $row( 'revenue' );
			echo $row( 'spoken_languages' );
			echo $row( 'homepage', __( 'Official website', 'wpmovielibrary' ) );
			?>
		</div>
	</section>

	<section class="wpmovielibrary-headbox-panel is-details" id="<?php echo esc_attr( $wpmovielibrary_id . '-details' ); ?>" role="tabpanel" aria-labelledby="<?php echo esc_attr( $wpmovielibrary_id . '-tab-details' ); ?>" data-wpmovielibrary-panel>
		<<?php echo esc_attr( $wpmovielibrary_sub ); ?> class="wpmovielibrary-headbox-heading"><?php esc_html_e( 'Viewing details', 'wpmovielibrary' ); ?></<?php echo esc_attr( $wpmovielibrary_sub ); ?>>
		<div class="wpmovielibrary-headbox-striped">
			<?php
			foreach ( [ 'status', 'media', 'format', 'language', 'subtitles' ] as $wpmovielibrary_key ) {
				echo $row( $wpmovielibrary_key );
			}
			?>
		</div>
		<<?php echo esc_attr( $wpmovielibrary_sub ); ?> class="wpmovielibrary-headbox-heading"><?php esc_html_e( 'Release info', 'wpmovielibrary' ); ?></<?php echo esc_attr( $wpmovielibrary_sub ); ?>>
		<div class="wpmovielibrary-headbox-striped">
			<?php
			foreach ( [ 'original_title', 'release_date', 'local_release_date', 'runtime', 'production_companies', 'production_countries', 'spoken_languages', 'genres', 'director', 'producer', 'photography', 'composer', 'author', 'writer', 'certification', 'budget', 'revenue', 'homepage' ] as $wpmovielibrary_key ) {
				echo $row( $wpmovielibrary_key );
			}
			?>
		</div>
	</section>

	<section class="wpmovielibrary-headbox-panel is-cast" id="<?php echo esc_attr( $wpmovielibrary_id . '-cast' ); ?>" role="tabpanel" aria-labelledby="<?php echo esc_attr( $wpmovielibrary_id . '-tab-cast' ); ?>" data-wpmovielibrary-panel>
		<?php echo $row( 'director' ); ?>
		<?php if ( $full_cast ) : ?>
		<<?php echo esc_attr( $wpmovielibrary_sub ); ?> class="wpmovielibrary-headbox-heading"><?php esc_html_e( 'Actors and actresses', 'wpmovielibrary' ); ?></<?php echo esc_attr( $wpmovielibrary_sub ); ?>>
		<ul class="wpmovielibrary-headbox-people">
			<?php foreach ( $full_cast as $wpmovielibrary_i => $wpmovielibrary_person ) : ?>
			<li<?php echo 6 <= $wpmovielibrary_i ? ' class="is-small"' : ''; ?>>
				<?php if ( $wpmovielibrary_person['url'] ) : ?>
				<a href="<?php echo esc_url( $wpmovielibrary_person['url'] ); ?>"><?php echo esc_html( $wpmovielibrary_person['name'] ); ?></a>
				<?php else : ?>
				<span><?php echo esc_html( $wpmovielibrary_person['name'] ); ?></span>
				<?php endif; ?>
				<?php if ( ! empty( $wpmovielibrary_person['character'] ) ) : ?>
				<span class="wpmovielibrary-card-cast-character"><?php echo esc_html( $wpmovielibrary_person['character'] ); ?></span>
				<?php endif; ?>
			</li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
	</section>

	<?php if ( isset( $wpmovielibrary_tabs['images'] ) ) : ?>
	<section class="wpmovielibrary-headbox-panel is-images" id="<?php echo esc_attr( $wpmovielibrary_id . '-images' ); ?>" role="tabpanel" aria-labelledby="<?php echo esc_attr( $wpmovielibrary_id . '-tab-images' ); ?>" data-wpmovielibrary-panel>
		<?php foreach ( [ 'backdrops' => __( 'Backdrops', 'wpmovielibrary' ), 'posters' => __( 'Posters', 'wpmovielibrary' ) ] as $wpmovielibrary_key => $wpmovielibrary_heading ) : ?>
			<?php if ( ${ $wpmovielibrary_key } ) : ?>
		<<?php echo esc_attr( $wpmovielibrary_sub ); ?> class="wpmovielibrary-headbox-heading"><?php echo esc_html( $wpmovielibrary_heading ); ?></<?php echo esc_attr( $wpmovielibrary_sub ); ?>>
		<ul class="wpmovielibrary-images is-<?php echo esc_attr( $wpmovielibrary_key ); ?>">
				<?php foreach ( ${ $wpmovielibrary_key } as $wpmovielibrary_image ) : ?>
			<li><a href="<?php echo esc_url( $wpmovielibrary_image['url'] ); ?>"><?php echo $wpmovielibrary_image['thumbnail']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?></a></li>
				<?php endforeach; ?>
		</ul>
			<?php endif; ?>
		<?php endforeach; ?>
	</section>
	<?php endif; ?>
</article>
