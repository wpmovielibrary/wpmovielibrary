<?php defined( 'ABSPATH' ) || exit; ?>
 <?php
/**
 * Taxonomies Archive Template
 * 
 * @since    1.2
 * 
 * @uses    $taxonomy
 * @uses    $links
 */

?>

	<ul class="wpmoly archives taxonomy list <?php echo esc_attr( $taxonomy ); ?>">
<?php foreach ( $links as $link ) : ?>

		<li class="wpmoly archives taxonomy list item"><a class="wpmoly archives taxonomy list item link" href="<?php echo esc_url( $link['url'] ); ?>" title="<?php echo esc_attr( $link['attr_title'] ); ?>"><span class="wpmoly archives taxonomy list item link title"><?php echo esc_html( $link['title'] ); ?></span> <span class="wpmoly archives taxonomy list item link count">(<?php echo esc_html( $link['count'] ); ?>)</span></a></li>
<?php endforeach; ?>

	</ul>