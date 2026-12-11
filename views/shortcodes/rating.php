<?php
/**
 * Detail (rating) Shortcode view Template
 * 
 * Showing a specific movie rating.
 * 
 * @since    1.2
 * 
 * @uses    $style
 */

defined( 'ABSPATH' ) || exit;
?>

	<div class="wpmoly detail rating"><?php echo wp_kses_post( $data ) ?></div>
