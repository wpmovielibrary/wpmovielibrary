<?php
/**
 * Define the admin bar menu.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's menu in the admin bar, on both sides, as in 2.1: the
 * library, then a group for movies and one for the plugin itself.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Admin_Bar {

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Admin_Bar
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
	 * Get the instance of this class, insantiating it if it doesn't exist
	 * yet.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @return Admin_Bar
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

		// After core's "New" menu (70).
		add_action( 'admin_bar_menu',        [ $this, 'menu' ], 80 );
		add_action( 'wp_enqueue_scripts',    [ $this, 'style' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'style' ] );
	}

	/**
	 * Menu items, for the current user.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return array[] `add_node()` arguments, groups included.
	 */
	private function items() : array {

		$movie   = get_post_type_object( 'movie' );
		$manage  = current_user_can( 'manage_options' );
		$library = $manage ? admin_url( 'admin.php?page=wpmovielibrary' ) : admin_url( 'edit.php?post_type=movie' );

		$items = [
			[
				'id'    => 'wpmovielibrary',
				'title' => '<span class="ab-icon" aria-hidden="true"></span><span class="ab-label">' . esc_html__( 'My Movie Library', 'wpmovielibrary' ) . '</span>',
				'href'  => $library,
			],
			[
				'parent' => 'wpmovielibrary',
				'id'     => 'wpmovielibrary-dashboard',
				'title'  => esc_html__( 'Dashboard', 'wpmovielibrary' ),
				'href'   => admin_url( 'admin.php?page=wpmovielibrary' ),
				'can'    => $manage,
			],
			[
				'parent' => 'wpmovielibrary',
				'id'     => 'wpmovielibrary-movies',
				'group'  => true,
				'meta'   => [ 'class' => 'ab-sub-secondary' ],
			],
			[
				'parent' => 'wpmovielibrary-movies',
				'id'     => 'wpmovielibrary-all-movies',
				'title'  => esc_html( $movie->labels->all_items ),
				'href'   => admin_url( 'edit.php?post_type=movie' ),
			],
			[
				'parent' => 'wpmovielibrary-movies',
				'id'     => 'wpmovielibrary-new-movie',
				'title'  => esc_html( $movie->labels->add_new_item ),
				'href'   => admin_url( 'post-new.php?post_type=movie' ),
				'can'    => current_user_can( $movie->cap->create_posts ),
			],
			[
				'parent' => 'wpmovielibrary-movies',
				'id'     => 'wpmovielibrary-import',
				'title'  => esc_html__( 'Import Movies', 'wpmovielibrary' ),
				'href'   => admin_url( 'admin.php?page=wpmovielibrary-importer' ),
				'can'    => $manage,
			],
			[
				'parent' => 'wpmovielibrary',
				'id'     => 'wpmovielibrary-plugin',
				'group'  => true,
				'meta'   => [ 'class' => 'ab-sub-secondary' ],
			],
			[
				'parent' => 'wpmovielibrary-plugin',
				'id'     => 'wpmovielibrary-settings',
				'title'  => esc_html__( 'Settings', 'wpmovielibrary' ),
				'href'   => admin_url( 'admin.php?page=wpmovielibrary-settings' ),
				'can'    => $manage,
			],
			[
				'parent' => 'wpmovielibrary-plugin',
				'id'     => 'wpmovielibrary-about',
				'title'  => esc_html__( 'About', 'wpmovielibrary' ),
				'href'   => admin_url( 'admin.php?page=wpmovielibrary-about' ),
			],
		];

		/**
		 * Filter the admin bar menu items.
		 *
		 * @since 3.0.0
		 *
		 * @param array[] $items `WP_Admin_Bar::add_node()` arguments; `group`
		 *                       true adds a group, `can` false leaves the item out.
		 */
		$items = (array) apply_filters( 'wpmovielibrary/admin_bar/items', $items );

		return array_values( array_filter( $items, static fn( $item ) => is_array( $item ) && ( $item['can'] ?? true ) ) );
	}

	/**
	 * Add the menu to the admin bar, for users who can edit movies.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param \WP_Admin_Bar $admin_bar Admin bar.
	 */
	public function menu( $admin_bar ) {

		$movie = get_post_type_object( 'movie' );
		if ( ! $movie || ! current_user_can( $movie->cap->edit_posts ) ) {
			return;
		}

		foreach ( $this->items() as $item ) {
			$group = ! empty( $item['group'] );
			unset( $item['group'], $item['can'] );

			if ( $group ) {
				$admin_bar->add_group( $item );
			} else {
				$admin_bar->add_node( $item );
			}
		}
	}

	/**
	 * Menu icon: the logo mark as a mask, coloured as the other admin bar
	 * icons; and the plugin group on the menu's own background, as in 2.1,
	 * only the movies group standing out. Inline on core's admin bar stylesheet, so it loads with the
	 * admin bar only.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function style() {

		if ( ! is_admin_bar_showing() ) {
			return;
		}

		$icon = 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( WPMOLY_PATH . 'admin/assets/images/menu-icon.svg' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.

		wp_add_inline_style( 'admin-bar', sprintf(
			'#wpadminbar #wp-admin-bar-wpmovielibrary .ab-icon:before{content:"";display:block;width:20px;height:20px;margin-top:2px;background-color:currentColor;-webkit-mask:url("%1$s") center/contain no-repeat;mask:url("%1$s") center/contain no-repeat}#wpadminbar .quicklinks #wp-admin-bar-wpmovielibrary-plugin{background:none}',
			$icon
		) );
	}
}
