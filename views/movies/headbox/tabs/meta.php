<?php
/**
 * Movie Headbox Meta Tab Template view
 * 
 * Showing a movie's headbox meta tab.
 * 
 * @since    2.0
 * 
 * @uses    $meta
 */

defined( 'ABSPATH' ) || exit;
?>

				<div class="wpmoly headbox movie meta fields">
<?php foreach ( $meta as $m ) : ?>
					<div class="wpmoly headbox movie meta field">
						<span class="wpmoly headbox movie meta field title"><span class="wpmolicon icon-<?php echo esc_attr( $m['slug'] ) ?>"></span> <?php echo esc_html( $m['title'] ) ?></span>
						<span class="wpmoly headbox movie meta field value"><?php echo wp_kses_post( $m['value'] ) ?></span>
					</div>

<?php endforeach; ?>
				</div>
