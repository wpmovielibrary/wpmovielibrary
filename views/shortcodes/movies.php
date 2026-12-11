<?php
/**
 * Movies Shortcode view Template
 * 
 * Showing a list of movies.
 * 
 * @since    1.2
 * 
 * @uses    $movies
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

	<div class="wpmoly shortcode block movies">
<?php foreach ( $movies as $movie ) : ?>
		<div class="wpmoly shortcode inline-block movie">
<?php if ( '' != $movie['poster'] ) : ?>
			<div class="wpmoly shortcode poster">
				<a href="<?php echo esc_url( $movie['url'] ); ?>"><?php echo $movie['poster']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core get_the_post_thumbnail() markup, attributes escaped by core ?></a>
			</div>
<?php endif; ?>

			<a class="wpmoly shortcode link" href="<?php echo esc_url( $movie['url'] ); ?>"><h4><?php echo wp_kses_post( $movie['title'] ); ?></h4></a>

			<div class="wpmoly shortcode meta">
<?php
	if ( ! is_null( $movie['meta'] ) ) :
		foreach ( $movie['meta'] as $slug => $meta ) :
?>
				<dt class="wpmoly shortcode meta <?php echo esc_attr( $slug ) ?> title"><?php echo esc_html( $meta['title'] ) ?></dt>
				<dd class="wpmoly shortcode meta <?php echo esc_attr( $slug ) ?> value"><?php echo wp_kses_post( $meta['value'] ) ?></dd>
<?php
		endforeach;
	endif;
?>
			</div>

			<div class="wpmoly shortcode details">
<?php
	if ( ! is_null( $movie['details'] ) )
			echo wp_kses_post( $movie['details'] );
?>
			</div>
		</div>

<?php endforeach; ?>
	</div>
