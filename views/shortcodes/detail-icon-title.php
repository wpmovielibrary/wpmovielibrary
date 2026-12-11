<?php
/**
 * Iconed Detail Shortcode view Template
 * 
 * Showing a specific movie detail with icon.
 * 
 * @since    1.2
 * 
 * @uses    $detail
 * @uses    $data
 */

defined( 'ABSPATH' ) || exit;
?>

	<div class="wpmoly shortcode item detail icon <?php echo esc_attr( $detail ) ?>"><span class="wpmolicon icon-<?php echo esc_attr( $data ) ?>"></span>&nbsp; <?php echo esc_html( $title ) ?></div>
