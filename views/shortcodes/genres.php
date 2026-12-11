<?php
/**
 * Genres Shortcode view Template
 * 
 * Showing a specific movie genres.
 * 
 * @since    1.2
 * 
 * @uses    $genres
 */

defined( 'ABSPATH' ) || exit;
?>

	<span class="wpmoly shortcode item genre value"><?php echo wp_kses_post( $genres ) ?></span>
