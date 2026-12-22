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
use WPMovieLibrary\Settings;
use WPMovieLibrary\TMDb\Images;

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
	 * Card themes: the 3.0 card, then the 2017-19 headbox layouts.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const THEMES = [ 'card', 'poster', 'tabs', 'tabs-boxed', 'sheet', 'vintage' ];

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
	 *     @type bool   $linked     Whether the title links to the movie, for lists
	 *                              of cards. Default false.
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

		$args = wp_parse_args( $args, [ 'heading' => 2, 'attributes' => 'class="wpmovielibrary-card"', 'cast' => 10, 'linked' => false ] );

		$composition = Composition::get_instance();
		if ( $composition->is_rendering( $post->ID ) ) {
			return '';
		}
		if ( Composition::THEME === $this->theme() ) {
			wp_enqueue_style( 'wpmovielibrary' );
			return $composition->render( $post, $args );
		}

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
		$full_cast   = $formatter->cast( $post->ID );

		$backdrops   = $this->images( $post->ID, 'backdrop' );
		$posters     = $this->images( $post->ID, 'poster' );

		$data = [
			'post_id'     => $post->ID,
			'attributes'  => (string) $args['attributes'],
			'heading'     => min( 6, max( 1, (int) $args['heading'] ) ),
			'title'       => $title,
			'linked'      => (bool) $args['linked'],
			'title_html'  => $args['linked'] ? '<a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ),
			'original'    => $original && $original !== $title ? $original : '',
			'year'        => $formatter->text( $post->ID, 'year' ),
			'tagline'     => $formatter->text( $post->ID, 'tagline' ),
			'rating'      => $rating ? $formatter->stars( $rating ) : '',
			'poster'      => has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, 'medium', [ 'class' => 'wpmovielibrary-card-poster-image', 'alt' => '' ] ) : '',
			'backdrop'    => $backdrop_id ? wp_get_attachment_image( $backdrop_id, 'large', false, [ 'class' => 'wpmovielibrary-card-backdrop-image', 'alt' => '', 'loading' => 'eager' ] ) : '',
			'meta'        => $meta,
			'overview'    => $formatter->html( $post->ID, 'overview' ),
			'cast'        => (int) $args['cast'] ? array_slice( $full_cast, 0, (int) $args['cast'] ) : $full_cast,
			'cast_total'  => count( $full_cast ),
			'details'     => $details,
			'backdrops'   => $backdrops,
			'posters'     => $posters,
			// Whether there is more to see than the card's own images.
			'more_images' => (bool) array_diff( [ ...$backdrops, ...$posters ], [ $backdrop_id, (int) get_post_thumbnail_id( $post ) ] ),
			'gallery'     => [ $this, 'gallery' ],
			'slides'      => $backdrop_id ? $this->slides( $post->ID, array_values( array_diff( $backdrops, [ $backdrop_id ] ) ) ) : '',
		];

		$theme = $this->theme();

		// Everything the other themes show besides the card's own data.
		if ( 'card' !== $theme ) {
			$id    = $post->ID;
			$data += [
				'field'        => static fn( string $key, array $field_args = [] ) : string => $formatter->html( $id, $key, $field_args ),
				'label'        => static fn( string $key ) : string => $formatter->label( $key ),
				'row'          => fn( string $key, string $label = '', array $field_args = [] ) : string => $this->row( $id, $key, $label, $field_args ),
				'icon'         => [ $this, 'icon' ],
				'rating_value' => $rating ? ( 10 === $formatter->rating_scale() ? number_format_i18n( $rating * 2 ) : number_format_i18n( $rating, 1 ) ) : '',
				'rating_scale' => $formatter->rating_scale(),
				'full_cast'    => $full_cast,
				'link'         => (string) get_permalink( $post ),
			];
			wp_enqueue_script( 'wpmovielibrary-card' );
		}

		$data['attributes'] = preg_replace( '/class="/', 'class="is-theme-' . esc_attr( $theme ) . ' ', $data['attributes'], 1 );

		wp_enqueue_style( 'wpmovielibrary' );

		$templates = [ 'card' => 'card', 'tabs-boxed' => 'card-tabs' ];

		return $this->template( $templates[ $theme ] ?? 'card-' . $theme, $data );
	}

	/**
	 * The card theme: the `display.theme` setting, filtered.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return string One of `THEMES`.
	 */
	public function theme() : string {

		/**
		 * Filters the movie card theme.
		 *
		 * @since 3.0.0
		 *
		 * @param string $theme card, poster, tabs, tabs-boxed, sheet,
		 *                      vintage, or custom (the user's composition).
		 */
		$theme = (string) apply_filters( 'wpmovielibrary/card/theme', (string) Settings::get_instance()->get( 'display.theme' ) );

		if ( Composition::THEME === $theme ) {
			$composition = Composition::get_instance();
			return $composition->id() && ! $composition->is_rendering() ? $theme : 'card';
		}

		return in_array( $theme, self::THEMES, true ) ? $theme : 'card';
	}

	/**
	 * A movie's images of a type, in the media library.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $type    poster or backdrop.
	 *
	 * @return int[] Attachment IDs.
	 */
	private function images( int $post_id, string $type ) : array {

		$ids = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_parent'    => $post_id,
			'meta_key'       => Images::TYPE_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- images of one movie
			'meta_value'     => $type, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- images of one movie
			'fields'         => 'ids',
			'posts_per_page' => 100,
			'orderby'        => 'menu_order ID',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		] );

		$ids = array_map( 'intval', $ids );
		_prime_post_caches( $ids, false );

		return $ids;
	}

	/**
	 * The backdrops shown after the movie's own (`display.slideshow`), on
	 * the page of the movie only.
	 *
	 * In a `<template>`: nothing is loaded before `card.js` shows them, or
	 * without it.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int   $post_id Movie post ID.
	 * @param int[] $ids     Attachment IDs of the other backdrops.
	 *
	 * @return string HTML, empty without a slideshow.
	 */
	private function slides( int $post_id, array $ids ) : string {

		/**
		 * Filters whether the backdrops of a movie page are shown in turn.
		 *
		 * @since 3.0.0
		 *
		 * @param bool $slideshow The `display.slideshow` setting.
		 * @param int  $post_id   Movie post ID.
		 */
		$slideshow = apply_filters( 'wpmovielibrary/card/slideshow', (bool) Settings::get_instance()->get( 'display.slideshow' ), $post_id );
		if ( ! $slideshow || ! $ids || ! is_singular( 'movie' ) || get_queried_object_id() !== $post_id || ! in_array( $this->theme(), [ 'card', 'poster', 'vintage' ], true ) ) {
			return '';
		}

		/**
		 * Filters the number of backdrops shown after the movie's own.
		 *
		 * @since 3.0.0
		 *
		 * @param int $count Number of backdrops. Default 4.
		 */
		$count  = max( 1, (int) apply_filters( 'wpmovielibrary/card/slides', 4 ) );
		$images = array_map(
			static fn( $id ) => wp_get_attachment_image( $id, 'large', false, [ 'class' => 'wpmovielibrary-card-backdrop-image', 'alt' => '', 'loading' => false ] ),
			array_slice( $ids, 0, $count )
		);

		wp_enqueue_script( 'wpmovielibrary-card' );

		return '<template data-wpmovielibrary-slides>' . implode( '', $images ) . '</template>';
	}

	/**
	 * A list of images linked to their full size.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int[]  $ids   Attachment IDs.
	 * @param string $type  poster or backdrop.
	 * @param string $class Class of the list.
	 *
	 * @return string HTML, empty without images.
	 */
	public function gallery( array $ids, string $type, string $class = '' ) : string {

		$items = '';
		$total = count( $ids );
		foreach ( array_values( $ids ) as $i => $id ) {
			$alt = 'poster' === $type
				/* translators: 1: position, 2: number of posters */
				? sprintf( __( 'Poster %1$s of %2$s', 'wpmovielibrary' ), number_format_i18n( $i + 1 ), number_format_i18n( $total ) )
				/* translators: 1: position, 2: number of backdrops */
				: sprintf( __( 'Backdrop %1$s of %2$s', 'wpmovielibrary' ), number_format_i18n( $i + 1 ), number_format_i18n( $total ) );

			$link = $this->image_link( $id, 'medium', [ 'alt' => $alt, 'loading' => 'lazy' ] );
			if ( '' !== $link ) {
				$items .= '<li>' . $link . '</li>';
			}
		}

		return '' === $items ? '' : '<ul class="' . esc_attr( trim( "wpmovielibrary-images is-{$type}s {$class}" ) ) . '">' . $items . '</ul>';
	}

	/**
	 * An image linked to its full size, opened in the lightbox
	 * (`public/assets/js/gallery.js`).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int          $id         Attachment ID.
	 * @param string|int[] $size       Size of the image shown.
	 * @param array        $attributes Attributes of the image shown.
	 *
	 * @return string HTML, empty when the image does not exist.
	 */
	public function image_link( int $id, $size, array $attributes = [] ) : string {

		$image = wp_get_attachment_image( $id, $size, false, $attributes );
		$full  = wp_get_attachment_image_src( $id, 'full' );
		if ( '' === $image || ! $full ) {
			return '';
		}

		/**
		 * Filters whether movie images open in the plugin's lightbox.
		 *
		 * Turned off, they are plain links to the image files, for a theme
		 * or a plugin with its own lightbox.
		 *
		 * @since 3.0.0
		 *
		 * @param bool $lightbox Open images in the lightbox. Default true.
		 */
		if ( ! apply_filters( 'wpmovielibrary/display/lightbox', true ) ) {
			return sprintf( '<a href="%s">%s</a>', esc_url( $full[0] ), $image );
		}

		wp_enqueue_script( 'wpmovielibrary-gallery' );

		return sprintf(
			'<a href="%1$s" data-wpmovielibrary-image data-width="%2$d" data-height="%3$d" data-srcset="%4$s">%5$s</a>',
			esc_url( $full[0] ),
			(int) $full[1],
			(int) $full[2],
			esc_attr( (string) wp_get_attachment_image_srcset( $id, 'full' ) ),
			$image
		);
	}

	/**
	 * A labelled value, empty when the movie has none.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int    $post_id    Movie post ID.
	 * @param string $key        Formatter key.
	 * @param string $label      Label, default the key's.
	 * @param array  $field_args Formatter arguments.
	 *
	 * @return string HTML.
	 */
	public function row( int $post_id, string $key, string $label = '', array $field_args = [] ) : string {

		$formatter = Formatter::get_instance();
		$value     = $formatter->html( $post_id, $key, $field_args );
		if ( '' === $value ) {
			return '';
		}

		return sprintf(
			'<div class="wpmovielibrary-field is-%1$s"><span class="wpmovielibrary-field-label">%2$s</span> <span class="wpmovielibrary-field-value">%3$s</span></div>',
			esc_attr( sanitize_html_class( $key ) ),
			esc_html( '' !== $label ? $label : $formatter->label( $key ) ),
			wp_kses_post( $value )
		);
	}

	/**
	 * An inline SVG icon, decorative.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $name home, details, cast, images, overview, meta, star,
	 *                     chevron.
	 *
	 * @return string
	 */
	public function icon( string $name ) : string {

		$paths = [
			'home'     => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 9.5V20h5v-5.5h3V20h5V9.5"/>',
			'details'  => '<path d="M4 7h16v10H4z"/><path d="M8 7v10M4 10.5h4M4 13.5h4"/><path d="M11 11h6M11 14h4"/>',
			'cast'     => '<path d="M4 5c3 1 6 1 9 0v6c0 3-2 5-4.5 5S4 14 4 11z"/><path d="M7 9h.01M10 9h.01M6.8 12.2c1 .8 2.4.8 3.4 0"/><path d="M14 8c2 .6 4 .6 6 0v6c0 3-2 5-4.5 5-1 0-1.9-.3-2.6-.9"/><path d="M15.5 12h.01M18.5 12h.01M15.8 15.6c.9-.6 2-.6 2.9 0"/>',
			'images'   => '<path d="M3 6h14v11H3z"/><path d="M7 3h14v11"/><path d="m3 15 4-4 3 3 2-2 5 5"/>',
			'overview' => '<path d="M5 17c0-4 1-7 5-9M5 17h4v-4H5M14 17c0-4 1-7 5-9M14 17h4v-4h-4"/>',
			'meta'     => '<path d="M4 5h16M4 10h16M4 15h10M4 20h7"/>',
			'star'     => '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z" fill="currentColor"/>',
			'chevron'  => '<path d="m6 9 6 6 6-6"/>',
		];

		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}

		return '<svg class="wpmovielibrary-icon is-' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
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
