<?php defined( 'ABSPATH' ) || exit; ?>

<?php if ( 'api-key-error' == $notice ) : ?>
	<div class="update-nag wpmoly">
		<?php echo wp_kses_post( __( 'You haven\'t specified a valid <acronym title="TheMovieDB">TMDb</acronym> API key in your Settings; this is required for the plugin to search a get movies metadata. WPMovieLibrary will use an internal API key, but you may consider getting your own personnal one at <a href="https://www.themoviedb.org/">TMDb</a> to get better results.', 'wpmovielibrary' ) ) ?><br />
		<span style="float:right">
			<a class="button-secondary" href="https://api.wplibraries.com/"><?php esc_html_e( 'Learn more about the internal API key', 'wpmovielibrary' ) ?></a>
			<a class="button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( '/admin.php?page=wpmovielibrary&amp;hide_wpmoly_api_key_notice=1' ), 'hide-wpmoly-api-key-notice', '_nonce' ) ) ?>"><?php esc_html_e( 'Do not notify me again', 'wpmovielibrary' ) ?></a>
		</span>
	</div>
<?php endif; if ( 'missing-archive' == $notice ) : ?>

	<div class="update-nag">
		<?php esc_html_e( 'WPMovieLibrary couldn\'t find an archive page; this page is required to provide archives of your collections, genres and actors.', 'wpmovielibrary' ) ?><br /><br />
		<span style="float:right">
			<a class="button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( '/admin.php?page=wpmovielibrary&amp;wpmoly_set_archive_page=1' ), 'wpmoly-set-archive-page', '_nonce' ) ) ?>"><?php esc_html_e( 'Create an archive page', 'wpmovielibrary' ) ?></a>
		</span>
	</div>
<?php endif; if ( 'deprecated-meta' == $notice ) : ?>

	<div class="update-nag warning wpmoly">
		<div class="label"><span class="wpmolicon icon-wpmoly"></span></div>
		<div class="content"><?php /* translators: %s: URL of the update movies tool */ printf( wp_kses_post( __( '<strong>WPMovieLibrary found deprecated movie metadata</strong>; since version 1.3 movies metadata are stored and managed differently to provide extended search and filtering features. Therefore, you will need to update your movies to the new standard format. <strong>Not doing so will produce bugs and random behaviours when using the plugin</strong>. Please proceed to <a href="%s">update your movies</a> using the dedicated tool. <a href="https://wpmovielibrary.dev/development/release-notes/#version-1.3">Learn more about this change</a>.', 'wpmovielibrary' ) ), esc_url( admin_url( '/admin.php?page=wpmovielibrary-update-movies' ) ) ) ?></div>
	</div>
<?php endif; if ( 'permalinks-changed' == $notice ) : ?>

	<div class="update-nag wpmoly">
		<div class="label"><span class="wpmolicon icon-wpmoly"></span></div>
		<div class="content"><?php /* translators: %s: URL of the Permalinks settings page */ printf( wp_kses_post( __( 'Changes were made that affects the Permalinks. You should visit <a href="%s">WordPress Permalink</a> page to update the Rewrite rules; you may experience errors when trying to load pages using the new URL if the structures are not update correctly. Tip: you don\'t need to change anything in the Permalink page: simply loading it will update the rules.', 'wpmovielibrary' ) ), esc_url( admin_url( '/options-permalink.php' ) ) ) ?></div>
	</div>
<?php endif; if ( 'custom-pages' == $notice ) : ?>

	<div class="update-nag wpmoly">
		<div class="label"><span class="wpmolicon icon-wpmoly"></span></div>
		<div class="content">
			<a id="dismiss-custom-pages-notice" href="<?php echo esc_url( wpmoly_nonce_url( admin_url( '/admin.php?page=wpmovielibrary-add-custom-pages&amp;dismiss-custom-pages-notice=1' ), 'dismiss-custom-pages-notice' ) ) ?>"><span class="wpmolicon icon-no-alt"></span> <?php esc_html_e( 'Dismiss', 'wpmovielibrary' ); ?></a>
			<?php /* translators: 1: URL of the plugin settings panel, 2: URL of the add custom pages tool */ printf( wp_kses_post( __( '<strong>New</strong>: you can now use custom pages to display movies and taxonomies archives pages. Go to the new "Archives" tab in your <a href="%1$s">Settings panel</a> to set up your own pages, or let WPMovieLibrary <a href="%2$s">create them</a> automatically.', 'wpmovielibrary' ) ), esc_url( admin_url( '/admin.php?page=wpmovielibrary-settings' ) ), esc_url( admin_url( '/admin.php?page=wpmovielibrary-add-custom-pages' ) ) ) ?>
		</div>
	</div>
<?php endif; if ( 'dismiss-custom-pages' == $notice ) : ?>

	<div class="update-nag updated wpmoly">
		<div class="label"><span class="wpmolicon icon-wpmoly"></span></div>
		<div class="content">
			<?php esc_html_e( 'Notice dismissed!', 'wpmovielibrary' ) ?>
		</div>
	</div>
<?php endif; ?>
