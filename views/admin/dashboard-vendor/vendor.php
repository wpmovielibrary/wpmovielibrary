<?php defined( 'ABSPATH' ) || exit; ?>

							<div class="main">
								<p class="title">
									<?php esc_html_e( 'Use it, love it, rate it!', 'wpmovielibrary' ) ?>
								</p>
								<p class="rateme">
									<a href="https://wordpress.org/support/view/plugin-reviews/wpmovielibrary?rate=5#postform" title="<?php esc_attr_e( 'Give us five shiny stars!', 'wpmovielibrary' ) ?>">
										<span class="wpmolicon icon-star-filled"></span><span class="wpmolicon icon-star-filled"></span><span class="wpmolicon icon-star-filled"></span><span class="wpmolicon icon-star-filled"></span><span class="wpmolicon icon-star-filled"></span>
									</a>
								</p>
								<p class="joinus"><?php esc_html_e( 'We\'re social guys, join us:', 'wpmovielibrary' ) ?><br /><small><?php esc_html_e( 'We have cookies!', 'wpmovielibrary' ) ?></small></p>
								<ul class="social">
									<?php echo wp_kses_post( $links ) ?>
								</ul>
							</div>
