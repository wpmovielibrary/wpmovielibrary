<?php
/**
 * Statistics Default Template
 * 
 * @since    1.2
 * 
 * @uses    $content array of movies
 * @uses    $style container classes
 * @uses    $description Widget's description
 */

defined( 'ABSPATH' ) || exit;
?>
	<div class="<?php echo esc_attr( $style ) ?>">

<?php if ( '' != $description ) : ?>
		<div class="<?php echo esc_attr( $style ) ?> description"><?php echo esc_html( $description ) ?></div>
<?php endif; ?>

		<?php echo wp_kses_post( $content ) ?>

	</div>
