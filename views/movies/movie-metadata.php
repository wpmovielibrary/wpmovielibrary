<?php
/**
 * Movie Metadata view Template
 * 
 * Showing a movie's metadata.
 * 
 * @since    1.2
 * 
 * @uses    $items
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

	<div class="wpmoly block meta">
		<dl class="wpmoly movie">
<?php foreach ( $items as $item ) : ?>
			<dt class="wpmoly movie meta <?php echo esc_attr( $item['slug'] ) ?> title"><?php echo esc_html( $item['title'] ) ?></dt>
			<dd class="wpmoly movie meta <?php echo esc_attr( $item['slug'] ) ?> value"><?php echo wp_kses_post( $item['value'] ) ?></dd>

<?php endforeach; ?>
		</dl>
	</div>
