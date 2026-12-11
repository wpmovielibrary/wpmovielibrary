<?php
/**
 * Movies-by-Rating Default Template
 * 
 * Display a list of movies links with thumbnails
 * 
 * @since    1.2
 * 
 * @uses    $style current Widget style
 * @uses    $description Widget's description
 * @uses    $items array of movies
 * @uses    $show_poster which way to show posters
 * @uses    $show_title which way to show titles
 * @uses    $show_rating which way to show ratings
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

	<div class="<?php echo esc_attr( $style ) ?>">

<?php if ( '' != $description ) : ?>
		<div class="wpmoly movie description"><?php echo esc_html( $description ) ?></div>
<?php endif; ?>

<?php foreach ( $items as $item ) : ?>
		<a class="wpmoly movie link" href="<?php echo esc_url( $item['link'] ) ?>" title="<?php echo esc_attr__( 'Read more about', 'wpmovielibrary' ) . ' ' . esc_attr( $item['title'] ) ?>">
			<figure id="movie-<?php echo absint( $item['ID'] ); ?>" class="wpmoly movie">
<?php if ( 'no' == $show_poster || 'before' == $show_title ) : ?>
				<div id="movie-<?php echo absint( $item['ID'] ); ?>-title" class="wpmoly movie title"><?php echo esc_html( $item['title'] ) ?></div>
<?php endif; ?>

<?php if ( 'small' == $show_poster || 'normal' == $show_poster ) : ?>
				<?php echo $item['thumbnail']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_post_thumbnail() output, attributes escaped by core ?>
<?php endif; ?>

<?php if ( 'no' != $show_rating ) : ?>
				<div class="wpmoly movie rating"><?php echo wp_kses_post( $item['_rating'] ) ?><?php if ( 'starsntext' == $show_rating && '0.0' != $item['rating'] ) echo '<span class="wpmoly movie rating label">' . esc_html( $item['rating'] ) . '/5</span>' ?></div>
<?php endif; ?>

<?php if ( 'after' == $show_title ) : ?>
				<div id="movie-<?php echo absint( $item['ID'] ); ?>-title" class="wpmoly movie title"><?php echo esc_html( $item['title'] ) ?></div>
<?php endif; ?>

			</figure>
		</a>

<?php endforeach; ?>
	</div>
