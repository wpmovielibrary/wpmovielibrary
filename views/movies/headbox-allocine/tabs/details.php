<?php
/**
 * Movie Headbox Details Tab Template view
 * 
 * Showing a movie's headbox details tab, Allociné style.
 * 
 * @since    2.1.4
 * 
 * @uses    $id
 * @uses    $tagline
 * @uses    $overview
 * @uses    $details
 * @uses    $metas
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

					<div id="movie-headbox-<?php echo intval( $id ) ?>-overview" class="wpmoly headbox allocine movie section">
						<h3 class="wpmoly headbox allocine movie meta sub-title"><?php esc_html_e( 'Overview', 'wpmovielibrary' ); ?></h3>
						<h6><?php echo wp_kses_post( $tagline ) ?></h6>
						<p><?php echo wp_kses_post( $overview ) ?></p>
					</div>
					<hr />
					<div id="movie-headbox-<?php echo intval( $id ) ?>-details" class="wpmoly headbox allocine movie section">
						<h3 class="wpmoly headbox allocine movie meta sub-title"><?php esc_html_e( 'Details', 'wpmovielibrary' ); ?></h3>
<?php
$i = 1; $t = count( $details ); $m = ceil( $t / 2 ) + 1;
foreach ( $details as $detail ) :
	if ( 1 == $i ) :
?>
						<div class="wpmoly headbox allocine movie subsection">
							<ul>
<?php
	elseif ( $i == $m ) :
?>
							</ul>
						</div>
						<div class="wpmoly headbox allocine movie subsection">
							<ul>
<?php
	endif;
?>
								<li>
									<span class="wpmoly headbox allocine movie meta label"><?php echo esc_html( $detail['title'] ); ?>&nbsp;</span>
									<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $detail['value'] ); ?></span>
								</li>
<?php
	if ( $i == $t ) :
?>
							</ul>
						</div>

<?php
	endif;

	$i++;
endforeach;
?>
					</div>
					<hr />
					<div id="movie-headbox-<?php echo intval( $id ) ?>-metadata" class="wpmoly headbox allocine movie section">
						<h3 class="wpmoly headbox allocine movie meta sub-title"><?php esc_html_e( 'Metadata', 'wpmovielibrary' ); ?></h3>
						<div class="wpmoly headbox allocine movie subsection full">
							<ul>
<?php foreach ( $metas as $meta ) : ?>
								<li>
									<span class="wpmoly headbox allocine movie meta label"><?php echo esc_html( $meta['title'] ); ?>&nbsp;</span>
									<span class="wpmoly headbox allocine movie meta value"><?php echo wp_kses_post( $meta['value'] ); ?></span>
								</li>

<?php endforeach; ?>
							</ul>
						</div>
					</div>
 
