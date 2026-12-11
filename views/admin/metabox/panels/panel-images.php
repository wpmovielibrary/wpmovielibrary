<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

		<div id="wpmoly-images" class="wpmoly-images">

			<div class="no-js-alert hide-if-js"><?php esc_html_e( 'It seems you have JavaScript deactivated; the import feature will not work correctly without it, please check your browser\'s settings.', 'wpmovielibrary' ); ?></div>

			<?php echo $nonce; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hidden nonce field markup from wp_nonce_field(), escaped by core. ?>
			<input type="hidden" id="wp-version" value="<?php echo intval( $version ) ?>" />

			<div id="tmdb_images_preview" class="hide-if-no-js">
				<ul id="__attachments-view" class="attachments ui-sortable ui-sortable-disabled" tabindex="-1">

<?php foreach ( $images as $image ) : ?>
					<li class="tmdb_movie_images tmdb_movie_imported_image">
						<a href="<?php echo esc_url( $image['link'] ) ?>" data-id="<?php echo intval( $image['id'] ) ?>">
							<div class="js--select-attachment type-image <?php echo esc_attr( $image['type'] . $image['format'] ) ?>">
								<div class="thumbnail">
									<div class="centered"><img src="<?php echo esc_url( $image['image'][0] ) ?>" draggable="false" alt=""></div>
								</div>
							</div>
						</a>
					</li>

<?php endforeach; ?>

					<li class="tmdb_movie_images tmdb_movie_imported_image"><a href="#" id="tmdb_load_images"><?php esc_html_e( 'Load Images', 'wpmovielibrary' ); ?></a></li>

				</ul>
			</div>
			<div style="clear:both"></div>

		</div>
