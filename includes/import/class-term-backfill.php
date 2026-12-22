<?php
/**
 * Define the backfill of taxonomies from the stored snapshots.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Import;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Admin\Dashboard;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\TMDb\Movie_Importer;

/**
 * Fill the taxonomies added to the plugin after movies were imported
 * (production companies and countries, spoken languages), from their
 * snapshots: local, no TMDb call. A second per admin page until every movie was seen, once by version.
 *
 * Until its turn, a movie shows these lists from its snapshot
 * (`Display\Formatter`).
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Term_Backfill {

	/**
	 * To raise when a taxonomy filled from the snapshot is added.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const VERSION = 2;

	/**
	 * State option: `version` being filled or filled, `after` the last movie
	 * seen (null when done).
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const OPTION = 'wpmovielibrary_term_backfill';

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Term_Backfill
	 */
	private static $_instance = null;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function __construct() {}

	/**
	 * Get the instance of this class, instantiating it if it doesn't exist
	 * yet.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @return Term_Backfill
	 */
	public static function get_instance() {

		if ( ! is_object( self::$_instance ) ) {
			self::$_instance = new self;
			self::$_instance->init();
		}

		return self::$_instance;
	}

	/**
	 * Initialize.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function init() {

		add_action( 'admin_init', [ $this, 'run' ] );
	}

	/**
	 * Fill movies for a second, from where the last run stopped.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function run() {

		global $wpdb;

		if ( wp_doing_ajax() ) {
			return;
		}

		$state = (array) get_option( self::OPTION, [] );
		$after = self::VERSION === ( $state['version'] ?? 0 ) ? $state['after'] : 0;
		if ( null === $after ) {
			return;
		}

		$start = microtime( true );
		Dashboard::suspend_cache_invalidation( true );

		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- movies with a snapshot by id, without loading the snapshots.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id > %d ORDER BY post_id ASC LIMIT 10", Post_Meta::key( 'snapshot' ), $after ) );
			if ( ! $ids ) {
				$after = null;
				break;
			}
			foreach ( $ids as $id ) {
				// Written first: a movie that fails is not tried forever.
				$after = (int) $id;
				update_option( self::OPTION, [ 'version' => self::VERSION, 'after' => $after ], true );
				Movie_Importer::get_instance()->fill_terms( $after );
				if ( 1 < microtime( true ) - $start ) {
					break 2;
				}
			}
		} while ( true );

		update_option( self::OPTION, [ 'version' => self::VERSION, 'after' => $after ], true );

		Dashboard::suspend_cache_invalidation( false );
		Dashboard::flush_stats_cache();
	}
}
