<?php
/**
 * Movie Headbox Tabs Template view
 * 
 * Showing a movie's headbox tabs.
 * 
 * @since    2.0
 * 
 * @uses    $id
 * @uses    $tabs
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>
		<div class="wpmoly headbox movie content">
<?php
$hide = '';
foreach ( $tabs as $slug => $tab ) :
?>
			<div id="movie-headbox-<?php echo esc_attr( $slug ) ?>-<?php echo intval( $id ) ?>" class="wpmoly headbox movie content tab <?php echo esc_attr( $slug . $hide ) ?>">

				<h5 class="wpmoly headbox movie content tab title hide-if-js"><span class="wpmolicon icon-<?php echo esc_attr( $tab['icon'] ) ?>"></span> <span class="title"><?php echo esc_html( $tab['title'] ) ?></span></h5>

<?php echo $tab['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup rendered by an escaped plugin template
?>

			</div>

<?php
$hide = ' hide-if-js';
endforeach; ?>
		</div>