<?php
/**
 * Dashboard sidebar: review and social links.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wpmovielibrary-widget rating-widget">
	<div class="wpmovielibrary-widget-header"><?php esc_html_e( 'Use it, love it, rate it!', 'wpmovielibrary' ); ?></div>
	<div class="wpmovielibrary-widget-content">
		<p><?php esc_html_e( 'If you like wpMovieLibrary, please consider leaving a review on WordPress.org. It helps us grow and makes us happy!', 'wpmovielibrary' ); ?></p>
		<a href="https://wordpress.org/support/plugin/wpmovielibrary/reviews/#new-post" target="_blank" rel="noopener noreferrer" class="button button-primary is-brand">
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><!--!Font Awesome Pro 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license (Commercial License) Copyright 2024 Fonticons, Inc.--><path d="M288.1 0l86.5 164 182.7 31.6L428 328.5 454.4 512 288.1 430.2 121.7 512l26.4-183.5L18.9 195.6 201.5 164 288.1 0z"/></svg>
			<?php esc_html_e( 'Leave a Review', 'wpmovielibrary' ); ?>
		</a>
	</div>
	<div class="wpmovielibrary-widget-footer">
		<span><?php esc_html_e( 'We\'re socials!', 'wpmovielibrary' ); ?></span>
		<ul>
			<li><a href="https://facebook.com/wpmovielibrary" target="_blank" rel="noopener noreferrer"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Free 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M512 256C512 114.6 397.4 0 256 0S0 114.6 0 256C0 376 82.7 476.8 194.2 504.5V334.2H141.4V256h52.8V222.3c0-87.1 39.4-127.5 125-127.5c16.2 0 44.2 3.2 55.7 6.4V172c-6-.6-16.5-1-29.6-1c-42 0-58.2 15.9-58.2 57.2V256h83.6l-14.4 78.2H287V510.1C413.8 494.8 512 386.9 512 256h0z"/></svg></a></li>
			<li><a href="https://x.com/wpmovielibrary" target="_blank" rel="noopener noreferrer"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Free 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M389.2 48h70.6L305.6 224.2 487 464H345L233.7 318.6 106.5 464H35.8L200.7 275.5 26.8 48H172.4L272.9 180.9 389.2 48zM364.4 421.8h39.1L151.1 88h-42L364.4 421.8z"/></svg></a></li>
		</ul>
	</div>
</div>
