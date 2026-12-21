<?php
/**
 * WPMovieLibrary 3.0 announcement.
 *
 * Tells administrators that version 3.0 is coming, checks what on the site
 * depends on version 2.1, and keeps automatic updates from installing 3.0
 * where that dependency makes the update risky.
 *
 * @package   WPMovieLibrary
 * @author    Charlie MERLAND <charlie@caercam.org>
 * @license   GPL-3.0
 * @link      https://www.caercam.org/
 * @copyright 2026 CaerCam.org
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPMOLY_Upgrade_30' ) ) :

	class WPMOLY_Upgrade_30 {

		/**
		 * Administrator's choice about the automatic update to 3.0:
		 * 'allow' or 'block'; none follows the detection.
		 *
		 * @var    string
		 */
		const CHOICE = 'wpmoly_30_auto_update';

		/**
		 * Cached site check.
		 *
		 * @var    string
		 */
		const CHECK = 'wpmoly_30_readiness';

		/**
		 * User meta: the short notice was dismissed.
		 *
		 * @var    string
		 */
		const DISMISSED = 'wpmoly_30_notice_dismissed';

		/**
		 * Contents using the shortcodes from which the update is risky.
		 *
		 * @var    int
		 */
		const SHORTCODE_THRESHOLD = 10;

		/**
		 * Distinct 2.1 functions, classes and hooks in custom code from
		 * which the update is risky.
		 *
		 * @var    int
		 */
		const API_THRESHOLD = 3;

		/**
		 * Requirements of version 3.0.
		 *
		 * @var    string
		 */
		const PHP_REQUIRED = '8.1';
		const WP_REQUIRED  = '6.7';

		/**
		 * Singleton.
		 *
		 * @var    WPMOLY_Upgrade_30
		 */
		private static $instance = null;

		/**
		 * Whether the short notice was printed on this page.
		 *
		 * @var    bool
		 */
		private $short_notice = false;

		/**
		 * Singleton.
		 *
		 * @since    2.1.5.2
		 *
		 * @return   WPMOLY_Upgrade_30
		 */
		public static function get_instance() {

			if ( null === self::$instance ) {
				self::$instance = new self;
			}

			return self::$instance;
		}

		/**
		 * Register hooks. Automatic updates also run from cron, outside
		 * the admin: their filter is always registered.
		 *
		 * @since    2.1.5.2
		 */
		private function __construct() {

			add_filter( 'auto_update_plugin', array( $this, 'auto_update' ), 99, 2 );
			add_action( 'switch_theme', array( $this, 'forget' ) );
			add_action( 'upgrader_process_complete', array( $this, 'forget' ) );

			if ( ! is_admin() ) {
				return;
			}

			add_action( 'admin_notices', array( $this, 'notices' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
			add_action( 'after_plugin_row_' . WPMOLY_PLUGIN, array( $this, 'plugin_row' ), 10, 2 );
			add_action( 'in_plugin_update_message-' . WPMOLY_PLUGIN, array( $this, 'update_message' ), 10, 2 );
			add_action( 'wp_ajax_wpmoly_30_dismiss', array( $this, 'dismiss' ) );
			add_action( 'admin_post_wpmoly_30_choice', array( $this, 'choose' ) );
			add_action( 'admin_post_wpmoly_30_recheck', array( $this, 'recheck' ) );
		}

		/**
		 * Keep automatic updates from installing 3.0 where it is risky.
		 *
		 * The update itself stays offered: the administrator installs it
		 * by hand when ready.
		 *
		 * @since    2.1.5.2
		 *
		 * @param    bool|null    $update Whether to update.
		 * @param    object       $item   Update offer.
		 *
		 * @return   bool|null
		 */
		public function auto_update( $update, $item ) {

			if ( ! is_object( $item ) || ! isset( $item->plugin ) || WPMOLY_PLUGIN !== $item->plugin ) {
				return $update;
			}

			if ( empty( $item->new_version ) || version_compare( (string) $item->new_version, '3.0', '<' ) ) {
				return $update;
			}

			return $this->blocked() ? false : $update;
		}

		/**
		 * Whether automatic updates must not install 3.0.
		 *
		 * @since    2.1.5.2
		 *
		 * @return   bool
		 */
		public function blocked() {

			$choice = get_option( self::CHOICE );
			if ( 'allow' === $choice ) {
				return false;
			}
			if ( 'block' === $choice ) {
				return true;
			}

			$risks = $this->risks( $this->check() );

			/**
			 * Filter whether automatic updates may install version 3.0.
			 *
			 * @since    2.1.5.2
			 *
			 * @param    bool     $blocked True when risks were found.
			 * @param    array    $risks   Risks found.
			 */
			return (bool) apply_filters( 'wpmoly_block_auto_update_30', ! empty( $risks ), $risks );
		}

		/**
		 * Whether automatic updates are on for the plugin.
		 *
		 * @since    2.1.5.2
		 *
		 * @return   bool
		 */
		public function auto_updates_on() {

			if ( function_exists( 'wp_is_auto_update_enabled_for_type' ) && ! wp_is_auto_update_enabled_for_type( 'plugin' ) ) {
				return false;
			}

			if ( in_array( WPMOLY_PLUGIN, (array) get_site_option( 'auto_update_plugins', array() ), true ) ) {
				return true;
			}

			// Turned on by code (host, other plugin), whatever the setting.
			$item = (object) array( 'plugin' => WPMOLY_PLUGIN, 'slug' => 'wpmovielibrary', 'new_version' => WPMOLY_VERSION );

			return true === apply_filters( 'auto_update_plugin', null, $item );
		}

		/**
		 * What on the site depends on version 2.1, cached for 12 hours.
		 *
		 * @since    2.1.5.2
		 *
		 * @param    bool    $refresh Check again.
		 *
		 * @return   array
		 */
		public function check( $refresh = false ) {

			$check = $refresh ? false : get_transient( self::CHECK );
			if ( is_array( $check ) ) {
				return $check;
			}

			$check = array(
				'php'        => PHP_VERSION,
				'wp'         => get_bloginfo( 'version' ),
				'overrides'  => $this->overrides(),
				'api'        => $this->api(),
				'shortcodes' => $this->shortcodes(),
				'widgets'    => $this->widgets(),
			);

			set_transient( self::CHECK, $check, 12 * HOUR_IN_SECONDS );

			return $check;
		}

		/**
		 * Forget the cached check (theme switched, code updated).
		 *
		 * @since    2.1.5.2
		 */
		public function forget() {

			delete_transient( self::CHECK );
		}

		/**
		 * Risks that justify keeping automatic updates from installing 3.0.
		 *
		 * @since    2.1.5.2
		 *
		 * @param    array    $check Site check.
		 *
		 * @return   array    Risk keys.
		 */
		public function risks( $check ) {

			$risks = array();
			if ( ! empty( $check['overrides'] ) ) {
				$risks[] = 'overrides';
			}
			if ( ! empty( $check['api']['names'] ) && count( $check['api']['names'] ) >= self::API_THRESHOLD ) {
				$risks[] = 'api';
			}
			if ( ! empty( $check['shortcodes'] ) && $check['shortcodes'] >= self::SHORTCODE_THRESHOLD ) {
				$risks[] = 'shortcodes';
			}

			return $risks;
		}

		/**
		 * Whether this site can run version 3.0.
		 *
		 * @since    2.1.5.2
		 *
		 * @param    array    $check Site check.
		 *
		 * @return   bool
		 */
		private function compatible( $check ) {

			return version_compare( $check['php'], self::PHP_REQUIRED, '>=' ) && version_compare( $check['wp'], self::WP_REQUIRED, '>=' );
		}

		/**
		 * Theme folders: the active theme and its parent.
		 *
		 * @since    2.1.5.2
		 *
		 * @return   array
		 */
		private function theme_folders() {

			return array_unique( array( get_stylesheet_directory(), get_template_directory() ) );
		}

		/**
		 * PHP files of a folder, at most 2000.
		 *
		 * @since    2.1.5.2
		 *
		 * @param    string    $folder Folder.
		 * @param    string    $skip   Subfolder to leave out.
		 *
		 * @return   array
		 */
		private function php_files( $folder, $skip = '' ) {

			$files = array();
			if ( ! is_dir( $folder ) ) {
				return $files;
			}

			try {
				$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $folder, FilesystemIterator::SKIP_DOTS ) );
				foreach ( $iterator as $file ) {
					$path = wp_normalize_path( $file->getPathname() );
					if ( 'php' !== strtolower( $file->getExtension() ) || preg_match( '#/(vendor|node_modules)/#', $path ) ) {
						continue;
					}
					if ( '' !== $skip && 0 === strpos( $path, trailingslashit( wp_normalize_path( $skip ) ) ) ) {
						continue;
					}
					$files[] = $path;
					if ( count( $files ) >= 2000 ) {
						break;
					}
				}
			} catch ( Exception $e ) {
				return $files;
			}

			return $files;
		}

		/**
		 * Template overrides: 2.1 read its templates from a
		 * `wpmovielibrary` folder of the theme, 3.0 does not.
		 *
		 * @since    2.1.5.2
		 *
		 * @return   array    Files, relative to the themes folder.
		 */
		private function overrides() {

			$files = array();
			foreach ( $this->theme_folders() as $theme ) {
				foreach ( $this->php_files( trailingslashit( $theme ) . 'wpmovielibrary' ) as $file ) {
					$files[] = basename( $theme ) . substr( $file, strlen( wp_normalize_path( $theme ) ) );
				}
			}
			sort( $files );

			return $files;
		}

		/**
		 * 2.1 functions, classes and hooks used by the theme and by
		 * must-use plugins.
		 *
		 * @since    2.1.5.2
		 *
		 * @return   array    `names` found, `files` using them.
		 */
		private function api() {

			// Folder => label in the notice.
			$folders = array();
			foreach ( $this->theme_folders() as $theme ) {
				$folders[ $theme ] = basename( $theme );
			}
			if ( defined( 'WPMU_PLUGIN_DIR' ) ) {
				$folders[ WPMU_PLUGIN_DIR ] = 'mu-plugins';
			}

			$names = array();
			$files = array();
			foreach ( $folders as $folder => $label ) {
				foreach ( $this->php_files( $folder, trailingslashit( $folder ) . 'wpmovielibrary' ) as $file ) {
					if ( filesize( $file ) > MB_IN_BYTES ) {
						continue;
					}
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file, read only.
					$code = (string) file_get_contents( $file );
					if ( preg_match_all( '/\b(wpmoly_[a-z0-9_]+|WPMOLY_[A-Za-z0-9_]+)\b/', $code, $matches ) ) {
						$names   = array_merge( $names, $matches[1] );
						$files[] = $label . substr( $file, strlen( wp_normalize_path( $folder ) ) );
					}
				}
			}

			$names = array_values( array_unique( $names ) );
			sort( $names );
			sort( $files );

			return array( 'names' => $names, 'files' => $files );
		}

		/**
		 * Contents using the plugin's shortcodes: they all start with
		 * `[movie`.
		 *
		 * @since    2.1.5.2
		 *
		 * @return   int
		 */
		private function shortcodes() {

			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one count, cached with the check.
			return (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status IN ('publish','private','future','draft','pending') AND post_type NOT IN ('revision','nav_menu_item') AND post_content LIKE %s",
				'%' . $wpdb->esc_like( '[movie' ) . '%'
			) );
		}

		/**
		 * The plugin's widgets placed in sidebars.
		 *
		 * @since    2.1.5.2
		 *
		 * @return   int
		 */
		private function widgets() {

			$count = 0;
			foreach ( (array) get_option( 'sidebars_widgets', array() ) as $sidebar => $widgets ) {
				if ( 'wp_inactive_widgets' === $sidebar || ! is_array( $widgets ) ) {
					continue;
				}
				foreach ( $widgets as $widget ) {
					if ( preg_match( '/^(wpmoly|wpmovielibrary)-/', (string) $widget ) ) {
						$count++;
					}
				}
			}

			return $count;
		}

		/**
		 * Whether the current screen belongs to the plugin, or is the
		 * WordPress dashboard: the full notice shows there.
		 *
		 * @since    2.1.5.2
		 *
		 * @return   bool
		 */
		private function full_screen() {

			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen ) {
				return false;
			}

			return 'dashboard' === $screen->id
				|| 'movie' === $screen->post_type
				|| in_array( $screen->taxonomy, array( 'collection', 'genre', 'actor' ), true )
				|| false !== strpos( $screen->id, 'wpmovielibrary' );
		}

		/**
		 * URL of the full notice: the plugin's dashboard.
		 *
		 * @since    2.1.5.2
		 *
		 * @return   string
		 */
		private function details_url() {

			return admin_url( 'admin.php?page=wpmovielibrary' );
		}

		/**
		 * Print the notices: the full one on the dashboard and the
		 * plugin's screens, a short dismissible one elsewhere.
		 *
		 * @since    2.1.5.2
		 */
		public function notices() {

			if ( ! current_user_can( 'update_plugins' ) ) {
				return;
			}

			$screen = get_current_screen();
			if ( $screen && in_array( $screen->id, array( 'plugins', 'plugins-network', 'update-core', 'update-core-network' ), true ) ) {
				return;
			}

			// The welcome page shows it in its content: about.css hides notices.
			if ( $screen && false !== strpos( $screen->id, 'wpmovielibrary-about' ) ) {
				return;
			}

			if ( $this->full_screen() ) {
				$this->full_notice();
				return;
			}

			if ( get_user_meta( get_current_user_id(), self::DISMISSED, true ) ) {
				return;
			}

			$this->short_notice = true;
			printf(
				'<div class="notice notice-info is-dismissible wpmoly-30-notice"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
				esc_html__( 'wpMovieLibrary 3.0 is coming.', 'wpmovielibrary' ),
				esc_html__( 'A major update, with a new movie editor, importer and dashboard.', 'wpmovielibrary' ),
				esc_url( $this->details_url() ),
				esc_html__( 'See what changes and whether your site is ready', 'wpmovielibrary' )
			);
		}

		/**
		 * The full notice, inside the welcome page shown after updating.
		 *
		 * @since    2.1.5.2
		 */
		public function welcome() {

			if ( current_user_can( 'update_plugins' ) ) {
				$this->full_notice( 'wpmoly-30-notice-full wpmoly-30-welcome' );
			}
		}

		/**
		 * The full notice: what changes, what was found on the site, and
		 * what automatic updates will do.
		 *
		 * @since    2.1.5.2
		 *
		 * @param    string    $class Container classes.
		 */
		private function full_notice( $class = 'notice notice-warning wpmoly-30-notice-full' ) {

			$check  = $this->check();
			$risks  = $this->risks( $check );
			$items  = $this->findings( $check );
			$choice = get_option( self::CHOICE );

			echo '<div class="' . esc_attr( $class ) . '">';
			echo '<h2>' . esc_html__( 'wpMovieLibrary 3.0 is coming', 'wpmovielibrary' ) . '</h2>';
			echo '<p>' . esc_html__( 'Version 3.0 is a major update: new movie editor, importer and dashboard, and a new way of storing movies. Your library is migrated automatically, without changing anything version 2.1 stored: you can go back to 2.1.5 if needed.', 'wpmovielibrary' ) . '</p>';
			echo '<p><strong>' . esc_html__( 'Before updating, back up your site; after updating, check the pages that show your movies.', 'wpmovielibrary' ) . '</strong></p>';

			echo '<p>' . esc_html__( 'What this site uses of version 2.1:', 'wpmovielibrary' ) . '</p><ul class="ul-disc">';
			foreach ( $items as $item ) {
				echo '<li>' . wp_kses( $item, array( 'code' => array(), 'strong' => array() ) ) . '</li>';
			}
			echo '</ul>';

			echo '<p>' . wp_kses( $this->auto_update_status( $check, $risks, $choice ), array( 'strong' => array() ) ) . '</p>';

			echo '<p>';
			if ( $this->auto_updates_on() || 'block' === $choice ) {
				if ( $this->blocked() ) {
					$this->choice_link( 'allow', __( 'Let automatic updates install version 3.0', 'wpmovielibrary' ) );
				} else {
					$this->choice_link( 'block', __( 'Do not install version 3.0 automatically', 'wpmovielibrary' ) );
				}
			}
			if ( $choice ) {
				$this->choice_link( 'auto', __( 'Let the check above decide', 'wpmovielibrary' ) );
			}
			printf(
				'<a class="button" href="%s">%s</a>',
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wpmoly_30_recheck' ), 'wpmoly_30_recheck' ) ),
				esc_html__( 'Check again', 'wpmovielibrary' )
			);
			echo '</p></div>';
		}

		/**
		 * Lines of the site check, HTML (code and strong only).
		 *
		 * @since    2.1.5.2
		 *
		 * @param    array    $check Site check.
		 *
		 * @return   array
		 */
		private function findings( $check ) {

			$items = array();

			if ( ! $this->compatible( $check ) ) {
				$items[] = sprintf(
					/* translators: 1: PHP version, 2: WordPress version, 3: PHP version required, 4: WordPress version required. */
					esc_html__( 'This site runs PHP %1$s and WordPress %2$s: version 3.0 needs PHP %3$s and WordPress %4$s, and will not be offered until they are updated.', 'wpmovielibrary' ),
					esc_html( $check['php'] ),
					esc_html( $check['wp'] ),
					self::PHP_REQUIRED,
					self::WP_REQUIRED
				);
			}

			if ( ! empty( $check['overrides'] ) ) {
				$items[] = '<strong>' . sprintf(
					/* translators: %s: template files. */
					esc_html__( 'Your theme overrides wpMovieLibrary templates (%s): version 3.0 does not use them, movies will show in the 3.0 layout.', 'wpmovielibrary' ),
					'<code>' . implode( '</code>, <code>', array_map( 'esc_html', array_slice( $check['overrides'], 0, 5 ) ) ) . '</code>' . ( count( $check['overrides'] ) > 5 ? '…' : '' )
				) . '</strong>';
			}

			if ( ! empty( $check['api']['names'] ) ) {
				$line = sprintf(
					/* translators: 1: function, class or hook names, 2: files. */
					esc_html__( 'Your theme or custom code uses wpMovieLibrary 2.1 functions or hooks (%1$s, in %2$s). Version 3.0 keeps the main ones in compatibility mode; check these pages after the update.', 'wpmovielibrary' ),
					'<code>' . implode( '</code>, <code>', array_map( 'esc_html', array_slice( $check['api']['names'], 0, 6 ) ) ) . '</code>' . ( count( $check['api']['names'] ) > 6 ? '…' : '' ),
					'<code>' . implode( '</code>, <code>', array_map( 'esc_html', array_slice( $check['api']['files'], 0, 3 ) ) ) . '</code>' . ( count( $check['api']['files'] ) > 3 ? '…' : '' )
				);
				$items[] = count( $check['api']['names'] ) >= self::API_THRESHOLD ? '<strong>' . $line . '</strong>' : $line;
			}

			if ( ! empty( $check['shortcodes'] ) ) {
				$line = sprintf(
					/* translators: %s: number of posts and pages. */
					esc_html( _n( '%s post or page uses wpMovieLibrary shortcodes. Version 3.0 keeps them, with a new look.', '%s posts and pages use wpMovieLibrary shortcodes. Version 3.0 keeps them, with a new look.', (int) $check['shortcodes'], 'wpmovielibrary' ) ),
					number_format_i18n( (int) $check['shortcodes'] )
				);
				$items[] = (int) $check['shortcodes'] >= self::SHORTCODE_THRESHOLD ? '<strong>' . $line . '</strong>' : $line;
			}

			if ( ! empty( $check['widgets'] ) ) {
				$items[] = sprintf(
					/* translators: %s: number of widgets. */
					esc_html( _n( '%s wpMovieLibrary widget is placed in your sidebars. Version 3.0 keeps it, with a new look.', '%s wpMovieLibrary widgets are placed in your sidebars. Version 3.0 keeps them, with a new look.', (int) $check['widgets'], 'wpmovielibrary' ) ),
					number_format_i18n( (int) $check['widgets'] )
				);
			}

			if ( empty( $check['overrides'] ) && empty( $check['api']['names'] ) && empty( $check['shortcodes'] ) && empty( $check['widgets'] ) ) {
				$items[] = esc_html__( 'Nothing found that depends on version 2.1 beyond your movies themselves.', 'wpmovielibrary' );
			}

			return $items;
		}

		/**
		 * What automatic updates will do, HTML (strong only).
		 *
		 * @since    2.1.5.2
		 *
		 * @param    array     $check  Site check.
		 * @param    array     $risks  Risks found.
		 * @param    string    $choice Administrator's choice.
		 *
		 * @return   string
		 */
		private function auto_update_status( $check, $risks, $choice ) {

			if ( ! $this->compatible( $check ) ) {
				return esc_html__( 'Version 3.0 will not be installed on this site, automatically or not, until PHP and WordPress meet its requirements.', 'wpmovielibrary' );
			}

			if ( ! $this->auto_updates_on() ) {
				return esc_html__( 'Automatic updates are off for wpMovieLibrary: you will choose when to install version 3.0.', 'wpmovielibrary' );
			}

			if ( $this->blocked() ) {
				$why = 'block' === $choice
					? esc_html__( 'as you chose', 'wpmovielibrary' )
					: esc_html__( 'because of what was found above', 'wpmovielibrary' );
				return '<strong>' . sprintf(
					/* translators: %s: reason, eg. "as you chose". */
					esc_html__( 'Automatic updates are on for wpMovieLibrary, but they will not install version 3.0 on this site, %s: you will install it by hand, when ready.', 'wpmovielibrary' ),
					$why
				) . '</strong>';
			}

			return '<strong>' . esc_html__( 'Automatic updates are on for wpMovieLibrary: version 3.0 will be installed automatically when it is released.', 'wpmovielibrary' ) . '</strong>';
		}

		/**
		 * Print a link that records the administrator's choice.
		 *
		 * @since    2.1.5.2
		 *
		 * @param    string    $choice 'allow', 'block' or 'auto'.
		 * @param    string    $label  Link text.
		 */
		private function choice_link( $choice, $label ) {

			printf(
				'<a class="button" href="%s">%s</a> ',
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wpmoly_30_choice&choice=' . $choice ), 'wpmoly_30_choice' ) ),
				esc_html( $label )
			);
		}

		/**
		 * Record the administrator's choice.
		 *
		 * @since    2.1.5.2
		 */
		public function choose() {

			check_admin_referer( 'wpmoly_30_choice' );
			if ( ! current_user_can( 'update_plugins' ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'wpmovielibrary' ), 403 );
			}

			$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';
			if ( in_array( $choice, array( 'allow', 'block' ), true ) ) {
				update_option( self::CHOICE, $choice, false );
			} else {
				delete_option( self::CHOICE );
			}

			wp_safe_redirect( wp_get_referer() ? wp_get_referer() : $this->details_url() );
			exit;
		}

		/**
		 * Check the site again.
		 *
		 * @since    2.1.5.2
		 */
		public function recheck() {

			check_admin_referer( 'wpmoly_30_recheck' );
			if ( ! current_user_can( 'update_plugins' ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'wpmovielibrary' ), 403 );
			}

			$this->check( true );

			wp_safe_redirect( wp_get_referer() ? wp_get_referer() : $this->details_url() );
			exit;
		}

		/**
		 * Remember that the user dismissed the short notice.
		 *
		 * @since    2.1.5.2
		 */
		public function dismiss() {

			check_ajax_referer( 'wpmoly_30_dismiss' );
			if ( current_user_can( 'update_plugins' ) ) {
				update_user_meta( get_current_user_id(), self::DISMISSED, 1 );
			}

			wp_send_json_success();
		}

		/**
		 * Script saving the dismissal of the short notice.
		 *
		 * @since    2.1.5.2
		 */
		public function enqueue() {

			if ( ! current_user_can( 'update_plugins' ) || get_user_meta( get_current_user_id(), self::DISMISSED, true ) ) {
				return;
			}

			wp_add_inline_script(
				'common',
				sprintf(
					'jQuery( document ).on( "click", ".wpmoly-30-notice .notice-dismiss", function() { jQuery.post( ajaxurl, { action: "wpmoly_30_dismiss", _ajax_nonce: %s } ); } );',
					wp_json_encode( wp_create_nonce( 'wpmoly_30_dismiss' ) )
				)
			);
		}

		/**
		 * A row under the plugin in the plugins table.
		 *
		 * @since    2.1.5.2
		 *
		 * @param    string    $file Plugin file.
		 * @param    array     $data Plugin data.
		 */
		public function plugin_row( $file, $data ) {

			if ( ! current_user_can( 'update_plugins' ) ) {
				return;
			}

			$check = $this->check();
			if ( ! $this->compatible( $check ) ) {
				$status = esc_html__( 'This site does not meet its requirements yet (PHP 8.1, WordPress 6.7).', 'wpmovielibrary' );
			} elseif ( ! $this->auto_updates_on() ) {
				$status = esc_html__( 'Automatic updates are off: you will choose when to install it.', 'wpmovielibrary' );
			} elseif ( $this->blocked() ) {
				$status = esc_html__( 'Automatic updates will not install it on this site: you will install it by hand.', 'wpmovielibrary' );
			} else {
				$status = esc_html__( 'Automatic updates will install it when it is released.', 'wpmovielibrary' );
			}

			$columns = 4;
			$table   = _get_list_table( 'WP_Plugins_List_Table' );
			if ( $table ) {
				$columns = $table->get_column_count();
			}

			$active = is_plugin_active( $file ) ? ' active' : '';

			printf(
				'<tr class="plugin-update-tr%1$s"><td colspan="%2$d" class="plugin-update colspanchange"><div class="notice inline notice-warning notice-alt"><p><strong>%3$s</strong> %4$s %5$s <a href="%6$s">%7$s</a></p></div></td></tr>',
				esc_attr( $active ),
				(int) $columns,
				esc_html__( 'wpMovieLibrary 3.0 is coming.', 'wpmovielibrary' ),
				esc_html__( 'A major update; your library is migrated without losing anything from version 2.1.', 'wpmovielibrary' ),
				$status, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				esc_url( $this->details_url() ),
				esc_html__( 'Check whether your site is ready', 'wpmovielibrary' )
			);
		}

		/**
		 * Added to "There is a new version" when 3.0 is offered.
		 *
		 * @since    2.1.5.2
		 *
		 * @param    array     $data     Plugin data.
		 * @param    object    $response Update offer.
		 */
		public function update_message( $data, $response ) {

			if ( ! is_object( $response ) || empty( $response->new_version ) || version_compare( (string) $response->new_version, '3.0', '<' ) ) {
				return;
			}

			printf(
				' <strong>%s</strong> <a href="%s">%s</a>',
				esc_html__( 'Major update: back up your site first.', 'wpmovielibrary' ),
				esc_url( $this->details_url() ),
				esc_html__( 'Check whether your site is ready', 'wpmovielibrary' )
			);
		}
	}

endif;
