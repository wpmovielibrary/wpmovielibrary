<?php
/**
 * Movie Headbox Menu Template view
 * 
 * Showing a movie's headbox menu, Allociné style.
 * 
 * @since    2.1.4
 * 
 * @uses    $links
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

			<div class="wpmoly headbox allocine movie menu">
				<ul>
<?php
$active = 'active';
foreach ( $links as $slug => $link ) :

	$title = '';
	if ( ! empty( $link['title'] ) )
		$title = $link['title'];
	if ( ! empty( $link['icon'] ) )
		$title = sprintf( '<span class="wpmolicon icon-%s"></span>&nbsp;%s', $link['icon'], $title );
?>
					<li><a id="movie-headbox-<?php echo esc_attr( $slug ) ?>-link-<?php echo intval( $id ) ?>" class="<?php echo esc_attr( $active ) ?>" href="#movie-headbox-<?php echo intval( $id ) ?>" onclick="wpmoly_headbox.toggle( '<?php echo esc_js( $slug ) ?>', <?php echo intval( $id ) ?> ); return false;"><?php echo wp_kses_post( $title ) ?></a></li>
<?php
$active = '';
endforeach; ?>
				</ul>
			</div>
