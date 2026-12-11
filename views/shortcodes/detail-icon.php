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

	<div class="wpmoly shortcode item detail <?php echo esc_attr( $detail ) ?>"><span title="<?php echo esc_attr( $title ) ?>" class="wpmolicon icon-<?php echo esc_attr( $data ) ?>"></span></div>
