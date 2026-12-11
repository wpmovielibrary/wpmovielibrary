<?php
/**
 * Metadata Shortcode view Template
 * 
 * Showing a specific movie metadata.
 * 
 * @since    1.2
 * 
 * @uses    $movies
 */

defined( 'ABSPATH' ) || exit;
?>

	<span class="wpmoly shortcode item meta <?php echo esc_attr( $key ) ?> value"><?php echo wp_kses_post( $meta ) ?></span>
