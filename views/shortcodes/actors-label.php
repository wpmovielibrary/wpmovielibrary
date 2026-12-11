<?php
/**
 * Labeled Actors Shortcode view Template
 * 
 * Showing a specific movie actors.
 * 
 * @since    1.2
 * 
 * @uses    $movies
 */

defined( 'ABSPATH' ) || exit;
?>

	<div class="wpmoly shortcode block">
		<span class="wpmoly shortcode item actor title"><?php echo esc_html( $title ) ?></span>
		<span class="wpmoly shortcode item actor value"><?php echo wp_kses_post( $actors ) ?></span>
	</div>
