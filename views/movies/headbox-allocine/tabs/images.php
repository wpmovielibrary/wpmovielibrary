<?php
/**
 * Movie Headbox Images Tab Template view
 * 
 * Showing a movie's headbox images tab, Allociné style.
 * 
 * @since    2.1.4
 * 
 * @uses    $posters
 * @uses    $images
 */

defined( 'ABSPATH' ) || exit;
?>

					<div id="movie-headbox-<?php echo intval( $id ) ?>-posters" class="wpmoly headbox allocine movie section images">
						<h3 class="wpmoly headbox allocine movie meta sub-title"><?php esc_html_e( 'Posters', 'wpmovielibrary' ); ?></h3>
<?php echo wp_kses_post( $posters ); ?>

					</div>
					<hr />
					<div id="movie-headbox-<?php echo intval( $id ) ?>-images" class="wpmoly headbox allocine movie section images">
						<h3 class="wpmoly headbox allocine movie meta sub-title"><?php esc_html_e( 'Movie Pictures', 'wpmovielibrary' ); ?></h3>
<?php echo wp_kses_post( $images ); ?>

					</div>
