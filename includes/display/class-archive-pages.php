<?php
/**
 * Define the 2.1 archive pages.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Post;
use WP_Query;
use WPMovieLibrary\Migration\Legacy;
use WPMovieLibrary\Registrars\Taxonomies;

/**
 * The pages 2.1 sites chose as movie, collection, genre and actor archives
 * keep showing them: the movie page a paginated poster grid, the taxonomy
 * pages their terms, before or after the page's own content as 2.1 was
 * set. Order, columns and rows come from the 2.1 settings.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Archive_Pages {

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Archive_Pages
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
	 * @return Archive_Pages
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

		add_filter( 'the_content', [ $this, 'content' ], 20 );
	}

	/**
	 * The archive page each 2.1 setting names: page ID → `movie` or a
	 * taxonomy key.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return string[]
	 */
	public function pages() : array {

		$legacy = Legacy::get_instance();
		$pages  = [];
		foreach ( [ 'movie', 'collection', 'genre', 'actor' ] as $key ) {
			$id = (int) $legacy->setting( "{$key}-archives" );
			if ( $id && 'page' === get_post_type( $id ) ) {
				$pages[ $id ] = $key;
			}
		}

		return $pages;
	}

	/**
	 * Add the archive to its page.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $content Page content.
	 *
	 * @return string
	 */
	public function content( $content ) {

		$post = get_post();
		if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || ! is_page( $post->ID ) || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}

		$pages = $this->pages();
		if ( ! isset( $pages[ $post->ID ] ) ) {
			return $content;
		}

		$legacy = Legacy::get_instance();
		if ( 'movie' === $pages[ $post->ID ] ) {
			$archive  = $this->movies();
			$position = (string) $legacy->setting( 'movie-archives-position' );
		} else {
			$archive  = $this->terms( $pages[ $post->ID ] );
			$position = (string) $legacy->setting( 'tax-archives-position' );
		}

		return 'bottom' === $position ? $content . $archive : $archive . $content;
	}

	/**
	 * The movies, as a paginated poster grid.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return string
	 */
	private function movies() : string {

		$legacy  = Legacy::get_instance();
		$columns = max( 1, min( 8, (int) $legacy->setting( 'movie-archives-grid-columns' ) ) );
		$rows    = max( 1, (int) $legacy->setting( 'movie-archives-grid-rows' ) );
		$orderby = (string) $legacy->setting( 'movie-archives-movies-orderby' );

		[ $var, $page ] = Shortcodes::get_instance()->page_var( 'archive:movies' );

		$args = [
			'post_type'           => 'movie',
			'post_status'         => 'publish',
			'posts_per_page'      => $columns * $rows,
			'paged'               => $page,
			'order'               => 'DESC' === strtoupper( (string) $legacy->setting( 'movie-archives-movies-order' ) ) ? 'DESC' : 'ASC',
			'orderby'             => in_array( $orderby, [ 'date', 'title' ], true ) ? $orderby : 'title',
			'ignore_sticky_posts' => true,
		];

		$query  = new WP_Query( $args );
		$output = Shortcodes::get_instance()->movie_list( $query, [ 'class' => 'is-grid has-' . $columns . '-columns' ] );
		if ( '' === $output ) {
			return '<p>' . esc_html__( 'No movies found.', 'wpmovielibrary' ) . '</p>';
		}

		if ( 1 < $query->max_num_pages ) {
			$links   = paginate_links( [
				'base'    => add_query_arg( $var, '%#%' ),
				'format'  => '',
				'current' => (int) $args['paged'],
				'total'   => (int) $query->max_num_pages,
				'type'    => 'list',
			] );
			$output .= '<nav class="wpmovielibrary-pagination">' . wp_kses_post( (string) $links ) . '</nav>';
		}

		return $output;
	}

	/**
	 * The terms of a taxonomy, linked to their archives.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key Taxonomy key.
	 *
	 * @return string
	 */
	private function terms( string $key ) : string {

		$legacy = Legacy::get_instance();
		$args   = [
			'taxonomy'   => Taxonomies::name( $key ),
			'hide_empty' => (bool) $legacy->setting( 'tax-archives-hide-empty' ),
		];

		// Paged as in 2.1: terms per page, and no more than the limit in all.
		$limit    = max( 1, (int) $legacy->setting( 'tax-archives-terms-limit' ) );
		$per_page = max( 1, min( $limit, (int) $legacy->setting( 'tax-archives-terms-per-page' ) ) );
		$total    = min( $limit, (int) wp_count_terms( $args ) );
		$pages    = (int) ceil( $total / $per_page );
		[ $var, $page ] = Shortcodes::get_instance()->page_var( 'archive:' . $key );
		$page           = min( $page, max( 1, $pages ) );

		$terms = get_terms( array_merge( $args, [
			'orderby' => 'count' === $legacy->setting( 'tax-archives-terms-orderby' ) ? 'count' : 'name',
			'order'   => 'DESC' === strtoupper( (string) $legacy->setting( 'tax-archives-terms-order' ) ) ? 'DESC' : 'ASC',
			'number'  => min( $per_page, $total - ( $page - 1 ) * $per_page ),
			'offset'  => ( $page - 1 ) * $per_page,
		] ) );
		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}

		wp_enqueue_style( 'wpmovielibrary' );

		$items = '';
		foreach ( $terms as $term ) {
			$link = get_term_link( $term );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$items .= sprintf(
				'<li><a href="%s">%s</a> <span class="wpmovielibrary-widget-count">%s</span></li>',
				esc_url( $link ),
				esc_html( $term->name ),
				esc_html( number_format_i18n( (int) $term->count ) )
			);
		}

		$output = '<ul class="wpmovielibrary-terms">' . $items . '</ul>';

		if ( 1 < $pages ) {
			$links   = paginate_links( [
				'base'    => add_query_arg( $var, '%#%' ),
				'format'  => '',
				'current' => $page,
				'total'   => $pages,
				'type'    => 'list',
			] );
			$output .= '<nav class="wpmovielibrary-pagination">' . wp_kses_post( (string) $links ) . '</nav>';
		}

		return $output;
	}
}
