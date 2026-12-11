<?php
/**
 * Movie Headbox Details Tab Template view
 * 
 * Showing a movie's headbox details tab.
 * 
 * @since    2.0
 * 
 * @uses    $details
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

				<div class="wpmoly headbox movie details fields">
<?php foreach ( $details as $detail ) : ?>
					<div class="wpmoly headbox movie details field">
						<span class="wpmoly headbox movie details field title"><span class="wpmolicon icon-<?php echo esc_attr( $detail['slug'] ) ?>"></span> <?php echo esc_html( $detail['title'] ) ?></span>
						<span class="wpmoly headbox movie details field value">
<?php foreach ( $detail['value'] as $value ) : ?>
							<span><?php echo wp_kses_post( $value ) ?></span><br />

<?php endforeach; ?>
						</span>
					</div>

<?php endforeach; ?>
				</div>
