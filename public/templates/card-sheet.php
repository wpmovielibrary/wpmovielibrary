<?php
/**
 * Movie card template: sheet theme.
 *
 * Variables: see card.php, plus `$field( $key )` (escaped HTML), `$row(
 * $key, $label )` (a labelled value, empty without value), `$label( $key )`,
 * `$icon( $name )` (inline SVG), `$rating_value`, `$rating_scale` (5 or 10), `$full_cast`,
 * `$backdrops` and `$posters` (`thumbnail` HTML, `url`), `$link`.
 *
 * @package WPMovieLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $row(), $field() and $icon() return escaped HTML


$wpmovielibrary_tag = 'h' . (int) $heading;
$wpmovielibrary_sub = 'h' . min( 6, (int) $heading + 1 );
$wpmovielibrary_sections = [
	[ __( 'Details', 'wpmovielibrary' ), [ 'homepage', 'production_countries', 'spoken_languages', 'release_date', 'local_release_date' ] ],
	[ __( 'Box Office', 'wpmovielibrary' ), [ 'budget', 'revenue' ] ],
	[ __( 'Credits', 'wpmovielibrary' ), [ 'production_companies', 'producer', 'photography', 'composer', 'author' ] ],
	[ __( 'Technical details', 'wpmovielibrary' ), [ 'runtime', 'status', 'media', 'format', 'language', 'subtitles' ] ],
];
?>
<article <?php echo $attributes; ?>>
	<header class="wpmovielibrary-headbox-header">
		<div class="wpmovielibrary-headbox-titles">
			<?php if ( $rating_value ) : ?>
			<div class="wpmovielibrary-headbox-rating"><?php echo $icon( 'star' ); ?> <?php echo esc_html( $rating_value ); ?><span class="wpmovielibrary-headbox-rating-max"><?php if ( 10 === ( $rating_scale ?? 5 ) ) : /* translators: after a rating, as in 7/10 */ esc_html_e( '/10', 'wpmovielibrary' ); else : /* translators: after a rating, as in 4.5/5 */ esc_html_e( '/5', 'wpmovielibrary' ); endif; ?></span></div>
			<?php endif; ?>
			<<?php echo esc_attr( $wpmovielibrary_tag ); ?> class="wpmovielibrary-card-title"><?php echo esc_html( $title ); ?><?php if ( $year ) : ?> <span class="wpmovielibrary-card-year">(<?php echo esc_html( $year ); ?>)</span><?php endif; ?></<?php echo esc_attr( $wpmovielibrary_tag ); ?>>
			<?php if ( $original ) : ?>
			<p class="wpmovielibrary-card-original-title"><?php echo esc_html( $original ); ?></p>
			<?php endif; ?>
			<p class="wpmovielibrary-headbox-release">
				<?php foreach ( [ 'certification', 'runtime', 'genres', 'release_date' ] as $wpmovielibrary_key ) : ?>
					<?php $wpmovielibrary_value = $field( $wpmovielibrary_key ); ?>
					<?php if ( '' !== $wpmovielibrary_value ) : ?>
				<span><?php echo wp_kses_post( $wpmovielibrary_value ); ?></span>
					<?php endif; ?>
				<?php endforeach; ?>
			</p>
		</div>
		<?php if ( $poster || $backdrop ) : ?>
		<div class="wpmovielibrary-headbox-visuals">
			<?php if ( $poster ) : ?>
			<div class="wpmovielibrary-headbox-poster"><?php echo $poster; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?></div>
			<?php endif; ?>
			<?php if ( $backdrop ) : ?>
			<div class="wpmovielibrary-headbox-backdrop"><?php echo $backdrop; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?></div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</header>
	<div class="wpmovielibrary-headbox-intro">
		<?php if ( $tagline ) : ?>
		<p class="wpmovielibrary-card-tagline"><?php echo esc_html( $tagline ); ?></p>
		<?php endif; ?>
		<?php
		echo $row( 'director' );
		echo $row( 'writer' );
		echo $row( 'cast', __( 'Stars', 'wpmovielibrary' ), [ 'count' => 4 ] );
		?>
	</div>
	<?php if ( $backdrops ) : ?>
	<ul class="wpmovielibrary-images is-strip">
		<?php foreach ( array_slice( $backdrops, 0, 8 ) as $wpmovielibrary_image ) : ?>
		<li><a href="<?php echo esc_url( $wpmovielibrary_image['url'] ); ?>"><?php echo $wpmovielibrary_image['thumbnail']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?></a></li>
		<?php endforeach; ?>
	</ul>
	<?php endif; ?>
	<?php if ( $cast ) : ?>
	<section class="wpmovielibrary-headbox-section is-cast">
		<<?php echo esc_attr( $wpmovielibrary_sub ); ?> class="wpmovielibrary-headbox-heading"><?php esc_html_e( 'Cast', 'wpmovielibrary' ); ?></<?php echo esc_attr( $wpmovielibrary_sub ); ?>>
		<ul class="wpmovielibrary-headbox-cast">
			<?php foreach ( $cast as $wpmovielibrary_person ) : ?>
			<li>
				<?php if ( $wpmovielibrary_person['url'] ) : ?>
				<a href="<?php echo esc_url( $wpmovielibrary_person['url'] ); ?>"><?php echo esc_html( $wpmovielibrary_person['name'] ); ?></a>
				<?php else : ?>
				<span><?php echo esc_html( $wpmovielibrary_person['name'] ); ?></span>
				<?php endif; ?>
				<span class="wpmovielibrary-card-cast-character"><?php echo esc_html( $wpmovielibrary_person['character'] ?? '' ); ?></span>
			</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php endif; ?>
	<?php if ( $overview ) : ?>
	<section class="wpmovielibrary-headbox-section is-storyline">
		<<?php echo esc_attr( $wpmovielibrary_sub ); ?> class="wpmovielibrary-headbox-heading"><?php esc_html_e( 'Storyline', 'wpmovielibrary' ); ?></<?php echo esc_attr( $wpmovielibrary_sub ); ?>>
		<?php echo wp_kses_post( $overview ); ?>
	</section>
	<?php endif; ?>
	<?php foreach ( $wpmovielibrary_sections as [ $wpmovielibrary_heading, $wpmovielibrary_keys ] ) : ?>
		<?php
		$wpmovielibrary_rows = implode( '', array_map( $row, $wpmovielibrary_keys ) );
		if ( '' === $wpmovielibrary_rows ) {
			continue;
		}
		?>
	<section class="wpmovielibrary-headbox-section">
		<<?php echo esc_attr( $wpmovielibrary_sub ); ?> class="wpmovielibrary-headbox-heading"><?php echo esc_html( $wpmovielibrary_heading ); ?></<?php echo esc_attr( $wpmovielibrary_sub ); ?>>
		<?php echo $wpmovielibrary_rows; ?>
	</section>
	<?php endforeach; ?>
</article>
