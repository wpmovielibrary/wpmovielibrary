<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

		<div id="wpmoly-posters" class="wpmoly-posters">

			<div class="no-js-alert hide-if-js"><?php esc_html_e( 'It seems you have JavaScript deactivated; the import feature will not work correctly without it, please check your browser\'s settings.', 'wpmovielibrary' ); ?></div>

			<input type="hidden" id="wp-version" value="<?php echo intval( $version ) ?>" />

			<div id="tmdb_posters_preview" class="hide-if-no-js">
				<ul id="__attachments-view" class="attachments ui-sortable ui-sortable-disabled" tabindex="-1">

<?php foreach ( $posters as $poster ) : ?>
					<li class="tmdb_movie_images tmdb_movie_imported_image">
						<a href="<?php echo esc_url( $poster['link'] ) ?>" data-id="<?php echo intval( $poster['id'] ) ?>">
							<div class="js--select-attachment type-image <?php echo esc_attr( $poster['type'] . $poster['format'] ) ?>">
								<div class="thumbnail">
									<div class="centered"><img src="<?php echo esc_url( $poster['image'][0] ) ?>" draggable="false" alt=""></div>
								</div>
							</div>
						</a>
					</li>

<?php endforeach; ?>

				</ul>
			</div>
			<div style="clear:both"></div>

		</div>
