<?php
/**
 * General Template for items dropdown lists
 * 
 * @since    1.2
 * 
 * @uses    $items array of movies
 * @uses    $style container classes
 * @uses    $description Widget's description
 * @uses    $default_option Select default option
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>
	<div class="<?php echo esc_attr( $style ) ?>">

<?php if ( '' != $description ) : ?>
		<div class="<?php echo esc_attr( $style ) ?> description"><?php echo esc_html( $description ) ?></div>
<?php endif; ?>

		<select class="<?php echo esc_attr( $style ) ?> list">
			<option value=""><?php echo esc_html( $default_option ) ?></option>
<?php foreach ( $items as $item ) : ?>
			<option value="<?php echo esc_url( $item['link'] ) ?>"><?php echo esc_html( $item['title'] ) ?></option>

<?php endforeach; ?>
		</select>

	</div>