<?php
/**
 * General Template for Movies lists width thumbnails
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

<?php foreach ( $items as $item ) : ?>
		<a href="<?php echo esc_url( $item['link'] ) ?>" title="<?php echo esc_attr( $item['attr_title'] ) ?>">
			<figure class="<?php echo esc_attr( $style ) ?> movie">
				<?php echo get_the_post_thumbnail( $item['ID'], 'thumbnail', array( 'class' => $style . ' movie poster' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-built img tag, attributes escaped by wp_get_attachment_image() ?>
			</figure>
		</a>

<?php endforeach; ?>
	</div>