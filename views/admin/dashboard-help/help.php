<?php defined( 'ABSPATH' ) || exit; ?>

							<div class="main">
								<p><?php esc_html_e( 'Here are some useful links:', 'wpmovielibrary' ) ?></p>
								<ul>
									<?php echo wp_kses_post( $links ) ?>
								</ul>
							</div>
