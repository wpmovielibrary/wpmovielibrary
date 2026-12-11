<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

<?php if ( ! $offset ) : ?>
							<div class="main">
<?php
endif;

if ( ! empty( $movies ) ) :
	foreach ( $movies as $movie ) :
?>
								<div id="movie-<?php echo intval( $movie->ID ) ?>" class="<?php echo esc_attr( $class ) ?>">
									<a href="<?php echo esc_url( get_edit_post_link( $movie->ID ) ) ?>" data-movie-permalink="<?php echo esc_url( get_permalink( $movie->ID ) ) ?>" data-movie-meta="<?php echo htmlspecialchars( $movie->meta ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with htmlspecialchars() for the double-quoted attribute; esc_attr() would stop double-encoding entities read back by JS. ?>" data-movie-rating="<?php echo esc_attr( $movie->rating ) ?>" data-movie-poster="<?php echo esc_url( $movie->poster ) ?>" data-movie-backdrop="<?php echo esc_url( $movie->backdrop ) ?>">
										<?php echo get_the_post_thumbnail( $movie->ID, 'medium' ) ?>
									</a>
									<span class="movie-year<?php if ( '0' == $settings['show_year'] ) echo ' hide-if-js hide-if-no-js'; ?>"><?php echo wp_kses_post( $movie->year ) ?></span>
									<span class="movie-rating<?php if ( '0' == $settings['show_rating'] ) echo ' hide-if-js hide-if-no-js'; ?>"><?php echo wp_kses_post( $movie->_rating ) ?></span>
									<div  class="movie-quickedit<?php if ( '0' == $settings['show_quickedit'] ) echo ' hide-if-js hide-if-no-js'; ?>">
										<a href="<?php echo esc_url( get_edit_post_link( $movie->ID ) ) ?>" title="<?php esc_attr_e( 'Edit', 'wpmovielibrary' ) ?>"><span class="wpmolicon icon-edit-page"></span></a>
										<a href="<?php echo esc_url( get_delete_post_link( $movie->ID ) ) ?>" title="<?php esc_attr_e( 'Delete', 'wpmovielibrary' ) ?>"><span class="wpmolicon icon-trash"></span></a>
										<a href="<?php echo esc_url( get_permalink( $movie->ID ) ) ?>" title="<?php esc_attr_e( 'View', 'wpmovielibrary' ) ?>"><span class="wpmolicon icon-movie"></span></a>
									</div>
								</div>
<?php
	endforeach;
elseif ( ! defined( 'DOING_AJAX' ) || true !== DOING_AJAX ) :
?>
								<em><?php esc_html_e( 'No movies found', 'wpmovielibrary' ); ?></em>
								<p style="text-align:center"><a href="<?php echo esc_url( admin_url( 'post-new.php?post_status=publish&post_type=movie' ) ) ?>"><span class="wpmolicon icon-plus"></span> <?php esc_html_e( 'Add a movie!', 'wpmovielibrary' ) ?></a></p>
<?php
endif;

if ( ! $offset ) : ?>
							</div>
<?php
endif;

if ( ! defined( 'DOING_AJAX' ) || true !== DOING_AJAX ) : ?>
							<div style="text-align:center">
								<a href="#" id="most_rated_movies_load_more" class="button button-default hide-if-no-js<?php if ( '0' == $settings['show_more'] ) echo ' hide-if-js'; ?>">
									<span class="wpmolicon icon-plus"></span> <span><?php esc_html_e( 'Load more', 'wpmovielibrary' ) ?></span>
								</a>
							</div>
<?php
endif;
