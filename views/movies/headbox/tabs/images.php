<?php
/**
 * Movie Headbox Images Tab Template view
 * 
 * Showing a movie's headbox images tab.
 * 
 * @since    2.0
 * 
 * @uses    $images
 */

defined( 'ABSPATH' ) || exit;
?>

				<div class="wpmoly headbox movie meta images">
<?php echo wp_kses_post( $images ) ?>
				</div>
