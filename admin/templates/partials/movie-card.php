<?php
/**
 * Dashboard movie card: poster linking to the movie editor, with its rating.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var int  $movie_id    Movie post ID.
 * @var bool $show_rating Whether to show the personal rating.
 */

use WPMovieLibrary\Registrars\Post_Meta;

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$movie_id    = (int) ( $movie_id ?? 0 );
$show_rating = (bool) ( $show_rating ?? false );
$title       = get_post_meta( $movie_id, Post_Meta::key( 'title' ), true ) ?: get_the_title( $movie_id );
$poster      = get_the_post_thumbnail( $movie_id, 'medium', [ 'class' => 'wpmovielibrary-movie-card-poster' ] );
// 0 is the "not rated" sentinel, like an empty value.
$rating      = (float) get_post_meta( $movie_id, Post_Meta::key( 'rating' ), true );
?>
<a href="<?php echo esc_url( get_edit_post_link( $movie_id ) ); ?>" class="wpmovielibrary-movie-card" title="<?php echo esc_attr( $title ); ?>">
	<?php if ( $poster ) : ?>
		<?php echo $poster; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup ?>
	<?php else : ?>
		<span class="wpmovielibrary-movie-card-poster is-placeholder"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Pro 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license (Commercial License) Copyright 2024 Fonticons, Inc.--><path d="M361.9 32l-1 1-127 127h92.1l1-1 127-127H361.9zM512 160V41.9L393.9 160H512zM294.1 32H201.9l-1 1L73.9 160h92.1l1-1 127-127zM0 32V160H6.1l1-1 127-127H0zM512 192H0V480H512V192z"/></svg></span>
	<?php endif; ?>
	<?php if ( $show_rating ) : ?>
		<?php // The leading character is a black star. ?>
		<span class="wpmovielibrary-movie-card-rating">★ <?php echo esc_html( $rating ? number_format_i18n( $rating, 1 ) : __( 'Not rated', 'wpmovielibrary' ) ); ?></span>
	<?php endif; ?>
</a>
