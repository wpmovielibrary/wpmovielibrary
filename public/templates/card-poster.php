<?php
/**
 * Movie card template: poster theme.
 *
 * Variables: see card.php, plus `$field( $key )` (escaped HTML), `$row(
 * $key, $label )` (a labelled value, empty without value), `$label( $key )`,
 * `$icon( $name )` (inline SVG), `$rating_value`, `$full_cast`,
 * `$link`.
 *
 * @package WPMovieLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $row(), $field() and $icon() return escaped HTML

$wpmovielibrary_tag = 'h' . (int) $heading;
?>
<article <?php echo $attributes; ?> data-wpmovielibrary-card>
	<header class="wpmovielibrary-headbox-header">
		<div class="wpmovielibrary-headbox-backdrop" aria-hidden="true">
			<?php echo ( $backdrop ?: $poster ) . $slides; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?>
		</div>
		<?php if ( $poster ) : ?>
		<div class="wpmovielibrary-headbox-poster"><?php echo $poster; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?></div>
		<?php endif; ?>
		<?php if ( $rating_value ) : ?>
		<div class="wpmovielibrary-headbox-rating"><?php echo $icon( 'star' ); ?> <?php echo esc_html( $rating_value ); ?></div>
		<?php endif; ?>
		<div class="wpmovielibrary-headbox-titles">
			<<?php echo esc_attr( $wpmovielibrary_tag ); ?> class="wpmovielibrary-card-title"><?php echo wp_kses_post( $title_html ); ?></<?php echo esc_attr( $wpmovielibrary_tag ); ?>>
			<?php if ( $original ) : ?>
			<p class="wpmovielibrary-card-original-title"><?php echo esc_html( $original ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<div class="wpmovielibrary-headbox-content" id="wpmovielibrary-card-<?php echo (int) $post_id; ?>-content">
		<div class="wpmovielibrary-headbox-crew">
			<?php
			echo $row( 'director', __( 'Directed by', 'wpmovielibrary' ) );
			echo $row( 'producer', __( 'Produced by', 'wpmovielibrary' ) );
			echo $row( 'photography', __( 'Photography by', 'wpmovielibrary' ) );
			echo $row( 'composer', __( 'Music by', 'wpmovielibrary' ) );
			echo $row( 'writer', __( 'Written by', 'wpmovielibrary' ) );
			?>
		</div>
		<div class="wpmovielibrary-headbox-metadata">
			<p class="wpmovielibrary-headbox-release">
				<?php foreach ( [ 'year', 'runtime', 'certification' ] as $wpmovielibrary_key ) : ?>
					<?php $wpmovielibrary_value = $field( $wpmovielibrary_key ); ?>
					<?php if ( '' !== $wpmovielibrary_value ) : ?>
				<span><?php echo wp_kses_post( $wpmovielibrary_value ); ?></span>
					<?php endif; ?>
				<?php endforeach; ?>
			</p>
			<p class="wpmovielibrary-headbox-genres"><?php echo wp_kses_post( $field( 'genres' ) ); ?></p>
			<?php if ( $tagline ) : ?>
			<p class="wpmovielibrary-card-tagline"><?php echo esc_html( $tagline ); ?></p>
			<?php endif; ?>
			<div class="wpmovielibrary-headbox-overview"><?php echo wp_kses_post( $overview ); ?></div>
			<?php
			echo $row( 'cast', __( 'Starring', 'wpmovielibrary' ) );
			$wpmovielibrary_countries = $field( 'production_countries' );
			$wpmovielibrary_companies = $field( 'production_companies' );
			if ( $wpmovielibrary_countries || $wpmovielibrary_companies ) :
				?>
			<div class="wpmovielibrary-field is-production">
				<?php
				$wpmovielibrary_value = static fn( $html ) => '<span class="wpmovielibrary-field-value">' . $html . '</span>';
				if ( $wpmovielibrary_countries && $wpmovielibrary_companies ) {
					/* translators: 1: production countries, 2: production companies */
					$wpmovielibrary_production = sprintf( esc_html__( 'Produced in %1$s by %2$s', 'wpmovielibrary' ), $wpmovielibrary_value( $wpmovielibrary_countries ), $wpmovielibrary_value( $wpmovielibrary_companies ) );
				} elseif ( $wpmovielibrary_countries ) {
					/* translators: %s: production countries */
					$wpmovielibrary_production = sprintf( esc_html__( 'Produced in %s', 'wpmovielibrary' ), $wpmovielibrary_value( $wpmovielibrary_countries ) );
				} else {
					/* translators: %s: production companies */
					$wpmovielibrary_production = sprintf( esc_html__( 'Produced by %s', 'wpmovielibrary' ), $wpmovielibrary_value( $wpmovielibrary_companies ) );
				}
				echo wp_kses_post( $wpmovielibrary_production );
				?>
			</div>
			<?php endif; ?>
		</div>
		<?php if ( $more_images ) : ?>
		<div class="wpmovielibrary-headbox-images">
			<?php
			echo $gallery( $backdrops, 'backdrop', 'is-strip' );
			echo $gallery( $posters, 'poster', 'is-strip' );
			?>
		</div>
		<?php endif; ?>
	</div>
	<button type="button" class="wpmovielibrary-headbox-toggle" aria-expanded="false" aria-controls="wpmovielibrary-card-<?php echo (int) $post_id; ?>-content" data-wpmovielibrary-toggle hidden>
		<span class="screen-reader-text" data-wpmovielibrary-toggle-label data-more="<?php esc_attr_e( 'Show details', 'wpmovielibrary' ); ?>" data-less="<?php esc_attr_e( 'Hide details', 'wpmovielibrary' ); ?>"><?php esc_html_e( 'Show details', 'wpmovielibrary' ); ?></span>
		<?php echo $icon( 'chevron' ); ?>
	</button>
</article>
