<?php
/**
 * Movie Headbox Overview Tab Template view
 * 
 * Showing a movie's headbox overview tab.
 * 
 * @since    2.0
 * 
 * @uses    $overview
 */

defined( 'ABSPATH' ) || exit;
?>

				<p><span class="hide-if-no-js wpmolicon icon-overview"></span> <?php echo wp_kses_post( $overview ) ?></p>