<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
if ( ! is_null( $debug ) ) : ?>
				<div>
					<strong>$main_args:</strong><br />
					<pre><?php echo esc_html( print_r( $debug['main_args'], true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- plugin debug mode, admins only ?></pre>
					<strong>$permalinks_args:</strong><br />
					<pre><?php echo esc_html( print_r( $debug['permalinks_args'], true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- plugin debug mode, admins only ?></pre>
				</div>
<?php endif; ?>

				<div id="wpmoly-movie-grid" class="wpmoly movies archives<?php echo esc_attr( $theme ); ?>">

<?php
global $post;

$headbox_enable = wpmoly_o( 'headbox-enable' );

if ( ! empty( $movies ) ) :
	foreach ( $movies as $post ) :
		setup_postdata( $post );

		if ( '1' == $headbox_enable ) {
			echo WPMOLY_Movies::movie_content(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup rendered by an escaped plugin template
		} else {
?>
					<div id="post-<?php the_ID(); ?>" class="wpmoly movies archives movie">
						<h2><?php the_title(); ?></h2>
<?php
						echo WPMOLY_Movies::movie_vintage_content(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup rendered by an escaped plugin template
?>
					</div>
<?php
		}

	endforeach;
	wp_reset_postdata();
else :
?>
					<h5><?php esc_html_e( 'This is somewhat embarrassing, isn&rsquo;t it?', 'wpmovielibrary' ); ?></h5>
					<p><?php esc_html_e( 'We could&rsquo;t find any movie matching your criteria.', 'wpmovielibrary' ); ?></p>
<?php endif; ?>

				</div>
