<?php
/**
 * Define the 2.1 shortcodes.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Query;
use WPMovieLibrary\Migration\Legacy;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;
use WPMovieLibrary\TMDb\Images;

/**
 * The 13 shortcodes of 2.1 and their aliases, with their 2.1 attributes,
 * rendered from 3.0 data. Pages and posts written for 2.1 keep working.
 *
 * Dropped with the 2.1 archive pages: the grid menu and view switcher of
 * `[movie_grid]` (`menu`, `view`); 2.1's ratings out of 10.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Shortcodes {

	/**
	 * Aliases of `[movie_meta]`: tag → key.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const META_ALIASES = [ 'movie_director', 'movie_overview', 'movie_title', 'movie_original_title', 'movie_production', 'movie_country', 'movie_language', 'movie_lang', 'movie_producer', 'movie_photography', 'movie_composer', 'movie_author', 'movie_writer', 'movie_tagline', 'movie_certification', 'movie_budget', 'movie_revenue', 'movie_imdb_id', 'movie_tmdb_id', 'movie_adult', 'movie_homepage' ];

	/**
	 * Aliases of `[movie_detail]`.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const DETAIL_ALIASES = [ 'movie_media', 'movie_status', 'movie_languages', 'movie_subtitles', 'movie_format' ];

	/**
	 * Paginated lists met so far in the request: their position, by key.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var int[]
	 */
	private array $lists = [];

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Shortcodes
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
	 * @return Shortcodes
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

		add_action( 'init', [ $this, 'register' ] );
		add_filter( 'query_vars', [ $this, 'query_vars' ] );
		add_filter( 'posts_clauses', [ $this, 'sort_clauses' ], 10, 2 );
	}

	/**
	 * Register the shortcodes.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register() {

		$shortcodes = [
			'movie_grid'               => 'movie_grid',
			'movies'                   => 'movies',
			'movie'                    => 'movie',
			'movie_meta'               => 'meta',
			'movie_runtime'            => 'runtime',
			'movie_release_date'       => 'release_date',
			'movie_date'               => 'release_date',
			'movie_local_release_date' => 'release_date',
			'movie_actors'             => 'actors',
			'movie_cast'               => 'actors',
			'movie_casting'            => 'actors',
			'movie_genres'             => 'genres',
			'movie_poster'             => 'poster',
			'movie_images'             => 'images',
			'movie_pictures'           => 'images',
			'movie_photos'             => 'images',
			'movie_posters'            => 'images',
			'movie_rating'             => 'rating',
			'movie_detail'             => 'detail',
		];

		foreach ( self::META_ALIASES as $tag ) {
			$shortcodes[ $tag ] = 'meta';
		}
		foreach ( self::DETAIL_ALIASES as $tag ) {
			$shortcodes[ $tag ] = 'detail';
		}

		foreach ( $shortcodes as $tag => $method ) {
			add_shortcode( $tag, [ $this, $method ] );
		}
	}

	/**
	 * `_page`: the page of a paginated `[movies]` list, as in 2.1.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string[] $vars Public query vars.
	 *
	 * @return string[]
	 */
	public function query_vars( $vars ) {

		$vars[] = '_page';

		return $vars;
	}

	/**
	 * The page variable of the next paginated list of the request, and
	 * the page it asks for.
	 *
	 * The first list reads `_page`, as in 2.1 (its links keep working);
	 * the next ones `_page2`, `_page3`…, so that two lists on one page do
	 * not turn their pages together. Lists are told apart by a key (their
	 * attributes): content rendered twice in a request (an excerpt, meta
	 * tags) gives each list the same variable again.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key What identifies the list in the page.
	 *
	 * @return array Variable name and page number (1 or more).
	 */
	public function page_var( string $key ) : array {

		if ( ! isset( $this->lists[ $key ] ) ) {
			$this->lists[ $key ] = count( $this->lists ) + 1;
		}
		$index = $this->lists[ $key ];
		if ( 1 === $index ) {
			return [ '_page', max( 1, (int) get_query_var( '_page' ) ) ];
		}

		$var = '_page' . $index;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a page number, read only.
		return [ $var, max( 1, absint( wp_unslash( $_GET[ $var ] ?? 1 ) ) ) ];
	}

	/**
	 * The page links of a paginated list.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $var   Page variable, from `page_var()`.
	 * @param int    $page  Current page.
	 * @param int    $total Number of pages.
	 *
	 * @return string Empty for a single page.
	 */
	public function page_links( string $var, int $page, int $total ) : string {

		if ( 2 > $total ) {
			return '';
		}

		$links = paginate_links( [
			'base'    => add_query_arg( $var, '%#%' ),
			'format'  => '',
			'current' => $page,
			'total'   => $total,
			'type'    => 'list',
		] );

		return '<nav class="wpmovielibrary-pagination" aria-label="' . esc_attr__( 'Pages', 'wpmovielibrary' ) . '">' . wp_kses_post( (string) $links ) . '</nav>';
	}

	/**
	 * `[movie_grid]`: a poster grid.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 *
	 * @return string
	 */
	public function movie_grid( $atts ) {

		$atts = shortcode_atts( [
			'order'      => 'DESC',
			'orderby'    => 'date',
			'number'     => '',
			'columns'    => 5,
			'rows'       => 4,
			'letter'     => '',
			'category'   => '',
			'tag'        => '',
			'collection' => '',
			'genre'      => '',
			'actor'      => '',
			'meta'       => '',
			'detail'     => '',
			'value'      => '',
			'title'      => 'true',
			'rating'     => 'false',
		], $this->atts( $atts ), 'movie_grid' );

		// 2.1 declared `genre` twice: a genre filter, then a flag showing
		// the genres, which won. Accept both.
		$show_genres = in_array( strtolower( (string) $atts['genre'] ), [ 'true', 'yes', '1', 'false', 'no', '0' ], true );
		if ( $show_genres ) {
			$show_genres   = $this->bool( $atts['genre'] );
			$atts['genre'] = '';
		}

		$columns = max( 1, min( 8, (int) $atts['columns'] ) );
		$number  = '' !== $atts['number'] ? (int) $atts['number'] : $columns * max( 1, (int) $atts['rows'] );

		$args = $this->query_args( $atts, $number );

		if ( '' !== $atts['meta'] && '' !== $atts['value'] ) {
			$args = $this->filter_by( $args, (string) $atts['meta'], (string) $atts['value'] );
		} elseif ( '' !== $atts['detail'] && '' !== $atts['value'] ) {
			$args = $this->filter_by( $args, (string) $atts['detail'], (string) $atts['value'] );
		}

		$letter = mb_strtoupper( mb_substr( sanitize_text_field( (string) $atts['letter'] ), 0, 1 ) );
		$where  = null;
		if ( '' !== $letter ) {
			$where = static function ( $sql, $query ) use ( $letter ) {
				global $wpdb;
				if ( $query->get( 'wpmovielibrary_letter' ) ) {
					$sql .= $wpdb->prepare( " AND {$wpdb->posts}.post_title LIKE %s", $wpdb->esc_like( $letter ) . '%' );
				}
				return $sql;
			};
			$args['wpmovielibrary_letter'] = true;
			add_filter( 'posts_where', $where, 10, 2 );
		}

		$query = new WP_Query( $args );

		if ( $where ) {
			remove_filter( 'posts_where', $where, 10 );
		}

		return $this->movie_list( $query, [
			'class'   => 'is-grid has-' . $columns . '-columns' . $this->legacy( 'block movies' ),
			'poster'  => 'medium',
			'title'   => $this->bool( $atts['title'] ),
			'meta'    => $show_genres ? [ 'genres' ] : [],
			'details' => $this->bool( $atts['rating'] ) ? [ 'rating' ] : [],
		] );
	}

	/**
	 * `[movies]`: a list of movies.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 *
	 * @return string
	 */
	public function movies( $atts ) {

		$atts = shortcode_atts( [
			'collection' => '',
			'genre'      => '',
			'actor'      => '',
			'order'      => 'desc',
			'orderby'    => 'date',
			'count'      => 4,
			'poster'     => 'medium',
			'meta'       => '',
			'details'    => '',
			'paginate'   => 'false',
		], $this->atts( $atts ), 'movies' );

		$count    = (int) $atts['count'];
		$paginate = $this->bool( $atts['paginate'] );
		[ $var, $page ] = $paginate ? $this->page_var( 'movies:' . wp_json_encode( $atts ) ) : [ '_page', 1 ];

		$args          = $this->query_args( $atts, $count );
		$args['paged'] = $page;
		if ( ! $paginate ) {
			$args['no_found_rows'] = true;
		}

		$query  = new WP_Query( $args );
		$output = $this->movie_list( $query, [
			'poster'  => $this->size( (string) $atts['poster'] ),
			'meta'    => $this->keys( (string) $atts['meta'] ),
			'details' => $this->keys( (string) $atts['details'] ),
		] );

		if ( $paginate && 0 < $count ) {
			$output .= $this->page_links( $var, $page, (int) $query->max_num_pages );
		}

		return $output;
	}

	/**
	 * `[movie]`: one movie with its poster, meta and details.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 *
	 * @return string
	 */
	public function movie( $atts ) {

		$atts = shortcode_atts( [
			'id'      => null,
			'title'   => null,
			'poster'  => 'medium',
			'meta'    => 'director|runtime|release_date|genres|actors|overview',
			'details' => 'media|status|rating',
		], $this->atts( $atts ), 'movie' );

		$post = Formatter::get_instance()->movie( $atts['id'], $atts['title'] );
		if ( ! $post ) {
			return '';
		}

		$query = new WP_Query( [ 'post_type' => 'movie', 'p' => $post->ID, 'post_status' => 'any', 'no_found_rows' => true ] );

		return $this->movie_list( $query, [
			'class'   => 'is-single',
			'poster'  => $this->size( (string) $atts['poster'] ),
			'meta'    => $this->keys( (string) $atts['meta'] ),
			'details' => $this->keys( (string) $atts['details'] ),
		] );
	}

	/**
	 * `[movie_meta]` and its aliases (`[movie_director]`, `[movie_title]`…).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 * @param string|null  $content Content.
	 * @param string       $tag  Shortcode tag.
	 *
	 * @return string
	 */
	public function meta( $atts, $content = null, $tag = '' ) {

		$atts = shortcode_atts( [ 'id' => null, 'title' => null, 'key' => '', 'label' => 'true' ], $this->atts( $atts ), 'movie_meta' );
		if ( 'movie_meta' !== $tag ) {
			$atts['key'] = substr( $tag, 6 );
		}

		// 2.1 meta aliases: "language" is the spoken languages here.
		$key = (string) $atts['key'];
		if ( in_array( $key, [ 'language', 'lang' ], true ) ) {
			$key = 'spoken_languages';
		}

		return $this->value( $atts, $key, [] );
	}

	/**
	 * `[movie_runtime]`.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 *
	 * @return string
	 */
	public function runtime( $atts ) {

		$atts = shortcode_atts( [ 'id' => null, 'title' => null, 'format' => '', 'label' => 'true' ], $this->atts( $atts ), 'movie_runtime' );

		$post = Formatter::get_instance()->movie( $atts['id'], $atts['title'] );
		if ( $post && '' !== (string) $atts['format'] ) {
			$minutes = (int) get_post_meta( $post->ID, Post_Meta::key( 'runtime' ), true );
			if ( ! $minutes ) {
				return '';
			}
			// 2.1 formats were PHP time formats ("G \h i \m\i\n").
			return $this->wrap( 'runtime', $this->bool( $atts['label'] ), esc_html( gmdate( (string) $atts['format'], $minutes * 60 ) ) );
		}

		return $this->value( $atts, 'runtime', [] );
	}

	/**
	 * `[movie_release_date]`, `[movie_date]`, `[movie_local_release_date]`.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 * @param string|null  $content Content.
	 * @param string       $tag  Shortcode tag.
	 *
	 * @return string
	 */
	public function release_date( $atts, $content = null, $tag = '' ) {

		$atts = shortcode_atts( [ 'id' => null, 'title' => null, 'format' => '', 'label' => 'true' ], $this->atts( $atts ), $tag );
		$key  = 'movie_local_release_date' === $tag ? 'local_release_date' : 'release_date';

		return $this->value( $atts, $key, [ 'date_format' => (string) $atts['format'] ] );
	}

	/**
	 * `[movie_actors]`, `[movie_cast]`, `[movie_casting]`.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 *
	 * @return string
	 */
	public function actors( $atts ) {

		$atts = shortcode_atts( [ 'id' => null, 'title' => null, 'count' => 0, 'label' => 'true' ], $this->atts( $atts ), 'movie_actors' );

		return $this->value( $atts, 'cast', [ 'count' => (int) $atts['count'] ] );
	}

	/**
	 * `[movie_genres]`.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 *
	 * @return string
	 */
	public function genres( $atts ) {

		$atts = shortcode_atts( [ 'id' => null, 'title' => null, 'count' => 0, 'label' => 'true' ], $this->atts( $atts ), 'movie_genres' );

		return $this->value( $atts, 'genres', [ 'count' => (int) $atts['count'] ] );
	}

	/**
	 * `[movie_poster]`: the poster, linked to its full size.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 *
	 * @return string
	 */
	public function poster( $atts ) {

		$atts = shortcode_atts( [ 'id' => null, 'title' => null, 'size' => 'medium' ], $this->atts( $atts ), 'movie_poster' );

		$post = Formatter::get_instance()->movie( $atts['id'], $atts['title'] );
		if ( ! $post || ! has_post_thumbnail( $post ) ) {
			return '';
		}

		wp_enqueue_style( 'wpmovielibrary' );

		$id = (int) get_post_thumbnail_id( $post );

		return sprintf(
			'<div class="wpmovielibrary-poster%2$s"><a%3$s href="%1$s">%4$s</a></div>',
			esc_url( (string) wp_get_attachment_image_url( $id, 'full' ) ),
			esc_attr( $this->legacy( 'block ' . sanitize_html_class( (string) $atts['size'] ) . ' poster' ) ),
			'' === $this->legacy( '' ) ? '' : ' class="' . esc_attr( trim( $this->legacy( 'block ' . sanitize_html_class( (string) $atts['size'] ) . ' poster link' ) ) ) . '"',
			wp_get_attachment_image( $id, $this->size( (string) $atts['size'] ), false, [ 'alt' => get_the_title( $post ) ] )
		);
	}

	/**
	 * `[movie_images]` and its aliases: the movie's images.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 * @param string|null  $content Content.
	 * @param string       $tag  Shortcode tag.
	 *
	 * @return string
	 */
	public function images( $atts, $content = null, $tag = '' ) {

		$atts = shortcode_atts( [ 'id' => null, 'title' => null, 'size' => 'thumbnail', 'type' => 'all', 'count' => -1, 'label' => 'true' ], $this->atts( $atts ), 'movie_images' );
		if ( 'movie_images' !== $tag ) {
			$atts['type'] = substr( $tag, 6 );
		}

		$post = Formatter::get_instance()->movie( $atts['id'], $atts['title'] );
		if ( ! $post ) {
			return '';
		}

		// 2.1: "images" and "backdrops" are backdrops; "all" is every image
		// but the featured poster.
		$type = (string) $atts['type'];
		$args = [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_parent'    => $post->ID,
			'posts_per_page' => 0 < (int) $atts['count'] ? (int) $atts['count'] : 100,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		];
		if ( 'posters' === $type ) {
			$args['meta_query'] = [ [ 'key' => Images::TYPE_META_KEY, 'value' => 'poster' ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- images of one movie
		} elseif ( in_array( $type, [ 'images', 'backdrops', 'pictures', 'photos' ], true ) ) {
			$args['meta_query'] = [ [ 'key' => Images::TYPE_META_KEY, 'value' => 'backdrop' ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- images of one movie
		} else {
			$args['post__not_in'] = [ (int) get_post_thumbnail_id( $post ) ]; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- one attachment
			$args['post_mime_type'] = 'image';
		}

		$images = get_posts( $args );
		if ( ! $images ) {
			return '';
		}

		wp_enqueue_style( 'wpmovielibrary' );

		$items = '';
		foreach ( $images as $image ) {
			$link = Card::get_instance()->image_link( $image->ID, $this->size( (string) $atts['size'] ) );
			if ( '' === $link ) {
				continue;
			}
			$items .= sprintf(
				'<li%2$s>%1$s</li>',
				$link,
				'' === $this->legacy( '' ) ? '' : ' class="' . esc_attr( trim( $this->legacy( 'imported ' . sanitize_html_class( (string) $atts['size'] ) . ' image' ) ) ) . '"'
			);
		}

		return '<ul class="wpmovielibrary-images' . esc_attr( $this->legacy( sanitize_html_class( (string) $atts['size'] ) . ' images list' ) ) . '">' . $items . '</ul>';
	}

	/**
	 * `[movie_rating]`: the personal rating.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 *
	 * @return string
	 */
	public function rating( $atts ) {

		$atts = shortcode_atts( [ 'id' => null, 'title' => null, 'stars' => 'false', 'numbers' => 'false', 'raw' => 'true' ], $this->atts( $atts ), 'movie_rating' );

		$post = Formatter::get_instance()->movie( $atts['id'], $atts['title'] );
		if ( ! $post ) {
			return '';
		}

		$formatter = Formatter::get_instance();
		$rating    = (float) get_post_meta( $post->ID, Post_Meta::key( 'rating' ), true );
		$stars     = $this->bool( $atts['stars'] );
		$numbers   = $this->bool( $atts['numbers'] );

		if ( ! $stars && ! $numbers ) {
			if ( $this->bool( $atts['raw'] ) ) {
				return esc_html( $rating ? number_format_i18n( $rating, 1 ) : '' );
			}
			$stars = true;
		}

		wp_enqueue_style( 'wpmovielibrary' );

		$output = $stars ? $formatter->stars( $rating ) : '';
		if ( $numbers ) {
			$output .= ( $stars ? '&nbsp;&minus;&nbsp;' : '' ) . esc_html( $formatter->text( $post->ID, 'rating' ) );
		}

		// 2.1's block, on 2.1 sites.
		return '' === $this->legacy( '' ) ? $output : '<div class="wpmoly detail rating">' . $output . '</div>';
	}

	/**
	 * `[movie_detail]` and its aliases (`[movie_media]`, `[movie_status]`…).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string $atts Attributes.
	 * @param string|null  $content Content.
	 * @param string       $tag  Shortcode tag.
	 *
	 * @return string
	 */
	public function detail( $atts, $content = null, $tag = '' ) {

		$atts = shortcode_atts( [ 'id' => null, 'title' => null, 'key' => '', 'raw' => 'true' ], $this->atts( $atts ), 'movie_detail' );
		if ( 'movie_detail' !== $tag ) {
			$atts['key'] = substr( $tag, 6 );
		}

		$key = 'languages' === $atts['key'] ? 'language' : (string) $atts['key'];
		if ( 'rating' === $key ) {
			return $this->rating( [ 'id' => $atts['id'], 'title' => $atts['title'], 'raw' => $atts['raw'] ] );
		}
		if ( ! in_array( $key, [ 'status', 'media', 'format', 'language', 'subtitles' ], true ) ) {
			return '';
		}

		$post = Formatter::get_instance()->movie( $atts['id'], $atts['title'] );
		if ( ! $post ) {
			return '';
		}

		$raw  = $this->bool( $atts['raw'] );
		$html = Formatter::get_instance()->html( $post->ID, $key, [ 'links' => ! $raw ] );
		if ( $raw || '' === $html || '' === $this->legacy( '' ) ) {
			return $html;
		}

		// 2.1's labelled detail, on 2.1 sites.
		return '<div class="' . esc_attr( trim( $this->legacy( 'block ' . $key . ' label' ) ) ) . '"><span class="wpmoly shortcode item detail title">' . $html . '</span></div>';
	}

	/**
	 * Render one value of a movie, with its label.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array  $atts Attributes (`id`, `title`, `label`).
	 * @param string $key  Formatter key.
	 * @param array  $args Formatter arguments.
	 *
	 * @return string
	 */
	private function value( array $atts, string $key, array $args ) : string {

		$formatter = Formatter::get_instance();
		if ( '' === $key || ! $formatter->supports( $key ) ) {
			return '';
		}

		$post = $formatter->movie( $atts['id'] ?? null, $atts['title'] ?? null );
		if ( ! $post ) {
			return '';
		}

		$value = $formatter->html( $post->ID, $key, $args );
		if ( '' === $value ) {
			return '';
		}

		return $this->wrap( $key, $this->bool( $atts['label'] ?? 'true' ), $value );
	}

	/**
	 * Wrap a value, with its label when asked for.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key   Formatter key.
	 * @param bool   $label Show the label.
	 * @param string $value Escaped HTML value.
	 *
	 * @return string
	 */
	private function wrap( string $key, bool $label, string $value ) : string {

		// 2.1 classes, on 2.1 sites: `wpmoly shortcode item meta director value`.
		$item = $this->legacy( 'item ' . ( [ 'genres' => 'genre', 'cast' => 'actor' ][ $key ] ?? ( in_array( $key, [ 'status', 'media', 'language', 'subtitles', 'format' ], true ) ? 'detail ' : 'meta ' ) . sanitize_html_class( $key ) ) );

		$html = '';
		if ( $label ) {
			/* translators: %s: a movie field label, such as Director */
			$html  = '<span class="wpmovielibrary-value-label' . esc_attr( '' === $item ? '' : $item . ' title' ) . '">' . esc_html( sprintf( __( '%s:', 'wpmovielibrary' ), Formatter::get_instance()->label( $key ) ) ) . '</span> ';
			$value = '' === $item ? $value : '<span class="' . esc_attr( trim( $item ) . ' value' ) . '">' . $value . '</span>';
		}

		// As 2.1: a labelled value is a block, a bare value is inline.
		$tag   = $label ? 'div' : 'span';
		$class = 'wpmovielibrary-value is-' . sanitize_html_class( $key ) . ( $label ? $this->legacy( 'block' ) : ( '' === $item ? '' : $item . ' value' ) );

		return '<' . $tag . ' class="' . esc_attr( $class ) . '">' . $html . $value . '</' . $tag . '>';
	}

	/**
	 * 2.1 classes (`wpmoly shortcode …`), on sites that ran 2.1, where
	 * themes may style them.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $classes Classes after `wpmoly shortcode`.
	 *
	 * @return string Leading space included, or ''.
	 */
	private function legacy( string $classes ) : string {

		return false === get_option( Legacy::SETTINGS ) ? '' : ' wpmoly shortcode ' . $classes;
	}

	/**
	 * Render a list of movies (shortcodes and the movies widget).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_Query $query Movies.
	 * @param array    $args {
	 *     @type string   $class   Extra list class.
	 *     @type string   $poster  Poster size, '' for none.
	 *     @type bool     $title   Show titles. Default true.
	 *     @type string[] $meta    Meta keys.
	 *     @type string[] $details Detail keys (`rating` included).
	 *     @type bool     $numbers Show the rating as a number after the stars.
	 *     @type bool     $placeholder Give the movies without a poster a blank one,
	 *                             with their title when titles are not shown.
	 * }
	 *
	 * @return string
	 */
	public function movie_list( WP_Query $query, array $args ) : string {

		if ( ! $query->have_posts() ) {
			return '';
		}

		$args      = wp_parse_args( $args, [ 'id' => '', 'class' => '', 'item_class' => '', 'poster' => 'medium', 'title' => true, 'meta' => [], 'details' => [], 'numbers' => false, 'placeholder' => false ] );
		$formatter = Formatter::get_instance();
		$movies    = [];

		// Posters of the whole list in one query, not one per movie.
		if ( $args['poster'] ) {
			update_post_thumbnail_cache( $query );
		}

		foreach ( $query->posts as $post ) {
			$poster = $args['poster'] && has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, $args['poster'], [ 'alt' => '' ] ) : '';
			if ( '' === $poster && $args['poster'] && $args['placeholder'] ) {
				$poster = '<span class="wpmovielibrary-movie-no-poster">' . ( $args['title'] ? '' : esc_html( get_the_title( $post ) ) ) . '</span>';
			}

			// Title and poster only for a password-protected movie, as core lists do.
			$readable = null !== $formatter->movie( $post->ID );

			$meta = [];
			foreach ( $readable ? $args['meta'] : [] as $key ) {
				$value = $formatter->html( $post->ID, $key, 'cast' === $key ? [ 'count' => 5 ] : [] );
				if ( '' !== $value ) {
					$meta[] = [ 'key' => $key, 'label' => $formatter->label( $key ), 'value' => $value ];
				}
			}

			$details = [];
			foreach ( $readable ? $args['details'] : [] as $key ) {
				$value = 'rating' === $key ? $formatter->html( $post->ID, 'rating' ) : $formatter->html( $post->ID, $key, [ 'links' => false ] );
				if ( 'rating' === $key && '' !== $value && $args['numbers'] ) {
					$value .= ' <span class="wpmovielibrary-rating-number">' . esc_html( $formatter->text( $post->ID, 'rating' ) ) . '</span>';
				}
				if ( '' !== $value ) {
					$details[] = $value;
				}
			}

			$movies[] = [
				'id'      => $post->ID,
				'rating'  => $readable ? (float) get_post_meta( $post->ID, Post_Meta::key( 'rating' ), true ) : 0.0,
				'title'   => get_the_title( $post ),
				'url'     => get_permalink( $post ),
				'poster'  => $poster,
				'meta'    => $meta,
				'details' => $details,
			];
		}

		$class = trim( $args['class'] . ( '' === $args['poster'] ? ' has-no-poster' : '' ) );

		wp_enqueue_style( 'wpmovielibrary' );

		return Card::get_instance()->template( 'movies', [
			'movies'     => $movies,
			'id'         => (string) $args['id'],
			'class'      => $class,
			'item_class' => (string) $args['item_class'],
			'title'      => (bool) $args['title'],
		] );
	}

	/**
	 * Sort a movie query by a meta, keeping the movies without it.
	 *
	 * A `meta_key` sort is an inner join: unrated movies (every 2.1 movie
	 * never rated) or movies without a release date left the list. The
	 * query is marked here and sorted by `sort_clauses()`, with a left join
	 * on that meta; movies without it come last.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array  $args WP_Query arguments, `order` set.
	 * @param string $key  Unprefixed meta key.
	 * @param string $type `numeric` or `text`.
	 *
	 * @return array
	 */
	public function sort_by_meta( array $args, string $key, string $type ) : array {

		$args['wpmovielibrary_meta_sort'] = [ Post_Meta::key( $key ), 'numeric' === $type ? 'numeric' : 'text' ];
		unset( $args['orderby'], $args['meta_key'] );

		return $args;
	}

	/**
	 * Sort clauses of a query marked by `sort_by_meta()`, for
	 * `posts_clauses`.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string[] $clauses Query clauses.
	 * @param WP_Query $query   Query.
	 *
	 * @return string[]
	 */
	public function sort_clauses( $clauses, $query ) {

		$sort = $query->get( 'wpmovielibrary_meta_sort' );
		if ( ! is_array( $sort ) || 2 !== count( $sort ) ) {
			return $clauses;
		}

		global $wpdb;

		[ $key, $type ] = $sort;
		$order          = 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';
		$value          = 'numeric' === $type ? 'CAST( wpmovielibrary_meta_sort.meta_value AS DECIMAL(10,1) )' : 'wpmovielibrary_meta_sort.meta_value';

		$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} AS wpmovielibrary_meta_sort ON ( wpmovielibrary_meta_sort.post_id = {$wpdb->posts}.ID AND wpmovielibrary_meta_sort.meta_key = %s )", (string) $key );
		$clauses['orderby'] = "COALESCE( wpmovielibrary_meta_sort.meta_value, '' ) = '', {$value} {$order}, {$wpdb->posts}.post_title ASC";

		return $clauses;
	}

	/**
	 * Query arguments shared by `[movies]` and `[movie_grid]`.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $atts   Attributes.
	 * @param int   $number Movies per page, 0 or less for all.
	 *
	 * @return array
	 */
	private function query_args( array $atts, int $number ) : array {

		$args = [
			'post_type'           => 'movie',
			'post_status'         => 'publish',
			'posts_per_page'      => 0 < $number ? $number : -1,
			'order'               => 'ASC' === strtoupper( (string) $atts['order'] ) ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => true,
		];

		switch ( strtolower( (string) $atts['orderby'] ) ) {
			case 'title':
				$args['orderby'] = 'title';
				break;
			case 'rating':
				$args = $this->sort_by_meta( $args, 'rating', 'numeric' );
				break;
			case 'localdate':
				$args = $this->sort_by_meta( $args, 'local_release_date', 'text' );
				break;
			case 'release_date':
			case 'year':
				$args = $this->sort_by_meta( $args, 'release_date', 'text' );
				break;
			case 'rand':
			case 'random':
				$args['orderby'] = 'rand';
				break;
			default:
				$args['orderby'] = 'date';
		}

		$tax_query = [];
		// 2.1 collections held directors: a collection slug may now be a
		// director's.
		$filters = [
			'collection' => [ 'collection', 'director' ],
			'genre'      => [ 'genre' ],
			'actor'      => [ 'actor' ],
		];
		foreach ( $filters as $attribute => $keys ) {
			if ( empty( $atts[ $attribute ] ) ) {
				continue;
			}
			$slugs = array_map( 'sanitize_title', explode( ',', (string) $atts[ $attribute ] ) );
			$or    = [ 'relation' => 'OR' ];
			foreach ( $keys as $key ) {
				$or[] = [ 'taxonomy' => Taxonomies::name( $key ), 'field' => 'slug', 'terms' => $slugs ];
			}
			$tax_query[] = $or;
		}
		foreach ( [ 'category' => 'category', 'tag' => 'post_tag' ] as $attribute => $taxonomy ) {
			if ( ! empty( $atts[ $attribute ] ) ) {
				$tax_query[] = [ 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => array_map( 'sanitize_title', explode( ',', (string) $atts[ $attribute ] ) ) ];
			}
		}
		if ( $tax_query ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- filtering movies by term
		}

		return $args;
	}

	/**
	 * Filter a query by a 2.1 meta or detail value, as 2.1's
	 * `/movies/{key}/{value}/` URLs did.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array  $args  Query arguments.
	 * @param string $key   2.1 meta or detail key.
	 * @param string $value Value.
	 *
	 * @return array
	 */
	private function filter_by( array $args, string $key, string $value ) : array {

		$taxonomies = [ 'genres' => 'genre', 'genre' => 'genre', 'director' => 'director', 'cast' => 'actor', 'actors' => 'actor', 'actor' => 'actor', 'collection' => 'collection', 'status' => 'status', 'media' => 'media', 'format' => 'format', 'language' => 'language', 'subtitles' => 'subtitles' ];
		if ( isset( $taxonomies[ $key ] ) ) {
			$args['tax_query'][] = [ 'taxonomy' => Taxonomies::name( $taxonomies[ $key ] ), 'field' => 'slug', 'terms' => sanitize_title( $value ) ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- filtering movies by term
			return $args;
		}

		if ( 'rating' === $key ) {
			$args['meta_query'][] = [ 'key' => Post_Meta::key( 'rating' ), 'value' => (float) $value, 'type' => 'DECIMAL(3,1)' ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- filtering movies by rating
			return $args;
		}

		if ( in_array( $key, [ 'year', 'release_date', 'local_release_date', 'runtime', 'certification', 'original_language' ], true ) ) {
			$compare = in_array( $key, [ 'release_date', 'local_release_date' ], true ) ? 'LIKE' : '=';
			$args['meta_query'][] = [ 'key' => Post_Meta::key( $key ), 'value' => sanitize_text_field( $value ), 'compare' => $compare ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- filtering movies by meta
		}

		return $args;
	}

	/**
	 * Attributes as an array.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param mixed $atts Attributes.
	 *
	 * @return array
	 */
	private function atts( $atts ) : array {

		return is_array( $atts ) ? $atts : [];
	}

	/**
	 * A 2.1 boolean attribute.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param mixed $value Value.
	 *
	 * @return bool
	 */
	private function bool( $value ) : bool {

		return is_bool( $value ) ? $value : in_array( strtolower( (string) $value ), [ '1', 'true', 'yes', 'on' ], true );
	}

	/**
	 * A 2.1 list attribute ("director|runtime"), with 2.1 key names.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $value Value.
	 *
	 * @return string[]
	 */
	private function keys( string $value ) : array {

		$keys = array_filter( array_map( 'trim', preg_split( '/[|,]/', strtolower( $value ) ) ) );
		$keys = array_map( fn( $key ) => [ 'actors' => 'cast', 'language' => 'spoken_languages' ][ $key ] ?? $key, $keys );

		return array_values( array_unique( $keys ) );
	}

	/**
	 * An image size from a 2.1 size name.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $size Size.
	 *
	 * @return string '' for "none".
	 */
	private function size( string $size ) : string {

		$size = strtolower( trim( $size ) );
		if ( 'none' === $size ) {
			return '';
		}

		return 'thumb' === $size ? 'thumbnail' : ( $size ?: 'medium' );
	}
}
