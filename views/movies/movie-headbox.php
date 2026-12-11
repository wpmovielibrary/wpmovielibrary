<?php
/**
 * Movie Metadata view Template
 * 
 * Showing a movie's head box.
 * 
 * @since    2.0
 * 
 * @uses    $items
 */

defined( 'ABSPATH' ) || exit;
?>

	<div id="movie-headbox-<?php echo intval( $id ) ?>" class="wpmoly block headbox contained <?php echo esc_attr( $theme ) ?>" style="background-image:url(<?php echo esc_url( $headbox['poster'] ) ?>);">
		<div class="wpmoly headbox movie poster">
			<div class="wpmoly headbox movie details-3"><?php echo wp_kses_post( $headbox['details_3'] ) ?></div>
			<h3 class="wpmoly headbox movie title"><a class="wpmoly headbox movie link" href="<?php the_permalink(); ?>"><?php echo wp_kses_post( $headbox['title'] ) ?></a></h3>
			<h4 class="wpmoly headbox movie subtitle"><?php echo wp_kses_post( $headbox['subtitle'] ) ?></h4>
			<div class="wpmoly headbox movie details-1"><?php echo wp_kses_post( $headbox['details_1'] ) ?></div>
			<div class="wpmoly headbox movie details-2"><?php echo wp_kses_post( $headbox['details_2'] ) ?></div>
<?php echo $menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup rendered by an escaped plugin template
?>
		</div>
<?php echo $tabs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup rendered by an escaped plugin template
?>
	</div>
