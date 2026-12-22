<?php
/**
 * Define the 2.1 → 3.0 migration.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Migration;

use Throwable;
use WP_Post;
use WPMovieLibrary\Admin\Dashboard;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;
use WPMovieLibrary\Support\Activator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Run the migration: version check, site-level steps, batches and drivers
 * (`docs/data-model-3.0.md`, 5.1–5.3).
 *
 * Started by the version check at boot, never by activation (updates do not
 * fire it). Movies are migrated by batches from several drivers, so that no
 * hosting setup can leave a library half-migrated for long: admin page
 * loads, WP-Cron, the dashboard (REST), WP-CLI, and single movies on read,
 * edit and save.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Migration {

	/**
	 * Option holding the plugin version the data is in.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const VERSION = 'wpmovielibrary_version';

	/**
	 * Option asking for the about page on the next admin screen: set when
	 * 3.x first runs or reaches a new minor version, cleared by the
	 * redirection (`Backstage::about_redirect()`).
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const ABOUT = 'wpmovielibrary_about_redirect';

	/**
	 * Option holding the migration state.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const STATE = 'wpmovielibrary_migration';

	/**
	 * Lock option: one batch at a time.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const LOCK = 'wpmovielibrary_migration_lock';

	/**
	 * Transient set while a finished migration needs no new look for
	 * movies left behind.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const CHECKED = 'wpmovielibrary_migration_checked';

	/**
	 * Option holding the movie being migrated: still set at the start of a
	 * batch, the previous batch died on it (fatal error, timeout).
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const CURRENT = 'wpmovielibrary_migration_current';

	/**
	 * WP-Cron hook.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const CRON = 'wpmovielibrary_migrate';

	/**
	 * Transient prefix marking a movie migrated on read, by post ID: set
	 * before, deleted after. Still set, another request is on it, or one
	 * died on it (fatal error, timeout) once it is older than
	 * `READ_TIMEOUT`.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const READING = 'wpmovielibrary_migrating_';

	/**
	 * Seconds after which a movie still marked as migrated on read is
	 * taken for a dead request, well over any PHP time limit.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const READ_TIMEOUT = 600;

	/**
	 * Movies the on-read driver may still migrate in this request, besides
	 * the movie the request is about.
	 *
	 * A list of unmigrated movies (archive page, `[movies count=-1]`) right
	 * after the update would otherwise migrate them all before the page is
	 * served; the rest show what they have until a batch reaches them.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var int
	 */
	private int $read_budget = 5;

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Migration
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
	 * @return Migration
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
	 * The version check runs at `init` priority 1: after translations can
	 * load, before the registrars read the settings it seeds.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function init() {

		add_action( 'init', [ $this, 'check_version' ], 1 );
		add_action( 'wp_loaded', [ $this, 'check_rewrite_rules' ] );
		add_action( 'upgrader_process_complete', [ $this, 'plugin_replaced' ], 10, 2 );

		add_action( 'admin_init', [ $this, 'admin_batch' ] );
		add_action( self::CRON, [ $this, 'cron_batch' ] );

		// Single movies, whatever the state of the batches.
		add_action( 'the_post', [ $this, 'migrate_post' ] );
		add_action( 'load-post.php', [ $this, 'migrate_edited' ] );
		add_action( 'save_post_movie', [ $this, 'migrate_saved' ], 5 );

		add_action( 'admin_notices', [ $this, 'notice' ] );
	}

	/**
	 * Compare the stored version with the code and start what is due.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function check_version() {

		$version = (string) get_option( self::VERSION, '' );
		if ( WPMOLY_VERSION === $version ) {
			return;
		}

		// First run of 3.x: a 2.1 site is migrated, a new site gets what
		// activation sets up.
		$migrate = '' === $version && false === get_option( self::STATE ) && Legacy::get_instance()->detected();

		// Written first: a fatal error in the steps below must not run them
		// again on every request.
		update_option( self::VERSION, WPMOLY_VERSION, true );

		// What's new, once: on the first run of 3.x (installed, or updated
		// from 2.1) and on a new minor version, not on a patch release.
		$minor = static fn( string $v ) : string => implode( '.', array_slice( explode( '.', $v ), 0, 2 ) );
		if ( '' === $version || $minor( $version ) !== $minor( WPMOLY_VERSION ) ) {
			update_option( self::ABOUT, 1, false );
		}

		if ( $migrate ) {
			$this->start();
		} elseif ( '' === $version ) {
			// A new site, whose activation may not have run here: network
			// activation runs it on the main site only.
			add_action( 'init', [ Activator::class, 'seed_default_terms' ], 20 );
			delete_option( 'rewrite_rules' );
		}
	}

	/**
	 * Rebuild rewrite rules that still are 2.1's.
	 *
	 * Updating deletes the stored rules once, but the request that replaced
	 * the plugin still runs 2.1 and may store its own rules again after
	 * that: 3.0 permalinks (directors, detail archives) would then answer
	 * 404 until the next flush. The production company taxonomy is 3.0's
	 * own, and the last one added: stored rules without it come from 2.1,
	 * or from a 3.0 without it, and are rebuilt.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function check_rewrite_rules() {

		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) || ! $rules ) {
			// No pretty permalinks, or rules rebuilt on demand anyway.
			return;
		}

		$taxonomy = get_taxonomy( Taxonomies::name( 'production_company' ) );
		if ( ! $taxonomy || ! $taxonomy->rewrite || ! is_string( $taxonomy->query_var ) || '' === $taxonomy->query_var ) {
			return;
		}

		$needle = $taxonomy->query_var . '=';
		foreach ( $rules as $query ) {
			if ( is_string( $query ) && str_contains( $query, $needle ) ) {
				return;
			}
		}

		flush_rewrite_rules( false );
	}

	/**
	 * Forget this version's rewrite rules once the plugin is replaced.
	 *
	 * Going back to 2.1.5 (or updating) replaces the files while this
	 * request still runs 3.0: the version installed rebuilds its own rules
	 * on its first request, instead of running with 3.0's, under which
	 * 2.1's filtered URLs answer 404.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param mixed $upgrader   Upgrader.
	 * @param mixed $hook_extra Type, action, plugins of the operation.
	 */
	public function plugin_replaced( $upgrader, $hook_extra ) {

		if ( ! is_array( $hook_extra ) || 'plugin' !== ( $hook_extra['type'] ?? '' ) ) {
			return;
		}

		$basename = plugin_basename( WPMOLY_PATH . 'wpmovielibrary.php' );
		$plugins  = array_merge( (array) ( $hook_extra['plugins'] ?? [] ), (array) ( $hook_extra['plugin'] ?? [] ) );

		// An uploaded package names its destination, not the plugin.
		$destination = is_object( $upgrader ) && isset( $upgrader->result['destination'] ) ? (string) $upgrader->result['destination'] : '';

		if ( in_array( $basename, $plugins, true ) || ( '' !== $destination && trailingslashit( wp_normalize_path( $destination ) ) === wp_normalize_path( WPMOLY_PATH ) ) ) {
			delete_option( 'rewrite_rules' );
		}
	}

	/**
	 * Start the migration: site-level steps, then movies by batches.
	 *
	 * Site-level steps are cheap and run at once: settings seeded from 2.1
	 * and the settings report, default detail terms (once the taxonomies
	 * are registered), rewrite rules rebuilt for the 2.1 permalink bases.
	 * The state is written first, so that the batches run whatever happens
	 * to these steps; a step that throws is recorded in the state and
	 * shown on the dashboard.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function start() {

		$state = [
			'from'     => '2.1',
			'started'  => gmdate( 'c' ),
			'finished' => null,
			'total'    => 0,
			'done'     => 0,
			'failed'   => [],
			'settings' => [],
			'report'   => [],
			'errors'   => [],
		];

		update_option( self::STATE, $state, true );

		$settings = Settings_Migrator::get_instance();
		$steps    = [
			'settings' => function () use ( $settings, &$state ) {
				$state['settings'] = array_keys( $settings->seed() );
			},
			'report'   => function () use ( $settings, &$state ) {
				$state['report'] = $settings->report();
			},
			'terms'    => function () {
				// Detail taxonomies must be registered (`init` 10) first.
				if ( did_action( 'init' ) && ! doing_action( 'init' ) ) {
					Activator::seed_default_terms();
				} else {
					add_action( 'init', [ Activator::class, 'seed_default_terms' ], 20 );
				}
			},
		];
		foreach ( $steps as $step => $callback ) {
			try {
				$callback();
			} catch ( Throwable $error ) {
				$state['errors'][ $step ] = $error->getMessage();
			}
		}

		update_option( self::STATE, $state, true );

		// The 2.1 taxonomies to register hidden are looked up again.
		delete_option( 'wpmovielibrary_legacy_taxonomies' );
		// Rebuilt on the next request that needs them, with the 2.1 bases.
		delete_option( 'rewrite_rules' );

		$this->update_counts();
		$this->schedule();
	}

	/**
	 * The migration state.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array Empty when no migration was ever started.
	 */
	public function state() : array {

		$state = get_option( self::STATE, [] );

		return is_array( $state ) ? $state : [];
	}

	/**
	 * The migration state, shaped for the dashboard and REST.
	 *
	 * Report labels are resolved here, in the reader's language; failed
	 * movies come with their title, site-level steps that failed with what
	 * they would have done.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array|null Null when no migration was ever started.
	 */
	public function summary() {

		$state = $this->state();
		if ( ! $state ) {
			return null;
		}

		$settings = Settings_Migrator::get_instance();
		$failed   = [];
		foreach ( (array) $state['failed'] as $post_id => $message ) {
			$failed[] = [
				'id'      => (int) $post_id,
				'title'   => get_the_title( (int) $post_id ),
				'link'    => (string) get_edit_post_link( (int) $post_id, 'raw' ),
				'message' => (string) $message,
			];
		}

		$steps  = [
			'settings' => __( 'Your 2.1 settings could not be copied: check the plugin settings.', 'wpmovielibrary' ),
			'report'   => __( 'The 2.1 settings that work differently in 3.0 could not be listed.', 'wpmovielibrary' ),
			'terms'    => __( 'The default detail terms could not be created.', 'wpmovielibrary' ),
		];
		$errors = [];
		foreach ( (array) ( $state['errors'] ?? [] ) as $step => $message ) {
			$errors[] = [
				'label'   => $steps[ $step ] ?? (string) $step,
				'message' => (string) $message,
			];
		}

		return [
			'started'   => (string) $state['started'],
			'finished'  => $state['finished'] ? (string) $state['finished'] : null,
			'total'     => (int) $state['total'],
			'done'      => (int) $state['done'],
			'failed'    => $failed,
			'errors'    => $errors,
			'dismissed' => ! empty( $state['dismissed'] ),
			'report'    => array_map( fn( $entry ) => $entry + [ 'label' => $settings->label( $entry['id'], (array) $entry['keys'] ) ], (array) $state['report'] ),
		];
	}

	/**
	 * Whether movies remain to migrate.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return bool
	 */
	public function running() : bool {

		$state = $this->state();

		return $state && empty( $state['finished'] );
	}

	/**
	 * Migrate a batch of movies.
	 *
	 * One batch at a time (lock). Each movie is written in one database
	 * transaction: a movie is a few dozen writes, and committing each of
	 * them separately is what makes a migration slow on most hosts. A movie
	 * a previous batch died on is recorded as failed instead of being tried
	 * forever. Term counting is deferred and the dashboard statistics cache
	 * flushed once, at the end; after a batch that died, whose deferred
	 * counts were lost, every term is recounted.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param float $seconds Time budget; the batch stops after the movie
	 *                       that exceeds it.
	 * @param int   $limit   Maximum number of movies.
	 * @param bool  $retry   Retry the movies that failed before.
	 *
	 * @return array The state after the batch.
	 */
	public function batch( float $seconds = 2.0, int $limit = 50, bool $retry = false ) : array {

		if ( ! $this->running() && ! ( $retry && $this->state() ) ) {
			return $this->state();
		}

		if ( ! $this->lock() ) {
			return $this->state();
		}

		try {
			$state = $this->state();
			if ( $retry ) {
				$state['failed']   = [];
				$state['finished'] = null;
			}

			global $wpdb;

			$start    = microtime( true );
			$migrator = Movie_Migrator::get_instance();
			$failed   = (array) $state['failed'];

			$interrupted = (int) get_option( self::CURRENT, 0 );
			if ( $interrupted ) {
				$this->forget( $interrupted );
				$this->recount_terms();
			}
			if ( $interrupted && ! $migrator->done( $interrupted ) ) {
				$failed[ $interrupted ] = __( 'The migration of this movie was interrupted (PHP error or timeout).', 'wpmovielibrary' );
			}

			wp_defer_term_counting( true );
			Dashboard::suspend_cache_invalidation( true );

			try {
				foreach ( $this->pending( $limit, array_keys( $failed ) ) as $post_id ) {
					update_option( self::CURRENT, $post_id, false );
					$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one transaction per movie.
					try {
						$result = $migrator->migrate( $post_id );
						if ( is_wp_error( $result ) ) {
							$failed[ $post_id ] = $result->get_error_message();
						}
					} catch ( Throwable $error ) {
						$failed[ $post_id ] = $error->getMessage();
					}
					// Partial writes of a failed movie are kept: the migration
					// only adds what is missing, so a retry completes them.
					$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one transaction per movie.
					if ( microtime( true ) - $start > $seconds ) {
						break;
					}
				}
			} finally {
				delete_option( self::CURRENT );
				wp_defer_term_counting( false );
				Dashboard::suspend_cache_invalidation( false );
				Dashboard::flush_stats_cache();
			}

			$state['failed'] = $failed;
			update_option( self::STATE, $state, true );

			$state = $this->update_counts();

			if ( $this->running() ) {
				$this->schedule();
			} else {
				wp_clear_scheduled_hook( self::CRON );
			}
		} finally {
			$this->unlock();
		}

		return $state;
	}

	/**
	 * Movies not in the 3.0 format yet.
	 *
	 * Every movie except auto-drafts, oldest first: trashed movies and 2.1
	 * import drafts are migrated too (a movie taken out of the trash is
	 * ready).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int   $limit   Maximum number of IDs; 0 for all.
	 * @param int[] $exclude IDs to leave out (failed movies).
	 *
	 * @return int[]
	 */
	public function pending( int $limit = 0, array $exclude = [] ) : array {

		global $wpdb;

		$exclude = array_filter( array_map( 'intval', $exclude ) );
		$not_in  = $exclude ? ' AND p.ID NOT IN ( ' . implode( ', ', $exclude ) . ' )' : '';
		$limit   = $limit > 0 ? $wpdb->prepare( ' LIMIT %d', $limit ) : '';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- integers only; movies without a schema meta, which WP_Query cannot select fast.
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare(
			"SELECT p.ID FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
			WHERE p.post_type = 'movie' AND p.post_status <> 'auto-draft' AND m.meta_id IS NULL{$not_in}
			ORDER BY p.ID ASC{$limit}",
			Post_Meta::key( 'schema' )
		) ) );
		// phpcs:enable
	}

	/**
	 * Number of movies not in the 3.0 format yet, as `pending()` lists them.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int[] $exclude IDs to leave out (failed movies).
	 *
	 * @return int
	 */
	private function count_pending( array $exclude = [] ) : int {

		global $wpdb;

		$exclude = array_filter( array_map( 'intval', $exclude ) );
		$not_in  = $exclude ? ' AND p.ID NOT IN ( ' . implode( ', ', $exclude ) . ' )' : '';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- integers only; progress count, must be fresh.
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
			WHERE p.post_type = 'movie' AND p.post_status <> 'auto-draft' AND m.meta_id IS NULL{$not_in}",
			Post_Meta::key( 'schema' )
		) );
		// phpcs:enable
	}

	/**
	 * Recount the migration progress and close it when nothing is left.
	 *
	 * Failed movies count in the total, not in the done.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return array The updated state.
	 */
	private function update_counts() : array {

		$state = $this->state();
		if ( ! $state ) {
			return $state;
		}

		global $wpdb;

		// Counted from the database every time: movies can be created,
		// deleted or restored while the migration runs.
		$failed    = count( (array) $state['failed'] );
		$remaining = $this->count_pending( array_keys( (array) $state['failed'] ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- progress count on every dashboard refresh, must be fresh.
		$done      = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
			WHERE p.post_type = 'movie' AND p.post_status <> 'auto-draft'",
			Post_Meta::key( 'schema' )
		) );

		$state['done']  = $done;
		$state['total'] = $done + $remaining + $failed;

		if ( ! $remaining && empty( $state['finished'] ) ) {
			$state['finished'] = gmdate( 'c' );
			// Counts deferred by a batch that died are right at the end.
			$this->recount_terms();
		}

		update_option( self::STATE, $state, true );

		return $state;
	}

	/**
	 * Drop the cached data of a movie a batch died on.
	 *
	 * The database rolled back the open transaction of that movie, but a
	 * persistent object cache may still hold what it wrote: a retry would
	 * take that meta or those terms for done and skip them.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int $post_id Movie post ID.
	 */
	private function forget( int $post_id ) {

		// Post, meta and object terms.
		clean_post_cache( $post_id );
		// Terms the movie may have created.
		foreach ( Taxonomies::names() as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				clean_taxonomy_cache( $taxonomy );
			}
		}
	}

	/**
	 * Recount every term of the plugin taxonomies.
	 *
	 * Batches defer term counting; a batch that dies loses the counts it
	 * deferred.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function recount_terms() {

		foreach ( Taxonomies::names() as $taxonomy ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			$ids = get_terms( [
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'tt_ids',
			] );
			if ( is_array( $ids ) && $ids ) {
				wp_update_term_count_now( array_map( 'intval', $ids ), $taxonomy );
			}
		}
	}

	/**
	 * Admin driver: each admin page load migrates a batch.
	 *
	 * Page loads only: not form submissions, uploads or `admin-post.php`
	 * actions, which `admin_init` also runs for and which would wait two
	 * seconds more.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function admin_batch() {

		global $pagenow;

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'GET' !== $method || in_array( $pagenow, [ 'async-upload.php', 'admin-post.php', 'media-upload.php' ], true ) ) {
			return;
		}

		if ( wp_doing_ajax() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$this->reopen();
		if ( ! $this->running() ) {
			return;
		}

		$this->batch();
	}

	/**
	 * Reopen a finished migration when movies are left to migrate.
	 *
	 * After going back to 2.1.5 and up again, the version is unchanged and
	 * the movies added in 2.1.5 would only be migrated on read: an admin
	 * page load looks for them, once an hour. The 2.1 taxonomies are looked
	 * up again too, 2.1.5 may have added terms.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function reopen() {

		$state = $this->state();
		if ( ! $state || empty( $state['finished'] ) || get_transient( self::CHECKED ) ) {
			return;
		}

		set_transient( self::CHECKED, 1, HOUR_IN_SECONDS );
		if ( ! $this->pending( 1, array_keys( (array) $state['failed'] ) ) ) {
			return;
		}

		$state['finished'] = null;
		update_option( self::STATE, $state, true );
		delete_option( 'wpmovielibrary_legacy_taxonomies' );

		$this->update_counts();
		$this->schedule();
	}

	/**
	 * WP-Cron driver, for sites nobody logs into.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function cron_batch() {

		$this->batch( 10.0, 200 );
	}

	/**
	 * On-read driver: a movie shown before its turn is migrated first; in
	 * lists, a few movies a request (`$read_budget`).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_Post $post Current post.
	 */
	public function migrate_post( $post ) {

		if ( ! $post instanceof WP_Post || 'movie' !== $post->post_type || 'auto-draft' === $post->post_status ) {
			return;
		}

		// The movie of a single movie page always; others within the budget.
		if ( ! ( is_singular( 'movie' ) && get_queried_object_id() === $post->ID ) ) {
			if ( $this->read_budget <= 0 || Movie_Migrator::get_instance()->done( $post->ID ) ) {
				return;
			}
			--$this->read_budget;
		}

		$this->migrate_one( $post->ID );
	}

	/**
	 * Edit driver: a movie opened in the editor is migrated first.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function migrate_edited() {

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only, the edit screen checks capabilities.
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( $post_id && 'movie' === get_post_type( $post_id ) ) {
			$this->migrate_one( $post_id );
		}
	}

	/**
	 * Save driver: a movie saved before its turn is migrated first, and new
	 * movies are marked as 3.0.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 */
	public function migrate_saved( $post_id ) {

		if ( 'auto-draft' !== get_post_status( $post_id ) && ! wp_is_post_revision( $post_id ) ) {
			$this->migrate_one( (int) $post_id );
		}
	}

	/**
	 * Migrate a single movie unless it is done or failed.
	 *
	 * A movie that fails is recorded as failed and left alone until a
	 * retry, so that a fatal error on one movie cannot break every page
	 * that shows it: the movie is marked while it is migrated, and a mark
	 * a dead request left behind is a failure.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int $post_id Movie post ID.
	 */
	private function migrate_one( int $post_id ) {

		$migrator = Movie_Migrator::get_instance();
		if ( $migrator->done( $post_id ) || isset( $this->state()['failed'][ $post_id ] ) ) {
			return;
		}

		$marker  = self::READING . $post_id;
		$started = (int) get_transient( $marker );
		if ( $started ) {
			// Another request is on it, or a dead one was.
			if ( time() - $started > self::READ_TIMEOUT ) {
				$this->fail( $post_id, __( 'The migration of this movie was interrupted (PHP error or timeout).', 'wpmovielibrary' ) );
				delete_transient( $marker );
			}
			return;
		}

		set_transient( $marker, time(), DAY_IN_SECONDS );

		try {
			$result = $migrator->migrate( $post_id );
			if ( is_wp_error( $result ) ) {
				$this->fail( $post_id, $result->get_error_message() );
			}
		} catch ( Throwable $error ) {
			$this->fail( $post_id, $error->getMessage() );
		} finally {
			delete_transient( $marker );
		}
	}

	/**
	 * Record a movie as failed, as the batches do: it is left out until a
	 * retry and listed on the dashboard.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $message Error message.
	 */
	private function fail( int $post_id, string $message ) {

		$state = $this->state();
		if ( ! $state ) {
			return;
		}

		$state['failed']             = (array) ( $state['failed'] ?? [] );
		$state['failed'][ $post_id ] = $message;
		update_option( self::STATE, $state, true );
	}

	/**
	 * Schedule the next WP-Cron batch.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function schedule() {

		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON );
		}
	}

	/**
	 * Take the batch lock.
	 *
	 * `INSERT IGNORE` writes the lock row for one request only, where
	 * `add_option()` (`INSERT … ON DUPLICATE KEY UPDATE`) lets two requests
	 * both believe they took it. A lock older than five minutes is stale:
	 * only the request that read its value deletes it, then takes it like
	 * any other. Read and written past the options cache.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return bool
	 */
	private function lock() : bool {

		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- atomic lock, never cached; $insert is prepared above.
		$insert = $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} ( option_name, option_value, autoload ) VALUES ( %s, %s, 'off' )", self::LOCK, (string) time() );
		if ( $wpdb->query( $insert ) ) {
			return true;
		}

		$held = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::LOCK ) );
		if ( '' !== $held && time() - (int) $held > 5 * MINUTE_IN_SECONDS ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::LOCK, $held ) );
			return (bool) $wpdb->query( $insert );
		}
		// phpcs:enable

		return false;
	}

	/**
	 * Release the batch lock.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function unlock() {

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- atomic lock, never cached.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", self::LOCK ) );
	}

	/**
	 * Hide the settings report from the admin notice.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function dismiss_report() {

		$state = $this->state();
		if ( $state ) {
			$state['dismissed'] = true;
			update_option( self::STATE, $state, true );
		}
	}

	/**
	 * Admin notice, outside the plugin dashboard: progress while movies
	 * remain, failures, then the settings report until dismissed.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function notice() {

		$state  = $this->state();
		$screen = get_current_screen();
		if ( ! $state || ! current_user_can( 'manage_options' ) || ( $screen && 'toplevel_page_wpmovielibrary' === $screen->id ) ) {
			return;
		}

		$link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=wpmovielibrary' ) ),
			esc_html__( 'Open the dashboard', 'wpmovielibrary' )
		);

		if ( empty( $state['finished'] ) ) {
			$message = sprintf(
				/* translators: 1: movies done, 2: total movies */
				esc_html__( 'wpMovieLibrary is updating your library to version 3.0: %1$s of %2$s movies done. Your 2.1 data is left untouched.', 'wpmovielibrary' ),
				number_format_i18n( (int) $state['done'] ),
				number_format_i18n( (int) $state['total'] )
			);
			$class = 'notice-info';
		} elseif ( ! empty( $state['failed'] ) ) {
			$message = sprintf(
				/* translators: %s: number of movies */
				esc_html( _n( 'wpMovieLibrary could not update %s movie to version 3.0.', 'wpMovieLibrary could not update %s movies to version 3.0.', count( $state['failed'] ), 'wpmovielibrary' ) ),
				number_format_i18n( count( $state['failed'] ) )
			);
			$class = 'notice-warning';
		} elseif ( ! empty( $state['report'] ) && empty( $state['dismissed'] ) ) {
			$message = sprintf(
				/* translators: %s: number of settings */
				esc_html( _n( 'Your library is up to date with wpMovieLibrary 3.0. %s of your 2.1 settings works differently now.', 'Your library is up to date with wpMovieLibrary 3.0. %s of your 2.1 settings work differently now.', count( $state['report'] ), 'wpmovielibrary' ) ),
				number_format_i18n( count( $state['report'] ) )
			);
			$class = 'notice-info';
		} else {
			return;
		}

		printf( '<div class="notice %s"><p>%s %s</p></div>', esc_attr( $class ), $message, $link ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
}
