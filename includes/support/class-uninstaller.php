<?php
/**
 * Define the plugin uninstaller class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remove the plugin's data when it is deleted.
 *
 * Always: the 3.0 options and transients, scheduled events, compiled
 * templates and rewrite rules. With the `uninstall.delete_data` setting, the
 * whole library as well: every movie, the images downloaded for it, the
 * terms of the plugin's taxonomies and the 2.1 settings, including what 2.1
 * stored (the movies are the same posts). Without it, 2.1 data is never
 * touched, so 2.1.5 can be installed again.
 *
 * Runs without the plugin loaded (`uninstall.php`): nothing here may depend
 * on the plugin's classes or hooks.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Uninstaller {

	/**
	 * 2.1 taxonomies, deleted with the library when they hold terms.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const LEGACY_TAXONOMIES = [ 'actor', 'collection', 'genre' ];

	/**
	 * Uninstall, on every site of a network.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 */
	public static function uninstall() : void {

		if ( ! is_multisite() ) {
			self::uninstall_site();
			return;
		}

		foreach ( get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) as $site_id ) {
			switch_to_blog( (int) $site_id );
			self::uninstall_site();
			restore_current_blog();
		}
	}

	/**
	 * Uninstall from the current site.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 */
	private static function uninstall_site() : void {

		$settings    = get_option( 'wpmovielibrary_settings' );
		$delete_data = is_array( $settings ) && ! empty( $settings['uninstall']['delete_data'] );

		if ( $delete_data ) {
			$legacy = get_option( 'wpmovielibrary_legacy_taxonomies' );
			self::delete_movies();
			self::delete_terms( array_intersect( self::LEGACY_TAXONOMIES, is_array( $legacy ) ? $legacy : [] ) );
			self::delete_options( 'wpmoly_' );
			self::delete_options( '_wpmoly_' );
			// Placed widgets: 2.1 ids, kept by 3.0.
			self::delete_options( 'widget_wpmovielibrary-' );
			self::delete_options( 'widget_wpmoly-' );
		}

		wp_clear_scheduled_hook( 'wpmovielibrary_migrate' );
		self::delete_options( 'wpmovielibrary_' );
		self::delete_compiled_templates();
		delete_option( 'rewrite_rules' );
	}

	/**
	 * Delete every movie, whatever its status, with its downloaded images.
	 *
	 * Images are the movie's attachments marked by 3.0 or by 2.1; other
	 * attachments (uploaded by hand) are left in the media library,
	 * detached.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 */
	private static function delete_movies() : void {

		global $wpdb;

		$image_keys = [ '_wpmovielibrary_image_type', '_wpmoly_poster_related_tmdb_id', '_wpmoly_image_related_tmdb_id' ];

		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- uninstall, every status at once.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", 'movie' ) );

			foreach ( $ids as $id ) {
				$images = get_posts( [
					'post_type'      => 'attachment',
					'post_status'    => 'any',
					'post_parent'    => (int) $id,
					'fields'         => 'ids',
					'posts_per_page' => -1,
					'meta_query'     => array_map( static fn( $key ) => [ 'key' => $key, 'compare' => 'EXISTS' ], $image_keys ) + [ 'relation' => 'OR' ], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- uninstall.
				] );
				foreach ( $images as $image_id ) {
					wp_delete_attachment( (int) $image_id, true );
				}
				wp_delete_post( (int) $id, true );
			}
		} while ( $ids );
	}

	/**
	 * Delete the terms of the plugin's taxonomies and of the given 2.1 ones.
	 *
	 * The taxonomies are registered for the time of the deletion: the plugin
	 * is not loaded.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @param string[] $legacy 2.1 taxonomies holding terms.
	 */
	private static function delete_terms( array $legacy ) : void {

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- uninstall, taxonomies not registered.
		$taxonomies = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT taxonomy FROM {$wpdb->term_taxonomy} WHERE taxonomy LIKE %s", $wpdb->esc_like( 'wpmoly_' ) . '%' ) );

		foreach ( array_merge( $taxonomies, $legacy ) as $taxonomy ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				register_taxonomy( $taxonomy, 'movie', [ 'public' => false, 'rewrite' => false ] );
			}
			$terms = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => false, 'fields' => 'ids' ] );
			foreach ( is_array( $terms ) ? $terms : [] as $term_id ) {
				wp_delete_term( (int) $term_id, $taxonomy );
			}
		}
	}

	/**
	 * Delete the options and transients whose name starts with a prefix.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @param string $prefix `wpmovielibrary_`, `wpmoly_` (2.1) or a widget prefix.
	 */
	private static function delete_options( string $prefix ) : void {

		global $wpdb;

		$like = $wpdb->esc_like( $prefix ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- uninstall, names unknown in advance (transients by URL hash).
		$names = $wpdb->get_col( $wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$like,
			$wpdb->esc_like( '_transient_' . $prefix ) . '%',
			$wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%'
		) );

		foreach ( $names as $name ) {
			delete_option( $name );
		}
	}

	/**
	 * Delete the compiled admin templates (`uploads/wpmovielibrary/cache`).
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 */
	private static function delete_compiled_templates() : void {

		$root = wp_upload_dir( null, false )['basedir'] . '/wpmovielibrary';
		if ( ! is_dir( $root . '/cache' ) ) {
			return;
		}

		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $root . '/cache', \FilesystemIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $iterator as $file ) {
			if ( $file->isDir() ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- own cache directory
				@rmdir( $file->getPathname() );
			} else {
				wp_delete_file( $file->getPathname() );
			}
		}

		// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- own directories, removed only when empty
		@rmdir( $root . '/cache' );
		@rmdir( $root );
		// phpcs:enable
	}
}
