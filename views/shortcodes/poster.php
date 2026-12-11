<?php
/**
 * Movie Poster Shortcode view Template
 * 
 * Showing a movie's poster.
 * 
 * @since    1.2
 * 
 * @uses    $size
 * @uses    $movie_id
 * @uses    $poster
 */

defined( 'ABSPATH' ) || exit;
?>

	<div class="wpmoly shortcode block <?php echo esc_attr( $size ) ?> poster">
		<a class="wpmoly shortcode block <?php echo esc_attr( $size ) ?> poster link" href="<?php echo esc_url( $poster['full'][0] ) ?>">
			<img src="<?php echo esc_url( $poster['thumbnail'][0] ) ?>" width="<?php echo intval( $poster['thumbnail'][1] ) ?>" height="<?php echo intval( $poster['thumbnail'][2] ) ?>" alt="" />
		</a>
	</div>
