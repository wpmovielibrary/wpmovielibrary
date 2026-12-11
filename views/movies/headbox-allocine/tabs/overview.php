<?php
/**
 * Movie Headbox Overview Tab Template view
 * 
 * Showing a movie's headbox overview tab, Allociné style.
 * 
 * @since    2.1.4
 * 
 * @uses    $overview
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

					<div class="wpmoly headbox allocine movie poster">
<?php if ( ! empty( $poster ) ) : ?>
						<?php echo $poster; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core get_the_post_thumbnail() markup, attributes escaped by core ?>

<?php endif; ?>
					</div>
					<div class="wpmoly headbox allocine movie section main">
<?php if ( ! empty( $meta['release_date'] ) ) : ?>
						<div class="wpmoly headbox allocine movie meta release_date">
							<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Release Date', 'wpmovielibrary' ); ?>&nbsp;</span>
							<span class="wpmoly headbox allocine movie meta value"><strong><?php echo wp_kses_post( $meta['release_date'] ); ?></strong></span>
<?php if ( ! empty( $meta['runtime'] ) && '&mdash;' != $meta['runtime'] ) : ?>
							<span class="wpmoly headbox allocine movie meta value">(<?php echo wp_kses_post( $meta['runtime'] ); ?>)</span>
<?php endif; ?>
						</div>
<?php endif; ?>
						<div class="wpmoly headbox allocine movie meta director">
							<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Directed by', 'wpmovielibrary' ); ?>&nbsp;</span>
							<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['director'] ); ?></span>
						</div>
						<div class="wpmoly headbox allocine movie meta cast">
							<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Starring', 'wpmovielibrary' ); ?>&nbsp;</span>
							<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['cast'] ); ?></span>
						</div>
						<div class="wpmoly headbox allocine movie meta writer">
							<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Writer', 'wpmovielibrary' ); ?>&nbsp;</span>
							<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['writer'] ); ?></span>
						</div>
						<div class="wpmoly headbox allocine movie meta composer">
							<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Composer', 'wpmovielibrary' ); ?>&nbsp;</span>
							<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['composer'] ); ?></span>
						</div>
						<div class="wpmoly headbox allocine movie meta genres">
							<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Genres', 'wpmovielibrary' ); ?>&nbsp;</span>
							<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['genres'] ); ?></span>
						</div>
						<div class="wpmoly headbox allocine movie meta production_countries">
							<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Country', 'wpmovielibrary' ); ?>&nbsp;</span>
							<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['production_countries'] ); ?></span>
						</div>
						<div class="wpmoly headbox allocine movie meta rating">
							<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Rating', 'wpmovielibrary' ); ?>&nbsp;</span>
							<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $rating ); ?></span>
						</div>
					</div>
					<div id="movie-headbox-<?php echo intval( $id ) ?>-details" class="wpmoly headbox allocine movie section details">
						<h3 class="wpmoly headbox allocine movie meta sub-title"><?php esc_html_e( 'Synopsis and Details', 'wpmovielibrary' ); ?></h3>
						<p><?php echo wp_kses_post( $meta['overview'] ); ?></p>
						<div class="wpmoly headbox allocine movie subsection">
							<ul>
								<li>
									<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Year of production', 'wpmovielibrary' ); ?>&nbsp;</span>
									<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['year'] ); ?></span>
								</li>
								<li>
									<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Release Date', 'wpmovielibrary' ); ?>&nbsp;</span>
									<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['release_date'] ); ?></span>
								</li>
								<li>
									<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Local Release Date', 'wpmovielibrary' ); ?>&nbsp;</span>
									<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['local_release_date'] ); ?></span>
								</li>
							</ul>
						</div>
						<div class="wpmoly headbox allocine movie subsection">
							<ul>
								<li>
									<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Revenue', 'wpmovielibrary' ); ?>&nbsp;</span>
									<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['revenue'] ); ?></span>
								</li>
								<li>
									<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Budget', 'wpmovielibrary' ); ?>&nbsp;</span>
									<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['budget'] ); ?></span>
								</li>
								<li>
									<span class="wpmoly headbox allocine movie meta label"><?php esc_html_e( 'Language', 'wpmovielibrary' ); ?>&nbsp;</span>
									<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['spoken_languages'] ); ?></span>
								</li>
							</ul>
						</div>
						<div style="clear:both"></div>
						<div class="wpmoly headbox allocine movie meta more"><a href="#" title="More Details" onclick="wpmoly_headbox.toggle( 'details', <?php echo intval( $id ) ?> ); return false;"><span class="wpmolicon icon-plus"></span></a></div>
					</div>
					<hr />
					<div id="movie-headbox-<?php echo intval( $id ) ?>-casting" class="wpmoly headbox allocine movie section cast">
						<h3 class="wpmoly headbox allocine movie meta sub-title"><?php esc_html_e( 'Casting', 'wpmovielibrary' ); ?></h3>
						<div class="wpmoly headbox allocine movie meta casting">
<?php
foreach ( $casting as $actor ) :
	if ( '&mdash;' != $meta['runtime'] ) :
?>
							<div class="wpmoly headbox allocine movie meta actor">
								<div class="wpmoly headbox allocine movie meta photo"><span class="wpmolicon icon-camera"></span></div>
								<div class="wpmoly headbox allocine movie meta name"><?php echo wp_kses_post( $actor ) ?></div>
							</div>

<?php
	endif;
endforeach;
?>
						</div>
						<div class="wpmoly headbox allocine movie meta more"><a href="#" title="Full Casting" onclick="wpmoly_headbox.toggle( 'casting', <?php echo intval( $id ) ?> ); return false;"><span class="wpmolicon icon-plus"></span></a></div>
					</div>
					<hr />
					<div id="movie-headbox-<?php echo intval( $id ) ?>-photos" class="wpmoly headbox allocine movie section images">
						<h3 class="wpmoly headbox allocine movie meta sub-title"><?php esc_html_e( 'Photos', 'wpmovielibrary' ); ?></h3>
<?php echo wp_kses_post( $images ); ?>

						<div class="wpmoly headbox allocine movie meta more"><a href="#" title="More Images" onclick="wpmoly_headbox.toggle( 'photos', <?php echo intval( $id ) ?> ); return false;"><span class="wpmolicon icon-plus"></span></a></div>
					</div>
 