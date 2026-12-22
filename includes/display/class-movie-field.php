<?php
/**
 * Define the movie field class.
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
 * The movie data block (`wpmovielibrary/movie-field`): one piece of data of
 * the movie around it, for the card composition, movie templates and
 * Query Loops. Prints nothing when the movie has no value. Title and poster
 * have their core blocks (Title, Featured Image).
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Movie_Field {

	/**
	 * Data the block can show, in the order of its choices: `backdrop`, then
	 * `Formatter` keys.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const FIELDS = [ 'rating', 'year', 'release_date', 'runtime', 'director', 'writer', 'author', 'photography', 'composer', 'editor', 'producer', 'executive_producer', 'production_design', 'art_direction', 'costume_design', 'casting_director', 'cast', 'genres', 'overview', 'tagline', 'backdrop', 'original_title', 'certification', 'collection', 'status', 'media', 'format', 'language', 'subtitles', 'production_countries', 'production_companies', 'spoken_languages', 'tmdb_rating' ];

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Movie_Field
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
	 * @return Movie_Field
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
	 * The block's choices, for the editor.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array[] `key` and `label` of each piece of data.
	 */
	public function choices() : array {

		return array_map( fn( $key ) => [ 'key' => $key, 'label' => $this->label( $key ) ], self::FIELDS );
	}

	/**
	 * Render the block.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $attributes Block attributes (`blocks/movie-field/block.json`).
	 * @param int   $post_id    Movie post ID, from the block's context.
	 *
	 * @return string Empty outside a movie, or without a value.
	 */
	public function render( array $attributes, int $post_id ) : string {

		$key       = (string) ( $attributes['field'] ?? 'rating' );
		$formatter = Formatter::get_instance();
		if ( ! in_array( $key, self::FIELDS, true ) || ! $formatter->movie( $post_id ) ) {
			return '';
		}

		if ( 'backdrop' === $key ) {
			$backdrop = (int) get_post_meta( $post_id, Post_Meta::key( 'backdrop_id' ), true );
			$value    = $backdrop ? wp_get_attachment_image( $backdrop, 'large', false, [ 'alt' => '' ] ) : '';
		} else {
			$args = [ 'links' => ! isset( $attributes['links'] ) || $attributes['links'] ];
			if ( 'cast' === $key ) {
				$args['count'] = 10;
			}
			$value = wp_kses_post( $formatter->html( $post_id, $key, $args ) );
		}
		if ( '' === $value ) {
			return '';
		}

		$label = ! empty( $attributes['showLabel'] ) && 'backdrop' !== $key
			? '<span class="wpmovielibrary-field-label">' . esc_html( $this->label( $key ) ) . '</span> '
			: '';

		return '<div ' . get_block_wrapper_attributes( [ 'class' => 'is-field-' . $key ] ) . '>' . $label . $value . '</div>';
	}

	/**
	 * The name of a piece of data.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key Key, among `FIELDS`.
	 *
	 * @return string
	 */
	private function label( string $key ) : string {

		return 'backdrop' === $key ? __( 'Backdrop', 'wpmovielibrary' ) : Formatter::get_instance()->label( $key );
	}
}
