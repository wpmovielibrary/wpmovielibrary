<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

		<div id="wpmoly-details" class="wpmoly-details">
			<p><em><?php esc_html_e( 'Details are personal data related to your experience of the movie: which media do you own? In which language(s)/subtitle(s)? What is the current status of your copy? How much did you enjoy it? These data are not automatically fetched like metadata, they are here to make it easier for you to manage your library.', 'wpmovielibrary' ) ?></em></p>

<?php foreach ( $details as $slug => $detail ) :
	$slug = str_replace( 'movie_', '', $slug );
?>
			<div id="wpmoly-details-<?php echo esc_attr( $slug ) ?>" class="wpmoly-details-item wpmoly-details-<?php echo esc_attr( $slug ) ?>">
				<h4 class="wpmoly-details-item-title"><span class="<?php echo esc_attr( $detail['icon'] ) ?>"></span>&nbsp; <?php echo esc_html( $detail['title'] ) ?></h4>
				<div class="wpmoly-details-item-field">
					<?php echo $detail['html'] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- select markup from WPMOLY_Settings_Panel::render_select(), which escapes its output. ?>
				</div>
			</div>

<?php endforeach; ?>
		</div>
