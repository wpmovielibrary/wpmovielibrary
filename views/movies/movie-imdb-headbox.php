<?php
/**
 * Movie Metadata view Template
 * 
 * Showing a movie's head box, IMDb style.
 * 
 * @since    2.1.4
 * 
 * @uses    
 */

defined( 'ABSPATH' ) || exit;
?>

	<div id="movie-headbox-<?php echo intval( $id ) ?>" class="wpmoly block headbox imdb contained <?php echo esc_attr( $theme ) ?>">
		<div class="wpmoly headbox imdb movie">
			<div class="wpmoly headbox imdb movie poster">
<?php if ( ! empty( $poster ) ) : ?>
				<?php echo $poster; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core get_the_post_thumbnail() markup, attributes escaped by core ?>
<?php endif; ?>
			</div>
			<div class="wpmoly headbox imdb movie section ">
<?php if ( ! empty( $meta['title'] ) ) : ?>
				<h2 class="wpmoly headbox imdb movie meta title"><?php echo wp_kses_post( $meta['title'] ); ?><?php if ( ! empty( $meta['year'] ) ) : ?> <span class="wpmoly headbox imdb movie meta year">(<?php echo wp_kses_post( $meta['year'] ); ?>)</span><?php endif; ?></h2>
<?php endif; if ( ! empty( $meta['certification'] ) ) : ?>
				<span class="wpmoly headbox imdb movie meta certification"><?php echo wp_kses_post( $meta['certification'] ); ?></span>
<?php endif; if ( ! empty( $meta['_runtime'] ) ) : ?>
				<span class="wpmoly headbox imdb movie meta runtime"><?php echo esc_html( $meta['_runtime'] ); ?> min</span> - 
<?php endif; if ( ! empty( $meta['genres'] ) ) : ?>
				<span class="wpmoly headbox imdb movie meta genres"><?php echo wp_kses_post( $meta['genres'] ); ?></span> - 
<?php endif; if ( ! empty( $meta['release_date'] ) ) : ?>
				<span class="wpmoly headbox imdb movie meta release_date"><?php echo wp_kses_post( $meta['release_date'] ); ?></span>
<?php endif; ?>
				<hr />
<?php if ( ! empty( $details['rating_stars'] ) ) : ?>
				<span class="wpmoly headbox imdb movie rating starlined"><?php esc_html_e( 'Your rating:', 'wpmovielibrary' ); ?> <?php echo wp_kses_post( $details['rating_stars'] ); ?></span>
				<hr />
<?php endif; if ( ! empty( $meta['overview'] ) ) : ?>
				<p><?php echo wp_kses_post( $meta['overview'] ); ?></p>
<?php endif; if ( ! empty( $meta['director'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta director">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Director:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['director'] ); ?></span>
				</div>
<?php endif; if ( ! empty( $meta['writer'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta writer">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Writers:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['writer'] ); ?></span>
				</div>
<?php endif; if ( ! empty( $meta['cast'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta cast">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Stars:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['cast'] ); ?></span>
				</div>
			</div>
<?php if ( ! empty( $images ) ) : ?>
			<div class="wpmoly headbox imdb movie section images">
				<h3 class="wpmoly headbox imdb movie meta sub-title"><?php esc_html_e( 'Photos', 'wpmovielibrary' ); ?></h3>
				<?php echo wp_kses_post( $images ); ?>
			</div>
<?php endif; ?>
			<div class="wpmoly headbox imdb movie section storyline">
				<h3 class="wpmoly headbox imdb movie meta sub-title"><?php esc_html_e( 'Storyline', 'wpmovielibrary' ); ?></h3>
<?php endif; if ( ! empty( $meta['overview'] ) ) : ?>
				<p class="wpmoly headbox imdb movie meta overview"><?php echo wp_kses_post( $meta['overview'] ); ?></p>
				<hr />
<?php endif; if ( ! empty( $meta['collections'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta collections">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Collections:', 'wpmovielibrary' ); ?></span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['collections'] ); ?></span>
				</div>
				<hr />
<?php endif; if ( ! empty( $meta['tagline'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta tagline">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Tagline:', 'wpmovielibrary' ); ?></span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['tagline'] ); ?></span>
				</div>
				<hr />
<?php endif; if ( ! empty( $meta['genres'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta genres">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Genres:', 'wpmovielibrary' ); ?></span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['genres'] ); ?></span>
				</div>
<?php endif; ?>
			</div>
			<div class="wpmoly headbox imdb movie section production-details">
				<h3 class="wpmoly headbox imdb movie meta sub-title"><?php esc_html_e( 'Details', 'wpmovielibrary' ); ?></h3>
<?php if ( ! empty( $meta['homepage'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta homepage">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Official Website:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['homepage'] ); ?></span>
				</div>
<?php endif; if ( ! empty( $meta['production_countries'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta production_countries">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Country:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['production_countries'] ); ?></span>
				</div>
<?php endif; if ( ! empty( $meta['spoken_languages'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta spoken_languages">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Language:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['spoken_languages'] ); ?></span>
				</div>
<?php endif; if ( ! empty( $meta['release_date'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta release_date">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Release Date:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['release_date'] ); ?></span>
				</div>
<?php endif; ?>
			</div>
			<div class="wpmoly headbox imdb movie section box-office">
				<h3 class="wpmoly headbox imdb movie meta sub-title"><?php esc_html_e( 'Box Office', 'wpmovielibrary' ); ?></h3>
<?php if ( ! empty( $meta['budget'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta budget">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Budget:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['budget'] ); ?></span>
				</div>
<?php endif; if ( ! empty( $meta['revenue'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta revenue">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Revenue:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['revenue'] ); ?></span>
				</div>
<?php endif; ?>
			</div>
			<div class="wpmoly headbox imdb movie section companies">
				<h3 class="wpmoly headbox imdb movie meta sub-title"><?php esc_html_e( 'Company Credits', 'wpmovielibrary' ); ?></h3>
<?php if ( ! empty( $meta['production_companies'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta production_companies">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Production Companies:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['production_companies'] ); ?></span>
				</div>
<?php endif; ?>
			</div>
			<div class="wpmoly headbox imdb movie section tech-specs">
				<h3 class="wpmoly headbox imdb movie meta sub-title"><?php esc_html_e( 'Technical Specs', 'wpmovielibrary' ); ?></h3>
<?php if ( ! empty( $meta['runtime'] ) ) : ?>
				<div class="wpmoly headbox imdb movie meta runtime">
					<span class="wpmoly headbox imdb movie meta label"><?php esc_html_e( 'Runtime:', 'wpmovielibrary' ); ?>&nbsp;</span>
					<span class="wpmoly headbox imdb movie meta value"><?php echo wp_kses_post( $meta['runtime'] ); ?></span>
				</div>
<?php endif; ?>
			</div>
		</div>
		<div style="clear:both"></div>
	</div>
