<?php
/**
 * Labeled Genres Shortcode view Template
 * 
 * Showing a specific movie genres.
 * 
 * @since    1.2
 * 
 * @uses    $title
 * @uses    $genres
 */

defined( 'ABSPATH' ) || exit;
?>

	<div class="wpmoly shortcode block">
		<span class="wpmoly shortcode item genre title"><?php echo esc_html( $title ) ?></span>
		<span class="wpmoly shortcode item genre value"><?php echo wp_kses_post( $genres ) ?></span>
	</div>
