<?php
/**
 * General Template for Items lists
 * 
 * Display a list of items links
 * 
 * @since    1.2
 * 
 * @uses    $items array of movies
 * @uses    $style container classes
 * @uses    $description Widget's description
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>
	<div class="<?php echo esc_attr( $style ) ?>">

<?php if ( '' != $description ) : ?>
		<div class="<?php echo esc_attr( $style ) ?> description"><?php echo esc_html( $description ) ?></div>
<?php endif; ?>

		<ul class="<?php echo esc_attr( $style ) ?> list">
<?php foreach ( $items as $item ) : ?>
			<li class="<?php echo esc_attr( $style ) ?> list item"><a href="<?php echo esc_url( $item['link'] ) ?>" title="<?php echo esc_attr( $item['attr_title'] ) ?>"><?php echo wp_kses_post( $item['title'] ) ?></a></li>

<?php endforeach; ?>
		</ul>

	</div>