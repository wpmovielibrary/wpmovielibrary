<?php
/**
 * Movie Images Shortcode view Template
 * 
 * Showing a movie's images.
 * 
 * @since    1.2
 * 
 * @uses    $size
 * @uses    $movie_id
 * @uses    $images
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

	<ul class="wpmoly shortcode <?php echo esc_attr( $size ) ?> images list">

<?php foreach ( $images as $image ) : ?>
		<li class="wpmoly shortcode imported <?php echo esc_attr( $size ) ?> image">
			<a class="wpmoly shortcode imported <?php echo esc_attr( $size ) ?> image link" href="<?php echo esc_url( $image['full'][0] ); ?>">
				<img src="<?php echo esc_url( $image['thumbnail'][0] ); ?>" width="<?php echo intval( $image['thumbnail'][1] ); ?>" height="<?php echo intval( $image['thumbnail'][2] ); ?>" alt="" />
			</a>
		</li>

<?php endforeach; ?>
	</ul>
