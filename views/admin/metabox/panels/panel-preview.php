<?php defined( 'ABSPATH' ) || exit; ?>

<?php if ( $empty ) : ?>
					<div id="wpmoly-movie-preview-message" class="wpmoly-movie-preview-message">
						<p><em><?php esc_html_e( 'Nothing to preview yet!', 'wpmovielibrary' ) ?></em></p>
					</div>
<?php endif; ?>

					<div id="wpmoly-movie-preview" class="wpmoly-movie-preview<?php if ( $empty ) echo ' empty' ?>">
						<div id="wpmoly-movie-preview-poster" class="wpmoly-movie-preview-poster">
							<?php echo $thumbnail // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_post_thumbnail() markup, escaped by core. ?>
						</div>
						<span id="wpmoly-movie-preview-rating"><?php echo wp_kses_post( $rating ) ?></span>
						<h3 id="wpmoly-movie-preview-title"><?php echo wp_kses_post( $preview['title'] ) ?></h3>
						<h5 id="wpmoly-movie-preview-original_title"><?php echo wp_kses_post( $preview['original_title'] ) ?></h5>
						<p>
							<span class="wpmolicon icon-runtime"></span>&nbsp; <span id="wpmoly-movie-preview-runtime"><?php echo wp_kses_post( $preview['runtime'] ) ?></span> 
							<span class="wpmolicon icon-tag"></span>&nbsp; <span id="wpmoly-movie-preview-genres"><?php echo wp_kses_post( $preview['genres'] ) ?></span> 
							<span class="wpmolicon icon-date"></span>&nbsp; <span id="wpmoly-movie-preview-release_date"><?php echo wp_kses_post( $preview['release_date'] ) ?></span>
						</p>
						<p id="wpmoly-movie-preview-overview">
							<span class="wpmolicon icon-overview"></span>&nbsp; <?php echo wp_kses_post( apply_filters( 'wpmoly_format_movie_overview', $preview['overview'] ) ) ?>
						</p>
						<p>
							<span class="wpmolicon icon-director"></span>&nbsp; <?php esc_html_e( 'Directed by:', 'wpmovielibrary' ) ?>&nbsp; <span id="wpmoly-movie-preview-director"><?php echo wp_kses_post( $preview['director'] ) ?></span><br />
							<span class="wpmolicon icon-actor"></span>&nbsp; <?php esc_html_e( 'Starring:', 'wpmovielibrary' ) ?>&nbsp; <span id="wpmoly-movie-preview-cast"><?php echo wp_kses_post( $preview['cast'] ) ?></span>
						</p>
						<div style="clear:both"></div>
					</div>

