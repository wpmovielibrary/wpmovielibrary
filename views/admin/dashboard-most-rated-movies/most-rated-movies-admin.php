<?php defined( 'ABSPATH' ) || exit; ?>

							<div id="wpmoly-most-rated-movies-widget-config"<?php if ( ! $editing ) echo ' class="main-config"'; ?>>
								<form method="post" action="<?php echo esc_url( admin_url( "admin.php?page=wpmovielibrary#{$widget_id}" ) ) ?>">
									<?php wpmoly_nonce_field( "save-{$widget_id}" ) ?>
									<?php wpmoly_nonce_field( 'load-more-widget-movies' ) ?>
									<table class="wp-list-table">
										<tbody>
											<tr>
												<td colspan="3">
													<em><?php esc_html_e( 'Use the following options to customize this Widget.', 'wpmovielibrary' ) ?></em>
												</td>
											</tr>
											<tr>
												<td style="vertical-align:top;width:20%">
													<label><strong><?php esc_html_e( 'Number of movies:', 'wpmovielibrary' ) ?></strong>
													<br /><input step="1" min="1" max="999" class="screen-per-page" name="<?php echo esc_attr( $widget_id ) ?>[movies_per_page]" id="most_rated_movies_movies_per_page" maxlength="3" value="<?php echo esc_attr( $settings['movies_per_page'] ) ?>" type="number" /> <?php esc_html_e( 'movies', 'wpmovielibrary' ) ?></label>
												</td>
												<td style="vertical-align:top;width:40%">
													<label><input id="most_rated_movies_show_year" name="<?php echo esc_attr( $widget_id ) ?>[show_year]"<?php checked( $settings['show_year'], '1' ) ?> type="checkbox" value="1" /> <strong><?php esc_html_e( 'Show year', 'wpmovielibrary' ) ?></strong></label><br />
													<em><?php esc_html_e( 'Show movies release years below the poster.', 'wpmovielibrary' ) ?></em><br />
													<label><input id="most_rated_movies_show_rating" name="<?php echo esc_attr( $widget_id ) ?>[show_rating]"<?php checked( $settings['show_rating'], '1' ) ?> type="checkbox" value="1" /> <strong><?php esc_html_e( 'Show rating', 'wpmovielibrary' ) ?></strong></label><br />
													<em><?php esc_html_e( 'Show movies ratings below the poster.', 'wpmovielibrary' ) ?></em><br />
													<label><input id="most_rated_movies_show_more" name="<?php echo esc_attr( $widget_id ) ?>[show_more]"<?php checked( $settings['show_more'], '1' ) ?> type="checkbox" value="1" /> <strong><?php esc_html_e( 'Show "Load more" button', 'wpmovielibrary' ) ?></strong></label><br />
													<em><?php esc_html_e( 'Show a button to load more movies to the Widget.', 'wpmovielibrary' ) ?></em> <em class="hide-if-js"><?php esc_html_e( 'JavaScript required', 'wpmovielibrary' ) ?></em><br />
													<label><input id="most_rated_movies_show_modal" name="<?php echo esc_attr( $widget_id ) ?>[show_modal]"<?php checked( $settings['show_modal'], '1' ) ?> type="checkbox" value="1" /> <strong><?php esc_html_e( 'Show a previewing modal window when clicking posters.', 'wpmovielibrary' ) ?></strong></label><br />
													<em><?php esc_html_e( 'Open modal window on click', 'wpmovielibrary' ) ?></em> <em class="hide-if-js"><?php esc_html_e( 'JavaScript required', 'wpmovielibrary' ) ?></em>
												</td>
												<td style="vertical-align:top;width:40%">
													<label><input id="most_rated_movies_show_quickedit" name="<?php echo esc_attr( $widget_id ) ?>[show_quickedit]"<?php checked( $settings['show_quickedit'], '1' ) ?> type="checkbox" value="1" /> <strong><?php esc_html_e( 'Quick-Edit menu', 'wpmovielibrary' ) ?></strong></label><br />
													<em><?php esc_html_e( 'Show a quick edit menu to perform basic actions on movies.', 'wpmovielibrary' ) ?></em> <em class="hide-if-js"><?php esc_html_e( 'JavaScript required', 'wpmovielibrary' ) ?></em><br />
													<label><input id="most_rated_movies_style_posters" name="<?php echo esc_attr( $widget_id ) ?>[style_posters]"<?php checked( $settings['style_posters'], '1' ) ?> type="checkbox" value="1" /> <strong><?php esc_html_e( 'Stylized posters', 'wpmovielibrary' ) ?></strong></label><br />
													<em><?php esc_html_e( 'Show more stylish poster without rounded borders and shadows.', 'wpmovielibrary' ) ?></em><br />
													<label><input id="most_rated_movies_style_metabox" name="<?php echo esc_attr( $widget_id ) ?>[style_metabox]"<?php checked( $settings['style_metabox'], '1' ) ?> type="checkbox" value="1" /> <strong><?php esc_html_e( 'Stylized Metabox', 'wpmovielibrary' ) ?></strong></label><br />
													<em><?php esc_html_e( 'Use transparent Metabox instead of regular WordPress Metabox', 'wpmovielibrary' ) ?></em>
												</td>
											</tr>
											<tr>
												<td colspan="3" style="text-align:right">
													<hr />
													<input type="submit" name="save" id="<?php echo esc_attr( "save_{$widget_id}" ) ?>" class="button button-primary hide-if-js" value="<?php esc_attr_e( 'Save', 'wpmovielibrary' ) ?>" />
												</td>
											</tr>
										</tbody>
									</table>
								</form>
							</div>