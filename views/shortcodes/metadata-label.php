<?php
/**
 * Labeled Metadata Shortcode view Template
 * 
 * Showing a specific movie metadata.
 * 
 * @since    1.2
 * 
 * @uses    $movies
 */

defined( 'ABSPATH' ) || exit;
?>

	<div class="wpmoly shortcode block">
		<span class="wpmoly shortcode item meta <?php echo esc_attr( $key ) ?> title"><?php echo esc_html( $title ) ?></span>
		<span class="wpmoly shortcode item meta <?php echo esc_attr( $key ) ?> value"><?php echo wp_kses_post( $meta ) ?></span>
	</div>
