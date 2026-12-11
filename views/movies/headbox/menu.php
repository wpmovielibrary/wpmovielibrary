<?php
/**
 * Movie Headbox Menu Template view
 * 
 * Showing a movie's headbox menu.
 * 
 * @since    2.0
 * 
 * @uses    $links
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

			<div class="wpmoly headbox movie menu">
<?php
$active = 'active';
foreach ( $links as $slug => $link ) : ?>
				<a id="movie-headbox-<?php echo esc_attr( $slug ) ?>-link-<?php echo intval( $id ) ?>" class="<?php echo esc_attr( $active ) ?>" href="#movie-headbox-<?php echo esc_attr( $slug ) ?>-<?php echo intval( $id ) ?>" onclick="wpmoly_headbox.toggle( '<?php echo esc_js( $slug ) ?>', <?php echo intval( $id ) ?> ); return false;"><span class="wpmolicon icon-<?php echo esc_attr( $link['icon'] ) ?>" title="<?php echo esc_attr( $link['title'] ) ?>"></span></a>

<?php
$active = '';
endforeach; ?>
				<!--<a href="#" onclick="wpmoly_headbox.resize( <?php echo intval( $id ) ?> ); return false;"><span class="wpmolicon icon-resize-enlarge" title="<?php esc_attr_e( 'Expend', 'wpmovielibrary' ) ?>"></span></a>-->
				<span class="wpmoly headbox movie menu hint"><?php esc_html_e( 'Click an icon to see more', 'wpmovielibrary' ) ?></span>
			</div>