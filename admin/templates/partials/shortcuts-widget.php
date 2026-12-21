<?php
/**
 * Dashboard sidebar: quick actions.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wpmovielibrary-widget shortcuts-widget">
	<div class="wpmovielibrary-widget-header"><?php esc_html_e( 'Quick Actions', 'wpmovielibrary' ); ?></div>
	<div class="wpmovielibrary-widget-content">
		<ul>
			<li>
				<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=movie' ) ); ?>">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true" focusable="false"><path d="M0 32l134.1 0L7.1 159l-1 1L0 160 0 32zM0 192l496 0c-97.2 0-176 78.8-176 176c0 42.5 15.1 81.6 40.3 112L0 480 0 192zm73.9-32l127-127 1-1 92.2 0-.1 0L167 159l-1 1-92.1 0zm160 0l127-127 1-1L454 32 327 159l-1 1-92.1 0zM352 368c0-79.5 64.5-144 144-144s144 64.5 144 144s-64.5 144-144 144s-144-64.5-144-144zm41.9-208L512 41.9 512 160l-118.1 0zM416 352l0 32 64 0 0 64 32 0 0-64 64 0 0-32-64 0 0-64-32 0 0 64-64 0zm80-160l16 0 0 .7c-5.3-.5-10.6-.7-16-.7z"></path></svg>
					<?php esc_html_e( 'New Movie', 'wpmovielibrary' ); ?>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpmovielibrary-importer' ) ); ?>">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true" focusable="false"><path d="M0 32l134.1 0L7.1 159l-1 1L0 160 0 32zM0 192l496 0c-97.2 0-176 78.8-176 176c0 42.5 15.1 81.6 40.3 112L0 480 0 192zm73.9-32l127-127 1-1 92.2 0-.1 0L167 159l-1 1-92.1 0zm160 0l127-127 1-1L454 32 327 159l-1 1-92.1 0zM352 368c0-51.4 27.4-99 72-124.7s99.4-25.7 144 0s72 73.3 72 124.7s-27.4 99-72 124.7s-99.4 25.7-144 0S352 419.4 352 368zm41.9-208L512 41.9 512 160l-118.1 0zm23.5 216l11.3 11.3 56 56L496 454.6l11.3-11.3 56-56L574.6 376 552 353.4l-11.3 11.3L512 393.4l0-89.4 0-16-32 0 0 16 0 89.4-28.7-28.7L440 353.4 417.4 376zM496 192l16 0 0 .7c-5.3-.5-10.6-.7-16-.7z"></path></svg>
					<?php esc_html_e( 'Import Movies', 'wpmovielibrary' ); ?>
				</a>
			</li>
			<li>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=movie' ) ); ?>">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true" focusable="false"><path d="M0 32l134.1 0L7.1 159l-1 1L0 160 0 32zM0 192c170.6 0 341.3 0 512 .1l-64 0-32 0 0 32 0 1.1-27.7-16-16 27.7-48 83.1-16 27.7 27.7 16 7.4 4.3-7.4 4.3-27.7 16 16 27.7 37 64L0 480 0 192zm73.9-32l127-127 1-1 92.2 0-.1 0L167 159l-1 1-92.1 0zm160 0l127-127 1-1L454 32 327 159l-1 1-92.1 0zM352 336l48-83.1 35.5 20.4c4-2.5 8.2-4.9 12.5-6.9l0-42.4 96 0 0 .1 0 42.5c4.3 2 8.4 4.4 12.4 6.9L592 252.9 640 336l-32.8 19c.5 4.1 .7 8.4 .7 12.7c0 4.5-.3 8.9-.8 13.3L640 400l-48 83.1-36.1-20.9c-3.8 2.4-7.8 4.6-11.9 6.6l0 43.1-96 0 0-43c-4.1-1.9-8.1-4.2-12-6.6l-36 20.8L352 400l32.7-18.9c-.5-4.4-.8-8.9-.8-13.4c0-4.4 .2-8.7 .7-12.9L352 336zm41.9-176L512 41.9 512 160l-118.1 0zm60.5 183.7c-8.6 14.9-8.6 33.1 0 48s24.4 24 41.6 24s33-9.1 41.6-24s8.6-33.1 0-48s-24.4-24-41.6-24s-33 9.1-41.6 24z"></path></svg>
					<?php esc_html_e( 'Manage Movies', 'wpmovielibrary' ); ?>
				</a>
			</li>
		</ul>
	</div>
</div>
