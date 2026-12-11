<?php
/**
 * Detail Shortcode view Template
 * 
 * Showing a specific movie detail.
 * 
 * @since    1.2
 * 
 * @uses    $detail
 * @uses    $data
 * @uses    $title
 */

defined( 'ABSPATH' ) || exit;
?>

	<div class="wpmoly shortcode block <?php echo esc_attr( $detail ) ?> <?php echo esc_attr( $data ) ?> label"><span class="wpmoly shortcode item detail title"><?php echo esc_html( $title ) ?></span></div>
