<?php
/**
 * Movie card template: vintage theme.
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
$wpmovielibrary_id    = 'wpmovielibrary-card-' . (int) $post_id;
$wpmovielibrary_panels = [
	'overview' => [ 'icon' => 'overview', 'label' => __( 'Overview', 'wpmovielibrary' ), 'keys' => [] ],
	'meta'     => [ 'icon' => 'meta', 'label' => __( 'Metadata', 'wpmovielibrary' ), 'keys' => [ 'director', 'producer', 'photography', 'composer', 'writer', 'author', 'production_companies', 'production_countries', 'spoken_languages', 'release_date', 'budget', 'revenue' ] ],
	'details'  => [ 'icon' => 'details', 'label' => __( 'Details', 'wpmovielibrary' ), 'keys' => [ 'format', 'media', 'status', 'rating', 'language', 'subtitles' ] ],
	'images'   => [ 'icon' => 'images', 'label' => __( 'Images', 'wpmovielibrary' ), 'keys' => [] ],
	'cast'     => [ 'icon' => 'cast', 'label' => __( 'Actors', 'wpmovielibrary' ), 'keys' => [] ],
];
if ( ! $backdrops && ! $posters ) {
	unset( $wpmovielibrary_panels['images'] );
}
?>
<article <?php echo $attributes; ?> data-wpmovielibrary-card>
	<header class="wpmovielibrary-headbox-header">
		<div class="wpmovielibrary-headbox-backdrop" aria-hidden="true">
			<?php echo $backdrop ?: $poster; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?>
		</div>
		<?php if ( $rating_value ) : ?>
		<div class="wpmovielibrary-headbox-rating"><?php echo $icon( 'star' ); ?> <?php echo esc_html( $rating_value ); ?></div>
		<?php endif; ?>
		<div class="wpmovielibrary-headbox-titles">
			<<?php echo esc_attr( $wpmovielibrary_tag ); ?> class="wpmovielibrary-card-title"><?php echo esc_html( $title ); ?></<?php echo esc_attr( $wpmovielibrary_tag ); ?>>
			<?php if ( $tagline ) : ?>
			<p class="wpmovielibrary-card-tagline"><?php echo esc_html( $tagline ); ?></p>
			<?php endif; ?>
		</div>
		<p class="wpmovielibrary-headbox-release">
			<?php foreach ( [ 'year', 'runtime', 'certification' ] as $wpmovielibrary_key ) : ?>
				<?php $wpmovielibrary_value = $field( $wpmovielibrary_key ); ?>
				<?php if ( '' !== $wpmovielibrary_value ) : ?>
			<span><?php echo wp_kses_post( $wpmovielibrary_value ); ?></span>
				<?php endif; ?>
			<?php endforeach; ?>
		</p>
		<div class="wpmovielibrary-headbox-menu" role="tablist" aria-label="<?php echo esc_attr( $title ); ?>" hidden data-wpmovielibrary-tabs>
			<?php foreach ( $wpmovielibrary_panels as $wpmovielibrary_key => $wpmovielibrary_panel ) : ?>
			<button type="button" role="tab" id="<?php echo esc_attr( $wpmovielibrary_id . '-tab-' . $wpmovielibrary_key ); ?>" aria-controls="<?php echo esc_attr( $wpmovielibrary_id . '-' . $wpmovielibrary_key ); ?>" aria-selected="<?php echo 'overview' === $wpmovielibrary_key ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $wpmovielibrary_panel['label'] ); ?>"<?php echo 'overview' === $wpmovielibrary_key ? '' : ' tabindex="-1"'; ?>>
				<?php echo $icon( $wpmovielibrary_panel['icon'] ); ?>
				<span class="screen-reader-text"><?php echo esc_html( $wpmovielibrary_panel['label'] ); ?></span>
			</button>
			<?php endforeach; ?>
		</div>
	</header>
	<div class="wpmovielibrary-headbox-content">
		<?php foreach ( $wpmovielibrary_panels as $wpmovielibrary_key => $wpmovielibrary_panel ) : ?>
		<section class="wpmovielibrary-headbox-panel is-<?php echo esc_attr( $wpmovielibrary_key ); ?>" id="<?php echo esc_attr( $wpmovielibrary_id . '-' . $wpmovielibrary_key ); ?>" role="tabpanel" aria-labelledby="<?php echo esc_attr( $wpmovielibrary_id . '-tab-' . $wpmovielibrary_key ); ?>" data-wpmovielibrary-panel>
			<?php if ( 'overview' === $wpmovielibrary_key ) : ?>
				<?php echo $icon( 'overview' ); ?>
				<?php echo wp_kses_post( $overview ); ?>
			<?php elseif ( 'images' === $wpmovielibrary_key ) : ?>
				<?php foreach ( [ 'backdrops', 'posters' ] as $wpmovielibrary_type ) : ?>
					<?php if ( ${ $wpmovielibrary_type } ) : ?>
			<ul class="wpmovielibrary-images is-<?php echo esc_attr( $wpmovielibrary_type ); ?>">
						<?php foreach ( ${ $wpmovielibrary_type } as $wpmovielibrary_image ) : ?>
				<li><a href="<?php echo esc_url( $wpmovielibrary_image['url'] ); ?>"><?php echo $wpmovielibrary_image['thumbnail']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?></a></li>
						<?php endforeach; ?>
			</ul>
					<?php endif; ?>
				<?php endforeach; ?>
			<?php elseif ( 'cast' === $wpmovielibrary_key ) : ?>
				<?php echo $row( 'cast', __( 'Starring', 'wpmovielibrary' ) ); ?>
			<?php else : ?>
				<?php echo implode( '', array_map( $row, $wpmovielibrary_panel['keys'] ) ); ?>
			<?php endif; ?>
		</section>
		<?php endforeach; ?>
	</div>
</article>
