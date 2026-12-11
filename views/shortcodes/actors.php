<?php
/**
 * Actors Shortcode view Template
 * 
 * Showing a specific movie actors.
 * 
 * @since    1.2
 * 
 * @uses    $movies
 */

defined( 'ABSPATH' ) || exit;
?>

	<span class="wpmoly shortcode item actor value"><?php echo wp_kses_post( $actors ) ?></span>
