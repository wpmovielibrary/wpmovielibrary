<?php
/**
 * Movie Metadata view Template
 * 
 * Showing a movie's head box, Allociné style.
 * 
 * @since    2.1.4
 * 
 * @uses    $id
 * @uses    $theme
 * @uses    $title
 * @uses    $menu
 * @uses    $tabs
 */

defined( 'ABSPATH' ) || exit;
?>

	<div id="movie-headbox-<?php echo intval( $id ) ?>" class="wpmoly block headbox allocine contained <?php echo esc_attr( $theme ) ?>">
		<div class="wpmoly headbox allocine movie">
			<div class="wpmoly headbox allocine movie section title">
<?php if ( ! empty( $title ) ) : ?>
				<h2 class="wpmoly headbox allocine movie meta title"><?php echo wp_kses_post( $title ); ?></h2>
<?php endif; ?>
			</div>
<?php echo $menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup rendered by an escaped plugin template ?>

<?php echo $tabs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup rendered by an escaped plugin template ?>

		</div>
		<div style="clear:both"></div>
	</div>
