<?php defined( 'ABSPATH' ) || exit; ?>

							<div class="main">
								<p><?php esc_html_e( 'Here\'s some statistics about your movie library:', 'wpmovielibrary' ) ?></p>
								<ul>
									<?php echo wp_kses_post( $links ) ?>
								</ul>
								<p>
									<?php echo wp_kses_post( $text ) ?>
								</p>
							</div>
