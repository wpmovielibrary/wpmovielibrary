<?php defined( 'ABSPATH' ) || exit; ?>
 <?php
/**
 * Taxonomies Archive Pagination Template
 * 
 * @since    1.2
 * 
 * @uses    $links
 */

?>

	<ul class="wpmoly page-numbers">
<?php
foreach ( $links as $link ) : 
	if ( is_null( $link['url'] ) ) :
?>

		<li><span class="<?php echo esc_attr( $link['class'] ); ?>"><?php echo esc_html( $link['title'] ); ?></span></li>
<?php
	else :
?>

		<li><a href="<?php echo esc_url( $link['url'] ); ?>" class="<?php echo esc_attr( $link['class'] ); ?>"><?php echo esc_html( $link['title'] ); ?></a></li>
<?php
	endif;
endforeach;
?>

	</ul>
