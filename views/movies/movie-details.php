<?php
/**
 * Movie Details view Template
 * 
 * Showing a movie's details.
 * 
 * @since    1.2
 * 
 * @uses    $items
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

	<div class="wpmoly block details">
<?php foreach ( $items as $item ) : ?>
		<?php echo wp_kses_post( $item ) ?>

<?php endforeach; ?>
	</div>
