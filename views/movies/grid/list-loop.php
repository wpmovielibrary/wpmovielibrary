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

				<div id="wpmoly-movie-grid" class="wpmoly movies list<?php echo esc_attr( $theme ); ?>">

<?php
global $post;
if ( ! empty( $movies ) ) :
	foreach ( $movies as $letter => $block ) :
?>
					<h5><?php echo esc_html( $letter ) ?></h5>
					<ul id="wpmoly-movie-list-<?php echo esc_attr( $letter ) ?>">
<?php
		foreach ( $block as $movie ) :
?>
						<li id="wpmoly-movie-<?php echo intval( $movie['id'] ); ?>" class="wpmoly movie">
							<a class="wpmoly list movie link" href="<?php echo esc_url( $movie['url'] ); ?>"><?php echo wp_kses_post( $movie['title'] ); ?></a>
						</li>

<?php
		endforeach;
?>
					</ul>
<?php
	endforeach;
else :
?>
					<h5><?php esc_html_e( 'This is somewhat embarrassing, isn&rsquo;t it?', 'wpmovielibrary' ); ?></h5>
					<p><?php esc_html_e( 'We could&rsquo;t find any movie matching your criteria.', 'wpmovielibrary' ); ?></p>
<?php endif; ?>

				</div>
