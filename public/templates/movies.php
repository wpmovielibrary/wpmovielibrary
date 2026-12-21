<?php
/**
 * Movie list template: [movies], [movie], [movie_grid], movies widget.
 *
 * @package WPMovieLibrary
 *
 * @var array[] $movies `id`, `title`, `url`, `poster` (HTML), `meta` (`key`,
 *                      `label`, `value` HTML), `details` (HTML strings).
 * @var string  $id         List id, if any.
 * @var string  $class      Extra list classes.
 * @var string  $item_class Extra item classes.
 * @var bool    $title      Show titles.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<ul<?php echo '' !== $id ? ' id="' . esc_attr( $id ) . '"' : ''; ?> class="wpmovielibrary-movies <?php echo esc_attr( $class ); ?>">
	<?php foreach ( $movies as $wpmovielibrary_movie ) : ?>
	<li class="<?php echo esc_attr( trim( 'wpmovielibrary-movie ' . $item_class ) ); ?>">
		<?php if ( $wpmovielibrary_movie['poster'] ) : ?>
		<a class="wpmovielibrary-movie-poster" href="<?php echo esc_url( $wpmovielibrary_movie['url'] ); ?>"<?php echo $title ? ' tabindex="-1" aria-hidden="true"' : ' aria-label="' . esc_attr( $wpmovielibrary_movie['title'] ) . '"'; ?>><?php echo $wpmovielibrary_movie['poster']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup (wp_get_attachment_image), kses would drop srcset, sizes, loading. ?></a>
		<?php endif; ?>
		<?php if ( $title || $wpmovielibrary_movie['meta'] || $wpmovielibrary_movie['details'] ) : ?>
		<div class="wpmovielibrary-movie-text">
			<?php if ( $title ) : ?>
			<a class="wpmovielibrary-movie-title" href="<?php echo esc_url( $wpmovielibrary_movie['url'] ); ?>"><?php echo esc_html( $wpmovielibrary_movie['title'] ); ?></a>
			<?php endif; ?>
			<?php if ( $wpmovielibrary_movie['meta'] ) : ?>
			<dl class="wpmovielibrary-movie-meta">
				<?php foreach ( $wpmovielibrary_movie['meta'] as $wpmovielibrary_item ) : ?>
				<dt><?php echo esc_html( $wpmovielibrary_item['label'] ); ?></dt>
				<dd class="is-<?php echo esc_attr( sanitize_html_class( $wpmovielibrary_item['key'] ) ); ?>"><?php echo wp_kses_post( $wpmovielibrary_item['value'] ); ?></dd>
				<?php endforeach; ?>
			</dl>
			<?php endif; ?>
			<?php if ( $wpmovielibrary_movie['details'] ) : ?>
			<p class="wpmovielibrary-movie-details"><?php echo wp_kses_post( implode( ' &middot; ', $wpmovielibrary_movie['details'] ) ); ?></p>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</li>
	<?php endforeach; ?>
</ul>
