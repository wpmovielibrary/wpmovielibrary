<?php
/**
 * Define the archive pages.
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
use WPMovieLibrary\Settings;

/**
 * The pages chosen as movie, collection, genre, actor and director
 * archives (`archives.*` settings, seeded from 2.1's) show them as 2.1
 * did: the movie page its letter and sort menu and a paginated poster grid
 * (or titles, or cards), the taxonomy pages their terms with a letter and
 * sort menu, before or after the page's own content. On 2.1 sites,
 * filters, letters, sorts and pages come from the 2.1 URL
 * (`Legacy_Archives`) and the defaults from the 2.1 settings; other sites
 * link them with query arguments (`?letter=B&orderby=count&order=DESC`)
 * and use 2.1's defaults.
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
	 * Archive types, in settings order.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const TYPES = [ 'movie', 'collection', 'genre', 'actor', 'director' ];

	/**
	 * The archive page of each type: page ID → `movie` or a taxonomy key.
	 *
	 * From the `archives.*` settings; a 2.1 site migrated before they
	 * existed has none stored, and its 2.1 settings stand for them.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return string[]
	 */
	public function pages() : array {

		$stored   = get_option( Settings::OPTION, [] );
		$fallback = ! ( is_array( $stored ) && isset( $stored['archives'] ) ) && false !== get_option( Legacy::SETTINGS );
		$settings = Settings::get_instance();
		$legacy   = Legacy::get_instance();

		$pages = [];
		foreach ( self::TYPES as $key ) {
			if ( $fallback ) {
				$id = 'director' === $key ? 0 : (int) $legacy->setting( "{$key}-archives" );
			} else {
				$id = (int) $settings->get( "archives.{$key}" );
			}
			if ( $id && ! isset( $pages[ $id ] ) && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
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
	 * The archive route of this page: on 2.1 sites the request's when it
	 * is this page's, else a blank one; elsewhere the query arguments.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $type Archive type.
	 *
	 * @return array Route (see `Legacy_Archives::route()`).
	 */
	private function route( string $type ) : array {

		$archives = Legacy_Archives::get_instance();
		$route    = $archives->route();
		if ( $route && $route['page'] === (int) get_the_ID() ) {
			return $route;
		}

		if ( ! $archives->enabled() ) {
			return $archives->query_route( $type, (int) get_the_ID() );
		}

		return [
			'type'    => $type,
			'page'    => (int) get_the_ID(),
			'key'     => '',
			'value'   => '',
			'view'    => '',
			'letter'  => '',
			'columns' => 0,
			'rows'    => 0,
			'number'  => 0,
			'orderby' => '',
			'order'   => '',
			'paged'   => 1,
		];
	}

	/**
	 * The movies, as 2.1 showed them: the letter and sort menu, a poster
	 * grid (or a list of titles, or the movies' cards), pages; filtered,
	 * sorted and paged by the 2.1 URL (`/{page}/note/3.5/grille/A/8:12/title/ASC/page/2`).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return string
	 */
	private function movies() : string {

		$legacy   = Legacy::get_instance();
		$archives = Legacy_Archives::get_instance();
		$route    = $this->route( 'movie' );

		$columns = max( 1, min( 8, $route['columns'] ? $route['columns'] : (int) $legacy->setting( 'movie-archives-grid-columns' ) ) );
		$rows    = max( 1, min( 12, $route['rows'] ? $route['rows'] : (int) $legacy->setting( 'movie-archives-grid-rows' ) ) );
		$number  = $columns * $rows;
		$limit   = (int) $legacy->setting( 'movie-archives-movies-limit' );
		if ( 0 < $limit ) {
			$number = min( $number, $limit );
		}

		// 2.1 pages in the URL; the `_page` variable of 3.0 links still works.
		[ $var, $page ] = Shortcodes::get_instance()->page_var( 'archive:movies' );
		$paged          = 1 < $route['paged'] ? $route['paged'] : $page;

		$args = array_merge( $archives->query_args( $route ), [
			'post_type'           => 'movie',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, $number ),
			'paged'               => $paged,
			'ignore_sticky_posts' => true,
		] );

		$query = new WP_Query( $args );
		$view  = '' !== $route['view'] ? $route['view'] : 'grid';

		wp_enqueue_style( 'wpmovielibrary' );

		$output = $legacy->setting( 'movie-archives-menu' ) ? $this->movies_menu( $route, $view ) : '';

		if ( 'list' === $view ) {
			$list = $this->titles( $query );
		} elseif ( 'archives' === $view ) {
			$list = $this->cards( $query );
		} else {
			// 2.1 markup on the list itself, where theme styles expect it
			// (`#wpmoly-movie-grid > .movie`).
			$list = Shortcodes::get_instance()->movie_list( $query, [
				'id'         => 'wpmoly-movie-grid',
				'class'      => 'wpmoly movies grid grid-col-' . $columns . ' is-grid has-' . $columns . '-columns',
				'item_class' => 'wpmoly movie',
				'title'      => false,
			] );
		}

		if ( '' === $list ) {
			return $output . '<p class="wpmovielibrary-empty">' . esc_html__( 'No movies found.', 'wpmovielibrary' ) . '</p>';
		}

		$output .= 'grid' === $view ? $list : '<div id="wpmoly-movie-grid" class="wpmoly movies ' . esc_attr( $view ) . '">' . $list . '</div>';

		if ( 1 < $query->max_num_pages ) {
			$base  = array_merge( $this->url_args( $route ), [ 'view' => $route['view'] ] );
			$pages = [];
			for ( $n = 1; $n <= (int) $query->max_num_pages; $n++ ) {
				$pages[ $n ] = $this->link( array_merge( $base, [ 'paged' => $n ] ), $var );
			}
			$output .= $this->pagination( $pages, $paged );
		}

		return $output;
	}

	/**
	 * A link of an archive page: the 2.1 URL on 2.1 sites, query arguments
	 * elsewhere (pages through the list's page variable, as shortcodes).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array  $args URL arguments (see `Legacy_Archives::url()`).
	 * @param string $var  Page variable, for links to another page.
	 *
	 * @return string
	 */
	private function link( array $args, string $var = '' ) : string {

		$archives = Legacy_Archives::get_instance();
		if ( $archives->enabled() ) {
			return $archives->url( $args );
		}

		$args  = wp_parse_args( $args, [ 'base' => '', 'view' => '', 'letter' => '', 'columns' => 0, 'rows' => 0, 'number' => 0, 'orderby' => '', 'order' => '', 'paged' => 1 ] );
		$query = array_filter( [
			'view'    => $args['view'],
			'letter'  => $args['letter'],
			'columns' => $args['columns'] && $args['rows'] ? (int) $args['columns'] : '',
			'rows'    => $args['columns'] && $args['rows'] ? (int) $args['rows'] : '',
			'number'  => (int) $args['number'] ? (int) $args['number'] : '',
			'orderby' => $args['orderby'],
			'order'   => $args['order'],
		] );
		if ( '' !== $var && 1 < (int) $args['paged'] ) {
			$query[ $var ] = (int) $args['paged'];
		}

		return add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $query ) ), $args['base'] );
	}

	/**
	 * URL arguments that keep a route's filter and sort.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $route Route.
	 *
	 * @return array
	 */
	private function url_args( array $route ) : array {

		return [
			'base'    => (string) get_permalink( $route['page'] ),
			'key'     => $route['key'],
			'value'   => $route['value'],
			'letter'  => $route['letter'],
			'columns' => $route['columns'],
			'rows'    => $route['rows'],
			'number'  => $route['number'],
			'orderby' => $route['orderby'],
			'order'   => $route['order'],
		];
	}

	/**
	 * Pages, linked to the 2.1 URLs: first, previous, numbers around the
	 * current page, next, last.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string[] $pages   URL by page number.
	 * @param int      $current Current page.
	 *
	 * @return string
	 */
	private function pagination( array $pages, int $current ) : string {

		$total = count( $pages );
		$items = '';
		if ( 1 < $current ) {
			$items .= '<li><a class="prev page-numbers" href="' . esc_url( $pages[ $current - 1 ] ) . '">' . esc_html__( '&laquo; Previous', 'wpmovielibrary' ) . '</a></li>';
		}
		$dots = false;
		foreach ( $pages as $n => $url ) {
			if ( 1 === $n || $total === $n || abs( $n - $current ) <= 2 ) {
				$items .= $n === $current
					? '<li><span aria-current="page" class="page-numbers current">' . esc_html( number_format_i18n( $n ) ) . '</span></li>'
					: '<li><a class="page-numbers" href="' . esc_url( $url ) . '">' . esc_html( number_format_i18n( $n ) ) . '</a></li>';
				$dots = false;
			} elseif ( ! $dots ) {
				$items .= '<li><span class="page-numbers dots">&hellip;</span></li>';
				$dots   = true;
			}
		}
		if ( $current < $total ) {
			$items .= '<li><a class="next page-numbers" href="' . esc_url( $pages[ $current + 1 ] ) . '">' . esc_html__( 'Next &raquo;', 'wpmovielibrary' ) . '</a></li>';
		}

		return '<nav id="wpmoly-movies-pagination" class="wpmovielibrary-pagination" aria-label="' . esc_attr__( 'Pages', 'wpmovielibrary' ) . '"><ul class="page-numbers">' . $items . '</ul></nav>';
	}

	/**
	 * First letters of the titles or names in use.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $taxonomy Taxonomy name, '' for movie titles.
	 *
	 * @return string[]
	 */
	private function letters( string $taxonomy = '' ) : array {

		global $wpdb;

		$key     = 'wpmovielibrary_letters_' . ( '' === $taxonomy ? 'movie' : $taxonomy );
		$letters = wp_cache_get( $key, 'wpmovielibrary' );
		if ( is_array( $letters ) ) {
			return $letters;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- one aggregate query, cached for the request.
		if ( '' === $taxonomy ) {
			$letters = $wpdb->get_col( "SELECT DISTINCT UPPER( LEFT( post_title, 1 ) ) FROM {$wpdb->posts} WHERE post_type = 'movie' AND post_status = 'publish'" );
		} else {
			$letters = $wpdb->get_col( $wpdb->prepare(
				"SELECT DISTINCT UPPER( LEFT( t.name, 1 ) ) FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy = %s",
				$taxonomy
			) );
		}
		// phpcs:enable

		$letters = array_map( 'strval', (array) $letters );
		wp_cache_set( $key, $letters, 'wpmovielibrary' );

		return $letters;
	}

	/**
	 * The letter links of a 2.1 menu: every letter and digit, linked when
	 * something starts with it, then "All".
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array    $args    URL arguments.
	 * @param string   $current Current letter.
	 * @param string[] $letters Letters in use.
	 *
	 * @return string
	 */
	private function letters_menu( array $args, string $current, array $letters ) : string {

		$items = '';
		foreach ( str_split( '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ' ) as $letter ) {
			$class  = 'wpmoly movies grid menu list item' . ( $letter === $current ? ' active' : '' );
			$label  = in_array( $letter, $letters, true )
				? '<a href="' . esc_url( $this->link( array_merge( $args, [ 'letter' => $letter ] ) ) ) . '"' . ( $letter === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $letter ) . '</a>'
				: esc_html( $letter );
			$items .= '<li id="wpmoly-movie-grid-menu-item-' . esc_attr( $letter ) . '" class="' . esc_attr( $class ) . '">' . $label . '</li>';
		}
		$items .= '<li id="wpmoly-movie-grid-menu-item-all" class="wpmoly movies grid menu list item"><a href="' . esc_url( $this->link( array_merge( $args, [ 'letter' => '' ] ) ) ) . '">' . esc_html__( 'All', 'wpmovielibrary' ) . '</a></li>';

		return '<ul id="wpmoly-movie-grid-menu" class="wpmoly movies grid menu list wpmovielibrary-letters" aria-label="' . esc_attr__( 'First letter', 'wpmovielibrary' ) . '">' . $items . '</ul>';
	}

	/**
	 * The 2.1 movie menu: letters, alphabetical order, views when 2.1
	 * let visitors change them.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array  $route Route.
	 * @param string $view  Current view.
	 *
	 * @return string
	 */
	private function movies_menu( array $route, string $view ) : string {

		$legacy   = Legacy::get_instance();
		$columns  = $route['columns'] ? $route['columns'] : (int) $legacy->setting( 'movie-archives-grid-columns' );
		$rows     = $route['rows'] ? $route['rows'] : (int) $legacy->setting( 'movie-archives-grid-rows' );
		$orderby  = '' !== $route['orderby'] ? $route['orderby'] : (string) $legacy->setting( 'movie-archives-movies-orderby' );
		$order    = '' !== $route['order'] ? $route['order'] : strtoupper( (string) $legacy->setting( 'movie-archives-movies-order' ) );
		$args     = array_merge( $this->url_args( $route ), [ 'view' => $route['view'], 'columns' => $columns, 'rows' => $rows, 'orderby' => $orderby, 'order' => $order ] );

		$output = $this->letters_menu( $args, $route['letter'], $this->letters() );

		$items = '';
		foreach ( [ 'ASC' => __( 'List ascendingly alphabetically', 'wpmovielibrary' ), 'DESC' => __( 'List descendingly alphabetically', 'wpmovielibrary' ) ] as $direction => $label ) {
			$items .= sprintf(
				'<li id="wpmoly-movie-grid-menu-item-alpha-%1$s" class="wpmoly movies grid menu list item%2$s"><a href="%3$s"%4$s>%5$s</a></li>',
				esc_attr( strtolower( $direction ) ),
				$direction === $order ? ' active' : '',
				esc_url( $this->link( array_merge( $args, [ 'order' => $direction, 'orderby' => 'title' ] ) ) ),
				$direction === $order ? ' aria-current="true"' : '',
				esc_html( $label )
			);
		}
		if ( $legacy->setting( 'movie-archives-frontend-edit' ) ) {
			$views = [
				'list'     => __( 'Show movies as an extended list', 'wpmovielibrary' ),
				'archives' => __( 'Show movies as a list of titles', 'wpmovielibrary' ),
				'grid'     => __( 'Show movies as a poster grid', 'wpmovielibrary' ),
			];
			foreach ( $views as $name => $label ) {
				$items .= sprintf(
					'<li id="wpmoly-movie-grid-menu-item-%1$s" class="wpmoly movies grid menu list item%2$s"><a href="%3$s"%4$s>%5$s</a></li>',
					esc_attr( $name ),
					$name === $view ? ' active' : '',
					esc_url( $this->link( array_merge( $args, [ 'view' => $name ] ) ) ),
					$name === $view ? ' aria-current="true"' : '',
					esc_html( $label )
				);
			}
		}

		return '<nav class="wpmovielibrary-archive-menu" aria-label="' . esc_attr__( 'Sort the movies', 'wpmovielibrary' ) . '">' . $output . '<ul id="wpmoly-movie-grid-menu-2" class="wpmoly movies grid menu list wpmovielibrary-sorts">' . $items . '</ul></nav>';
	}

	/**
	 * The 2.1 "list" view: titles, by first letter.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param WP_Query $query Movies.
	 *
	 * @return string
	 */
	private function titles( WP_Query $query ) : string {

		$groups = [];
		foreach ( $query->posts as $post ) {
			$title   = get_the_title( $post );
			$letter  = strtoupper( substr( remove_accents( wp_strip_all_tags( $title ) ), 0, 1 ) );
			$groups[ $letter ][] = '<li id="wpmoly-movie-' . (int) $post->ID . '" class="wpmoly movie"><a class="wpmoly list movie link" href="' . esc_url( get_permalink( $post ) ) . '">' . wp_kses_post( $title ) . '</a></li>';
		}

		$output = '';
		foreach ( $groups as $letter => $items ) {
			$output .= '<h3 class="wpmovielibrary-letter">' . esc_html( $letter ) . '</h3><ul id="wpmoly-movie-list-' . esc_attr( $letter ) . '" class="wpmovielibrary-titles">' . implode( '', $items ) . '</ul>';
		}

		return $output;
	}

	/**
	 * The 2.1 "archives" view: each movie with its card.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param WP_Query $query Movies.
	 *
	 * @return string
	 */
	private function cards( WP_Query $query ) : string {

		$output = '';
		foreach ( $query->posts as $post ) {
			$output .= '<div id="post-' . (int) $post->ID . '" class="wpmoly movies archives movie"><h2><a href="' . esc_url( get_permalink( $post ) ) . '">' . wp_kses_post( get_the_title( $post ) ) . '</a></h2>' . Card::get_instance()->render( $post->ID ) . '</div>';
		}

		return $output;
	}

	/**
	 * The terms of a taxonomy, linked to their archives, as 2.1 listed
	 * them: letter and sort menu, terms with their movie count, pages;
	 * sorted and paged by the 2.1 URL (`/{page}/grille/B/50/count/DESC/page/2`).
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

		$legacy   = Legacy::get_instance();
		$route    = $this->route( $key );
		$taxonomy = Taxonomies::name( $key );

		$orderby = '' !== $route['orderby'] ? $route['orderby'] : (string) $legacy->setting( 'tax-archives-terms-orderby' );
		$order   = '' !== $route['order'] ? $route['order'] : strtoupper( (string) $legacy->setting( 'tax-archives-terms-order' ) );
		$order   = 'DESC' === $order ? 'DESC' : 'ASC';

		// Paged as in 2.1: terms per page, and no more than the limit in all.
		$limit    = max( 1, (int) $legacy->setting( 'tax-archives-terms-limit' ) );
		$per_page = max( 1, min( $limit, $route['number'] ? $route['number'] : (int) $legacy->setting( 'tax-archives-terms-per-page' ) ) );

		$args = [
			'taxonomy'   => $taxonomy,
			'hide_empty' => (bool) $legacy->setting( 'tax-archives-hide-empty' ),
		];
		if ( '' !== $route['letter'] ) {
			$args['include'] = $this->terms_starting( $taxonomy, $route['letter'] );
			if ( ! $args['include'] ) {
				$args['include'] = [ 0 ];
			}
		}

		$total = min( $limit, (int) wp_count_terms( $args ) );
		$pages = (int) ceil( $total / $per_page );
		[ $var, $page ] = Shortcodes::get_instance()->page_var( 'archive:' . $key );
		$paged          = min( 1 < $route['paged'] ? $route['paged'] : $page, max( 1, $pages ) );

		wp_enqueue_style( 'wpmovielibrary' );

		$url_args = array_merge( $this->url_args( $route ), [ 'view' => $route['view'], 'number' => $per_page, 'orderby' => $orderby, 'order' => $order ] );
		$output   = $legacy->setting( 'tax-archives-menu' ) ? $this->terms_menu( $url_args, $route['letter'], $taxonomy ) : '';

		$terms = $total ? get_terms( array_merge( $args, [
			'orderby' => 'count' === $orderby ? 'count' : 'name',
			'order'   => $order,
			'number'  => max( 1, min( $per_page, $total - ( $paged - 1 ) * $per_page ) ),
			'offset'  => ( $paged - 1 ) * $per_page,
		] ) ) : [];
		if ( ! is_array( $terms ) || ! $terms ) {
			return $output;
		}

		$titles = [
			/* translators: %s: collection name */
			'collection' => __( 'View all movies from collection &laquo; %s &raquo;', 'wpmovielibrary' ),
			/* translators: %s: genre name */
			'genre'      => __( 'View all &laquo; %s &raquo; movies', 'wpmovielibrary' ),
			/* translators: %s: actor name */
			'actor'      => __( 'View all movies staring &laquo; %s &raquo;', 'wpmovielibrary' ),
			/* translators: %s: director name */
			'director'   => __( 'View all movies directed by &laquo; %s &raquo;', 'wpmovielibrary' ),
		];

		$items = '';
		foreach ( $terms as $term ) {
			$link = get_term_link( $term );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$items .= sprintf(
				'<li class="wpmoly archives taxonomy list item"><a class="wpmoly archives taxonomy list item link" href="%1$s" title="%2$s"><span class="wpmoly archives taxonomy list item link title">%3$s</span></a> <span class="wpmoly archives taxonomy list item link count wpmovielibrary-widget-count">%4$s</span></li>',
				esc_url( $link ),
				esc_attr( wp_specialchars_decode( sprintf( $titles[ $key ] ?? '%s', $term->name ) ) ),
				esc_html( $term->name ),
				esc_html( number_format_i18n( (int) $term->count ) )
			);
		}

		$output .= '<ul class="wpmovielibrary-terms wpmoly archives taxonomy list ' . esc_attr( $key ) . '">' . $items . '</ul>';

		if ( 1 < $pages ) {
			$urls = [];
			for ( $n = 1; $n <= $pages; $n++ ) {
				$urls[ $n ] = $this->link( array_merge( $url_args, [ 'letter' => $route['letter'], 'paged' => $n ] ), $var );
			}
			$output .= $this->pagination( $urls, $paged );
		}

		return $output;
	}

	/**
	 * IDs of the terms whose name starts with a letter.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param string $letter   Letter.
	 *
	 * @return int[]
	 */
	private function terms_starting( string $taxonomy, string $letter ) : array {

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one lookup for the page; get_terms() has no "starts with".
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare(
			"SELECT t.term_id FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy = %s AND t.name LIKE %s",
			$taxonomy,
			$wpdb->esc_like( $letter ) . '%'
		) ) );
	}

	/**
	 * The 2.1 term menu: letters, sorts by name and by movie count.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array  $args     URL arguments.
	 * @param string $letter   Current letter.
	 * @param string $taxonomy Taxonomy name.
	 *
	 * @return string
	 */
	private function terms_menu( array $args, string $letter, string $taxonomy ) : string {

		$output   = $this->letters_menu( $args, $letter, $this->letters( $taxonomy ) );

		$sorts = [
			'alpha-asc'    => [ 'title', 'ASC', __( 'List alphabetically, ascendingly', 'wpmovielibrary' ) ],
			'alpha-desc'   => [ 'title', 'DESC', __( 'List alphabetically, descendingly', 'wpmovielibrary' ) ],
			'numeric-asc'  => [ 'count', 'ASC', __( 'List by movies count, ascendingly', 'wpmovielibrary' ) ],
			'numeric-desc' => [ 'count', 'DESC', __( 'List by movies count, descendingly', 'wpmovielibrary' ) ],
		];
		$items = '';
		foreach ( $sorts as $id => [ $orderby, $order, $label ] ) {
			$active = $orderby === $args['orderby'] && $order === $args['order'];
			$items .= sprintf(
				'<li id="wpmoly-movie-grid-menu-item-%1$s" class="wpmoly movies grid menu list item%2$s"><a href="%3$s"%4$s>%5$s</a></li>',
				esc_attr( $id ),
				$active ? ' active' : '',
				esc_url( $this->link( array_merge( $args, [ 'letter' => $letter, 'orderby' => $orderby, 'order' => $order ] ) ) ),
				$active ? ' aria-current="true"' : '',
				esc_html( $label )
			);
		}

		return '<nav class="wpmovielibrary-archive-menu" aria-label="' . esc_attr__( 'Sort the list', 'wpmovielibrary' ) . '">' . $output . '<ul id="wpmoly-movie-grid-menu-2" class="wpmoly movies grid menu list wpmovielibrary-sorts">' . $items . '</ul></nav>';
	}
}
