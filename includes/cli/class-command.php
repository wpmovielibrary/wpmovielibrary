<?php
/**
 * Define the WP-CLI commands.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\CLI;

use WP_CLI;
use WPMovieLibrary\Migration\Legacy;
use WPMovieLibrary\Migration\Migration;
use WPMovieLibrary\Migration\Movie_Migrator;
use WPMovieLibrary\Migration\Settings_Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `wp wpmoly` commands.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Command {

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Command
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
	 * @return Command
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

		WP_CLI::add_command( 'wpmoly migrate', [ $this, 'migrate' ] );
	}

	/**
	 * Migrate a 2.1 library to the 3.0 data model.
	 *
	 * Runs the migration to the end, or reports what it would write. 2.1 data
	 * is only read.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Show the settings and what each movie still pending would get, write
	 * nothing. The settings were already seeded when the 3.0 code first ran.
	 *
	 * [--retry]
	 * : Retry the movies that failed before.
	 *
	 * ## EXAMPLES
	 *
	 *     wp wpmoly migrate --dry-run
	 *     wp wpmoly migrate
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Options.
	 */
	public function migrate( $args, $assoc_args ) {

		$migration = Migration::get_instance();
		$dry_run   = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$retry     = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'retry', false );

		if ( ! $migration->state() && ! Legacy::get_instance()->detected() ) {
			WP_CLI::success( 'No 2.1 data on this site: nothing to migrate.' );
			return;
		}

		if ( $dry_run ) {
			$this->dry_run();
			return;
		}

		if ( ! $migration->state() ) {
			$migration->start();
		}

		$state = $migration->state();
		if ( ! $migration->running() && ! ( $retry && ! empty( $state['failed'] ) ) ) {
			$this->status( $state );
			return;
		}

		$progress = WP_CLI\Utils\make_progress_bar( 'Migrating movies', max( 1, (int) $state['total'] - (int) $state['done'] ) );
		$done     = (int) $state['done'];

		do {
			$before = $done + count( (array) $state['failed'] );
			$state  = $migration->batch( 30.0, 200, $retry );
			$retry  = false;
			for ( $i = $done; $i < (int) $state['done']; $i++ ) {
				$progress->tick();
			}
			$done = (int) $state['done'];
			if ( $done + count( (array) $state['failed'] ) === $before ) {
				// Locked by another batch (WP-Cron, an admin page).
				WP_CLI::warning( 'Another batch is running; try again in a minute.' );
				break;
			}
		} while ( $migration->running() );

		$progress->finish();
		$this->status( $state );
	}

	/**
	 * Print what the migration would write.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function dry_run() {

		$settings = Settings_Migrator::get_instance();

		WP_CLI::log( 'Settings seeded from 2.1 (kept when already set in 3.0):' );
		foreach ( $settings->values() as $key => $value ) {
			WP_CLI::log( sprintf( '  %s = %s', $key, wp_json_encode( $value ) ) );
		}

		$report = $settings->report();
		WP_CLI::log( sprintf( '2.1 settings that work differently in 3.0: %d', count( $report ) ) );
		foreach ( $report as $entry ) {
			WP_CLI::log( sprintf( '  [%s] %s', implode( ', ', $entry['keys'] ), $settings->label( $entry['id'] ) ) );
		}

		$rows     = [];
		$migrator = Movie_Migrator::get_instance();
		foreach ( Migration::get_instance()->pending() as $post_id ) {
			$result = $migrator->migrate( $post_id, true );
			$rows[] = is_wp_error( $result ) ? [
				'ID'     => $post_id,
				'title'  => get_the_title( $post_id ),
				'meta'   => 'error: ' . $result->get_error_message(),
				'terms'  => '',
				'images' => '',
			] : [
				'ID'     => $post_id,
				'title'  => get_the_title( $post_id ),
				'meta'   => count( $result['meta'] ),
				'terms'  => implode( ' ', array_map( fn( $key, $count ) => "{$key}:{$count}", array_keys( $result['terms'] ), $result['terms'] ) ),
				'images' => $result['images'],
			];
		}

		WP_CLI::log( sprintf( 'Movies to migrate: %d', count( $rows ) ) );
		if ( $rows ) {
			WP_CLI\Utils\format_items( 'table', $rows, [ 'ID', 'title', 'meta', 'terms', 'images' ] );
		}
	}

	/**
	 * Print the migration state.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $state Migration state.
	 */
	private function status( array $state ) {

		foreach ( (array) ( $state['failed'] ?? [] ) as $post_id => $message ) {
			WP_CLI::warning( sprintf( 'Movie %d: %s', $post_id, $message ) );
		}

		$settings = Settings_Migrator::get_instance();
		foreach ( (array) ( $state['report'] ?? [] ) as $entry ) {
			WP_CLI::log( sprintf( '[%s] %s', implode( ', ', $entry['keys'] ), $settings->label( $entry['id'] ) ) );
			if ( '' !== $entry['snippet'] ) {
				WP_CLI::log( $entry['snippet'] );
			}
		}

		$message = sprintf( '%d of %d movies migrated, %d failed.', (int) $state['done'], (int) $state['total'], count( (array) $state['failed'] ) );
		if ( empty( $state['finished'] ) || ! empty( $state['failed'] ) ) {
			WP_CLI::warning( $message );
		} else {
			WP_CLI::success( $message );
		}
	}
}
