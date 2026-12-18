<?php
/**
 * Define the movie card.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Registrars\Post_Meta;

/**
 * The movie card: the front-end rendering of the movie block, injected
 * before the content of movies without the block (2.1's headbox).
 *
 * One layout: backdrop, poster, title, tagline, rating; a list of meta
 * (`wpmovielibrary/card/meta`), the overview, the cast and the details
 * (`wpmovielibrary/card/details`).
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Card {

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Card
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
	 * @return Card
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
	 * Render a movie's card.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int   $post_id Movie post ID.
	 * @param array $args {
	 *     @type int    $heading    Title heading level. Default 2.
	 *     @type string $attributes Wrapper attributes (block supports), escaped.
	 *     @type int    $cast       Most actors shown. Default 10.
	 * }
	 *
	 * @return string HTML, empty when the movie cannot be shown.
	 */
	public function render( int $post_id, array $args = [] ) : string {

		$formatter = Formatter::get_instance();
		$post      = $formatter->movie( $post_id );
		if ( ! $post ) {
			return '';
		}

		$args = wp_parse_args( $args, [ 'heading' => 2, 'attributes' => 'class="wpmovielibrary-card"', 'cast' => 10 ] );

		/**
		 * Filters the meta listed on the movie card, in order.
		 *
		 * Any key the formatter knows: 2.1 meta keys (`producer`,
		 * `production_countries`, `budget`…), taxonomies (`genres`,
		 * `collection`…) and 3.0 meta.
		 *
		 * @since 3.0.0
		 *
		 * @param string[] $keys Meta keys.
		 */
		$meta_keys = (array) apply_filters( 'wpmovielibrary/card/meta', [ 'director', 'release_date', 'runtime', 'genres', 'certification' ] );

		/**
		 * Filters the details shown on the movie card, in order.
		 *
		 * @since 3.0.0
		 *
		 * @param string[] $keys Detail keys: status, media, format, language,
		 *                       subtitles.
		 */
		$detail_keys = (array) apply_filters( 'wpmovielibrary/card/details', [ 'status', 'media' ] );

		$meta = [];
		foreach ( $meta_keys as $key ) {
			$value = $formatter->html( $post->ID, (string) $key );
			if ( '' !== $value ) {
				$meta[] = [ 'key' => sanitize_html_class( $key ), 'label' => $formatter->label( (string) $key ), 'value' => $value ];
			}
		}

		$details = [];
		foreach ( $detail_keys as $key ) {
			foreach ( $formatter->items( $post->ID, (string) $key ) as $item ) {
				$details[] = [ 'key' => sanitize_html_class( $key ), 'label' => $formatter->label( (string) $key ), 'value' => $item['name'], 'url' => $item['url'] ?? '' ];
			}
		}

		$backdrop_id = (int) get_post_meta( $post->ID, Post_Meta::key( 'backdrop_id' ), true );
		$title       = $formatter->text( $post->ID, 'title' );
		$original    = $formatter->text( $post->ID, 'original_title' );
		$rating      = (float) get_post_meta( $post->ID, Post_Meta::key( 'rating' ), true );

		$data = [
			'post_id'     => $post->ID,
			'attributes'  => (string) $args['attributes'],
			'heading'     => min( 6, max( 1, (int) $args['heading'] ) ),
			'title'       => $title,
			'original'    => $original && $original !== $title ? $original : '',
			'year'        => $formatter->text( $post->ID, 'year' ),
			'tagline'     => $formatter->text( $post->ID, 'tagline' ),
			'rating'      => $rating ? $formatter->stars( $rating ) : '',
			'poster'      => has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, 'medium', [ 'class' => 'wpmovielibrary-card-poster-image', 'alt' => '' ] ) : '',
			'backdrop'    => $backdrop_id ? wp_get_attachment_image( $backdrop_id, 'large', false, [ 'class' => 'wpmovielibrary-card-backdrop-image', 'alt' => '', 'loading' => 'eager' ] ) : '',
			'meta'        => $meta,
			'overview'    => $formatter->html( $post->ID, 'overview' ),
			'cast'        => $formatter->cast( $post->ID, (int) $args['cast'] ),
			'cast_total'  => count( $formatter->cast( $post->ID ) ),
			'details'     => $details,
		];

		wp_enqueue_style( 'wpmovielibrary' );

		return $this->template( 'card', $data );
	}

	/**
	 * Render a public template.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $name Template name, from `public/templates/`.
	 * @param array  $data Template variables.
	 *
	 * @return string
	 */
	public function template( string $name, array $data ) : string {

		$file = WPMOLY_PATH . 'public/templates/' . sanitize_file_name( $name ) . '.php';
		if ( ! is_readable( $file ) ) {
			return '';
		}

		ob_start();
		( static function ( string $__file, array $__data ) {
			extract( $__data, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- template variables
			include $__file;
		} )( $file, $data );

		return (string) ob_get_clean();
	}
}
