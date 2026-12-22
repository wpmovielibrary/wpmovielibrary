<?php
/**
 * Define the card composition class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Block;
use WP_Block_Patterns_Registry;
use WP_Post;
use WPMovieLibrary\Settings;

/**
 * The user's own movie card (`display.theme` = `custom`): a synced pattern
 * (`wp_block` post, `display.composition`) made in the block editor from a
 * starter the plugin gives, rendered for each movie in place of the card
 * template. Without it (deleted, in the trash), the site shows the default
 * card.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Composition {

	/**
	 * Card style of the composition, beside `Card::THEMES`.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const THEME = 'custom';

	/**
	 * Pattern a new composition starts from (`config/patterns.php`).
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const STARTER = 'wpmovielibrary/movie-card';

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Composition
	 */
	private static $_instance = null;

	/**
	 * Movies whose composition is being rendered, by ID.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var bool[]
	 */
	private array $rendering = [];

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
	 * @return Composition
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
	private function init() {}

	/**
	 * The composition.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return int Pattern post ID, 0 when there is none to show.
	 */
	public function id() : int {

		$id = (int) Settings::get_instance()->get( 'display.composition' );

		return $id && 'wp_block' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/**
	 * Create the composition from the starter, unless there is one. The
	 * card style is not changed: the user chooses it once the card is ready.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return int Pattern post ID, 0 on failure.
	 */
	public function create() : int {

		$id = $this->id();
		if ( $id ) {
			return $id;
		}

		$starter = WP_Block_Patterns_Registry::get_instance()->get_registered( self::STARTER );
		$type    = get_post_type_object( 'wp_block' );
		if ( ! $starter || ! $type || ! current_user_can( $type->cap->publish_posts ) ) {
			return 0;
		}

		$id = wp_insert_post( [
			'post_type'    => 'wp_block',
			'post_status'  => 'publish',
			'post_title'   => __( 'My movie card', 'wpmovielibrary' ),
			'post_content' => wp_slash( $starter['content'] ),
		] );
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}

		Settings::get_instance()->update( [ 'display.composition' => $id ] );

		return $id;
	}

	/**
	 * Whether the composition of any movie is being rendered. A card shown
	 * inside (a movie grid, the movie's own content) takes the default
	 * style, so that compositions never nest.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Only this movie's, 0 for any.
	 *
	 * @return bool
	 */
	public function is_rendering( int $post_id = 0 ) : bool {

		return $post_id ? isset( $this->rendering[ $post_id ] ) : (bool) $this->rendering;
	}

	/**
	 * Render a movie with the composition.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_Post $post Movie.
	 * @param array   $args `attributes`, `heading` and `linked`, see
	 *                      `Card::render()`.
	 *
	 * @return string HTML.
	 */
	public function render( WP_Post $post, array $args ) : string {

		$composition = get_post( $this->id() );
		if ( ! $composition ) {
			return '';
		}

		$blocks   = $this->adapt( parse_blocks( $composition->post_content ), (int) $args['heading'], (bool) $args['linked'] );
		$previous = $GLOBALS['post'] ?? null;
		$output   = '';

		$this->rendering[ $post->ID ] = true;

		// Some core blocks (Title) read the current post, not their context.
		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- put back below, as core's Post Template block does.
		$GLOBALS['post'] = $post;
		setup_postdata( $post );
		try {
			foreach ( $blocks as $block ) {
				$output .= ( new WP_Block( $block, [ 'postId' => $post->ID, 'postType' => $post->post_type ] ) )->render();
			}
		} finally {
			unset( $this->rendering[ $post->ID ] );
			$GLOBALS['post'] = $previous;
			if ( $previous instanceof WP_Post ) {
				setup_postdata( $previous );
			}
		}
		// phpcs:enable

		$attributes = preg_replace( '/class="/', 'class="is-theme-' . self::THEME . ' ', (string) $args['attributes'], 1 );

		return '<article ' . $attributes . '>' . $output . '</article>';
	}

	/**
	 * Fit the title and poster to where the card is shown: the title is the
	 * page heading where the page has no other, and neither links a movie
	 * page to itself.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array[] $blocks  Parsed blocks.
	 * @param int     $heading Heading level of the card's title.
	 * @param bool    $linked  Whether the card is in a list.
	 *
	 * @return array[]
	 */
	private function adapt( array $blocks, int $heading, bool $linked ) : array {

		foreach ( $blocks as &$block ) {
			if ( 'core/post-title' === $block['blockName'] && 1 === $heading ) {
				$block['attrs']['level'] = 1;
			}
			if ( ! $linked && in_array( $block['blockName'], [ 'core/post-title', 'core/post-featured-image' ], true ) ) {
				$block['attrs']['isLink'] = false;
			}
			$block['innerBlocks'] = $this->adapt( $block['innerBlocks'], $heading, $linked );
		}

		return $blocks;
	}
}
