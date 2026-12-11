<?php defined( 'ABSPATH' ) || exit; ?>

	<div id="wpmoly-help" class="">

		<h3><?php esc_html_e( 'About WPMovieLibrary', 'wpmovielibrary' ); ?></h3>

		<h4><?php esc_html_e( 'About', 'wpmovielibrary' ); ?></h4>

		<p><?php esc_html_e( 'WPMovieLibrary − shortened to WPMOLY − is a WordPress Plugin designed to handle a personnal library of movies. Using Custom Post Type you can add new movies, manage collections, write reviews and share your latest-seen/favorite movies. WPMOLY uses TMDb to gather movies\' informations a store your movies as posts along with TMDb data and images.', 'wpmovielibrary' ) ?></p>

		<h4><?php esc_html_e( 'Credits', 'wpmovielibrary' ); ?></h4>

		<p><?php esc_html_e( 'The following people took a part, active or not, in WPMOLY development:', 'wpmovielibrary' ) ?></p>

		<ul>
			<li><?php echo wp_kses_post( __( '<a href="https://th0th.me/log/">th0th</a>, author of <a href="https://wordpress.org/plugins/th0ths-movie-collection/"><em>th0th\'s Movie Collection</em></a>, the plugin WPMOLY started as a fork of before becoming a complete new, homemade tool.', 'wpmovielibrary' ) ) ?></li>
			<li><?php echo wp_kses_post( __( '<a href="https://www.glamorous.be">Jonas De Smet</a>, author of <a href="https://github.com/glamorous/TMDb-PHP-API">TMDb-PHP-API</a> which WPMOLY is based on.', 'wpmovielibrary' ) ) ?></li>
			<li><?php echo wp_kses_post( __( '<a href="https://github.com/lesurfeur">Spiky (lesurfeur)</a>, very first user of WPMOLY, who provided nice ideas and productive feedback.', 'wpmovielibrary' ) ) ?>
		</ul>

		<h4><?php esc_html_e( 'Contribute', 'wpmovielibrary' ); ?></h4>

		<p><?php
			printf(
				/* translators: %s: PayPal donation URL */
				wp_kses_post( __( 'WPMovieLibrary is free and developed on spare time. If it is useful to you, you can <a href="%s">make a donation</a>.', 'wpmovielibrary' ) ),
				esc_url( 'https://www.paypal.com/cgi-bin/webscr?cmd=_donations&business=2JCJ779PFB9Y2&item_name=WPMovieLibrary' )
			);
		?></p>
	</div>