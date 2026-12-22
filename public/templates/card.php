<?php
/**
 * Movie card template.
 *
 * @package WPMovieLibrary
 *
 * @var int     $post_id    Movie post ID.
 * @var string  $attributes Wrapper attributes, escaped.
 * @var int     $heading    Title heading level.
 * @var string  $title      Title.
 * @var string  $title_html Title, HTML: a link to the movie in a list.
 * @var bool    $linked     Whether the title is a link.
 * @var string  $original   Original title, when it differs.
 * @var string  $year       Release year.
 * @var string  $tagline    Tagline.
 * @var string  $rating     Personal rating stars, HTML.
 * @var string  $poster     Poster image, HTML.
 * @var string  $backdrop   Backdrop image, HTML.
 * @var array[] $meta       `key`, `label`, `value` (HTML).
 * @var string  $overview   Overview, HTML.
 * @var array[] $cast       `name`, `character`, `url`.
 * @var int     $cast_total Number of actors.
 * @var array[] $details    `key`, `label`, `value`, `url`.
 * @var int[]   $backdrops  Attachment IDs of the backdrops.
 * @var int[]   $posters    Attachment IDs of the posters.
 * @var bool    $more_images Whether there are other images than the poster and backdrop above.
 * @var string  $slides     Other backdrops for the slideshow, HTML; empty without one.
 * @var callable $gallery   `$gallery( $ids, $type, $class )`: list of images, HTML.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpmovielibrary_tag = 'h' . (int) $heading;
?>
<article <?php echo $attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by get_block_wrapper_attributes() or the card class ?> data-wpmovielibrary-card>
	<header class="wpmovielibrary-card-head<?php echo $backdrop ? ' has-backdrop' : ''; ?>">
		<?php if ( $backdrop ) : ?>
		<div class="wpmovielibrary-card-backdrop"><?php echo $backdrop . $slides; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?></div>
		<?php endif; ?>
		<?php if ( $poster ) : ?>
		<div class="wpmovielibrary-card-poster"><?php echo $poster; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?></div>
		<?php endif; ?>
		<div class="wpmovielibrary-card-heading">
			<<?php echo esc_attr( $wpmovielibrary_tag ); ?> class="wpmovielibrary-card-title">
				<?php echo wp_kses_post( $title_html ); ?>
				<?php if ( $year ) : ?>
				<span class="wpmovielibrary-card-year">(<?php echo esc_html( $year ); ?>)</span>
				<?php endif; ?>
			</<?php echo esc_attr( $wpmovielibrary_tag ); ?>>
			<?php if ( $original ) : ?>
			<p class="wpmovielibrary-card-original-title"><?php echo esc_html( $original ); ?></p>
			<?php endif; ?>
			<?php if ( $tagline ) : ?>
			<p class="wpmovielibrary-card-tagline"><?php echo esc_html( $tagline ); ?></p>
			<?php endif; ?>
			<?php if ( $rating ) : ?>
			<p class="wpmovielibrary-card-rating"><?php echo wp_kses_post( $rating ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<div class="wpmovielibrary-card-body">
		<?php if ( $meta ) : ?>
		<dl class="wpmovielibrary-card-meta">
			<?php foreach ( $meta as $wpmovielibrary_item ) : ?>
			<div class="wpmovielibrary-card-meta-item is-<?php echo esc_attr( $wpmovielibrary_item['key'] ); ?>">
				<dt><?php echo esc_html( $wpmovielibrary_item['label'] ); ?></dt>
				<dd><?php echo wp_kses_post( $wpmovielibrary_item['value'] ); ?></dd>
			</div>
			<?php endforeach; ?>
		</dl>
		<?php endif; ?>

		<?php if ( $details ) : ?>
		<ul class="wpmovielibrary-card-details">
			<?php foreach ( $details as $wpmovielibrary_item ) : ?>
			<li class="wpmovielibrary-card-detail is-<?php echo esc_attr( $wpmovielibrary_item['key'] ); ?>">
				<span class="wpmovielibrary-card-detail-label"><?php echo esc_html( $wpmovielibrary_item['label'] ); ?></span>
				<?php if ( $wpmovielibrary_item['url'] ) : ?>
				<a href="<?php echo esc_url( $wpmovielibrary_item['url'] ); ?>"><?php echo esc_html( $wpmovielibrary_item['value'] ); ?></a>
				<?php else : ?>
				<span><?php echo esc_html( $wpmovielibrary_item['value'] ); ?></span>
				<?php endif; ?>
			</li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>

		<?php if ( $overview ) : ?>
		<section class="wpmovielibrary-card-overview">
			<h<?php echo (int) min( 6, $heading + 1 ); ?> class="wpmovielibrary-card-section-title"><?php esc_html_e( 'Overview', 'wpmovielibrary' ); ?></h<?php echo (int) min( 6, $heading + 1 ); ?>>
			<?php echo wp_kses_post( $overview ); ?>
		</section>
		<?php endif; ?>

		<?php if ( $cast ) : ?>
		<section class="wpmovielibrary-card-cast">
			<h<?php echo (int) min( 6, $heading + 1 ); ?> class="wpmovielibrary-card-section-title"><?php esc_html_e( 'Actors', 'wpmovielibrary' ); ?></h<?php echo (int) min( 6, $heading + 1 ); ?>>
			<ul class="wpmovielibrary-card-cast-list">
				<?php foreach ( $cast as $wpmovielibrary_person ) : ?>
				<li>
					<?php if ( $wpmovielibrary_person['url'] ) : ?>
					<a class="wpmovielibrary-card-cast-name" href="<?php echo esc_url( $wpmovielibrary_person['url'] ); ?>"><?php echo esc_html( $wpmovielibrary_person['name'] ); ?></a>
					<?php else : ?>
					<span class="wpmovielibrary-card-cast-name"><?php echo esc_html( $wpmovielibrary_person['name'] ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $wpmovielibrary_person['character'] ) ) : ?>
					<span class="wpmovielibrary-card-cast-character"><?php echo esc_html( $wpmovielibrary_person['character'] ); ?></span>
					<?php endif; ?>
				</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $cast_total > count( $cast ) ) : ?>
			<p class="wpmovielibrary-card-cast-more">
				<?php
				/* translators: %s: number of other actors */
				echo esc_html( sprintf( _n( 'and %s other', 'and %s others', $cast_total - count( $cast ), 'wpmovielibrary' ), number_format_i18n( $cast_total - count( $cast ) ) ) );
				?>
			</p>
			<?php endif; ?>
		</section>
		<?php endif; ?>

		<?php if ( $more_images ) : ?>
		<section class="wpmovielibrary-card-images">
			<h<?php echo (int) min( 6, $heading + 1 ); ?> class="wpmovielibrary-card-section-title"><?php esc_html_e( 'Images', 'wpmovielibrary' ); ?></h<?php echo (int) min( 6, $heading + 1 ); ?>>
			<?php
			echo $gallery( $backdrops, 'backdrop', 'is-strip' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by Card::gallery().
			echo $gallery( $posters, 'poster', 'is-strip' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by Card::gallery().
			?>
		</section>
		<?php endif; ?>
	</div>
</article>
