<?php
/**
 * Define the public plugin class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Post;
use WP_Query;
use WPMovieLibrary\Display\Card;
use WPMovieLibrary\Display\Formatter;
use WPMovieLibrary\Registrars\Taxonomies;

/**
 * Load the plugin's public features: the movie card (block, or injected in
 * the content of movies without the block), block templates, excerpts,
 * movies on the home page and in search results, archive queries.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Frontstage {

	/**
	 * Plugin version.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var string
	 */
	private string $version = WPMOLY_VERSION;

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Frontstage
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
	 * @return Frontstage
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

		$this->load_dependencies();

		add_action( 'init', [ $this, 'register_styles' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_styles' ] );
		add_action( 'widgets_init', [ $this, 'register_widgets' ] );
		add_action( 'init', [ $this, 'register_templates' ], 20 );
		add_action( 'pre_get_posts', [ $this, 'filter_main_query' ] );

		add_filter( 'the_content', [ $this, 'inject_card' ], 20 );
		add_filter( 'get_the_excerpt', [ $this, 'excerpt' ], 5, 2 );
	}

	/**
	 * Load the display classes.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function load_dependencies() {

		require_once WPMOLY_PATH . 'includes/display/class-formatter.php';
		require_once WPMOLY_PATH . 'includes/display/class-card.php';
		require_once WPMOLY_PATH . 'includes/display/class-shortcodes.php';
		require_once WPMOLY_PATH . 'includes/display/class-redirects.php';
		require_once WPMOLY_PATH . 'includes/display/class-archive-pages.php';
		require_once WPMOLY_PATH . 'includes/display/class-movie-grid.php';
		require_once WPMOLY_PATH . 'includes/display/class-movie-field.php';
		require_once WPMOLY_PATH . 'includes/display/class-composition.php';
		require_once WPMOLY_PATH . 'includes/display/class-legacy-archives.php';

		Display\Shortcodes::get_instance();
		Display\Redirects::get_instance();
		Display\Archive_Pages::get_instance();
		Display\Legacy_Archives::get_instance();

		require_once WPMOLY_PATH . 'includes/widgets/class-widget.php';
		require_once WPMOLY_PATH . 'includes/widgets/class-details-widget.php';
		require_once WPMOLY_PATH . 'includes/widgets/class-movies-widget.php';
		require_once WPMOLY_PATH . 'includes/widgets/class-statistics-widget.php';
		require_once WPMOLY_PATH . 'includes/widgets/class-taxonomies-widget.php';
	}

	/**
	 * Register the 2.1 widgets.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register_widgets() {

		register_widget( Widgets\Details_Widget::class );
		register_widget( Widgets\Movies_Widget::class );
		register_widget( Widgets\Statistics_Widget::class );
		register_widget( Widgets\Taxonomies_Widget::class );
	}

	/**
	 * Register the public stylesheet, enqueued by whatever renders a card,
	 * a list or a widget, and the scripts: widget menus, card, lightbox.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register_styles() {

		wp_register_style( 'wpmovielibrary', WPMOLY_URL . 'public/assets/css/public.css', [], $this->version );
		wp_register_script( 'wpmovielibrary-widgets', WPMOLY_URL . 'public/assets/js/widgets.js', [], $this->version, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_register_script( 'wpmovielibrary-card', WPMOLY_URL . 'public/assets/js/card.js', [], $this->version, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_localize_script( 'wpmovielibrary-card', 'wpmovielibraryCard', [
			'pause' => __( 'Pause the slideshow', 'wpmovielibrary' ),
			'play'  => __( 'Play the slideshow', 'wpmovielibrary' ),
		] );
		wp_register_script( 'wpmovielibrary-gallery', WPMOLY_URL . 'public/assets/js/gallery.js', [], $this->version, [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_localize_script( 'wpmovielibrary-gallery', 'wpmovielibraryGallery', [
			'title'    => __( 'Images', 'wpmovielibrary' ),
			'close'    => __( 'Close', 'wpmovielibrary' ),
			'previous' => __( 'Previous image', 'wpmovielibrary' ),
			'next'     => __( 'Next image', 'wpmovielibrary' ),
		] );
	}

	/**
	 * Enqueue the stylesheet in the head of the pages known to need it.
	 *
	 * What renders a card, a list or a widget enqueues it anyway; on a
	 * classic theme that happens after the head is printed, and the
	 * stylesheet then lands in the footer (a flash of unstyled card). The
	 * pages that will certainly need it get it in the head: movies, their
	 * archives, the 2.1 archive pages, content holding a shortcode, and
	 * any page when a widget of the plugin is placed.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function enqueue_styles() {

		if ( $this->needs_styles() ) {
			wp_enqueue_style( 'wpmovielibrary' );
		}
	}

	/**
	 * Whether the current page shows plugin output, as far as can be
	 * known before it is rendered.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return bool
	 */
	private function needs_styles() : bool {

		if ( is_singular( 'movie' ) || is_post_type_archive( 'movie' ) || is_tax( Taxonomies::names() ) ) {
			return true;
		}

		foreach ( [ 'wpmovielibrary-movies-widget', 'wpmovielibrary-taxonomies-widget', 'wpmovielibrary-details-widget', 'wpmoly-statistics-widget' ] as $id_base ) {
			if ( is_active_widget( false, false, $id_base ) ) {
				return true;
			}
		}

		if ( ! is_singular() ) {
			return false;
		}

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		if ( isset( Display\Archive_Pages::get_instance()->pages()[ $post->ID ] ) || has_block( 'wpmovielibrary/movie', $post ) || has_block( 'wpmovielibrary/movies', $post ) ) {
			return true;
		}

		global $shortcode_tags;
		$shortcodes = Display\Shortcodes::get_instance();
		foreach ( (array) $shortcode_tags as $tag => $callback ) {
			if ( is_array( $callback ) && $shortcodes === $callback[0] && has_shortcode( $post->post_content, $tag ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Register block templates for block themes: the single movie (the
	 * card, then the content and comments) and the movie archives (a
	 * poster grid). A theme's own template of the same name wins.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register_templates() {

		if ( ! function_exists( 'register_block_template' ) ) {
			return;
		}

		register_block_template( 'wpmovielibrary//single-movie', [
			'title'       => __( 'Single Movie', 'wpmovielibrary' ),
			'description' => __( 'Displays a movie: its card, then its content and comments.', 'wpmovielibrary' ),
			'post_types'  => [ 'movie' ],
			'content'     => Card::get_instance()->template( 'block-single', [] ),
		] );

		$archive = Card::get_instance()->template( 'block-archive', [] );

		register_block_template( 'wpmovielibrary//archive-movie', [
			'title'       => __( 'Movie Archives', 'wpmovielibrary' ),
			'description' => __( 'Displays the movies as a poster grid.', 'wpmovielibrary' ),
			'content'     => $archive,
		] );

		foreach ( [ 'genre', 'director', 'actor', 'collection', 'production_company', 'production_country', 'spoken_language' ] as $key ) {
			$taxonomy = get_taxonomy( Taxonomies::name( $key ) );
			if ( ! $taxonomy || ! $taxonomy->public ) {
				continue;
			}
			register_block_template( 'wpmovielibrary//taxonomy-' . $taxonomy->name, [
				/* translators: %s: taxonomy name, such as Genres */
				'title'       => sprintf( __( 'Movie %s', 'wpmovielibrary' ), $taxonomy->labels->name ),
				'description' => __( 'Displays the movies as a poster grid.', 'wpmovielibrary' ),
				'content'     => $archive,
			] );
		}
	}

	/**
	 * Movies on the home page and in search results, as set; order and
	 * count of the movie archives.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_Query $query Query.
	 */
	public function filter_main_query( $query ) {

		if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
			return;
		}

		$settings = Settings::get_instance();

		if ( $query->is_home() && $settings->get( 'display.home' ) && ! $query->get( 'post_type' ) ) {
			$query->set( 'post_type', [ 'post', 'movie' ] );
			return;
		}

		if ( $query->is_search() && ! $settings->get( 'display.search' ) && ! $query->get( 'post_type' ) ) {
			$types = array_diff( get_post_types( [ 'exclude_from_search' => false ] ), [ 'movie' ] );
			$query->set( 'post_type', array_values( $types ) );
			return;
		}

		if ( $query->is_post_type_archive( 'movie' ) || $query->is_tax( Taxonomies::names() ) ) {
			/**
			 * Filters the order and count of the movie archives (the movie
			 * archive and the movie taxonomy archives).
			 *
			 * @since 3.0.0
			 *
			 * @param array $args `orderby`, `order`, `posts_per_page`, and any
			 *                    other WP_Query argument.
			 */
			$args = (array) apply_filters( 'wpmovielibrary/archive/query', [
				'orderby'        => 'date',
				'order'          => 'DESC',
				'posts_per_page' => (int) get_option( 'posts_per_page' ),
			] );
			foreach ( $args as $key => $value ) {
				$query->set( $key, $value );
			}
		}
	}

	/**
	 * Inject the card in the content of a movie without the movie block
	 * (migrated movies never opened in the editor), as 2.1's headbox, or
	 * after the content of any movie when the setting says so.
	 *
	 * Classic themes follow the `display.card` setting; block themes always
	 * put it first, their template having no other title.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $content Post content.
	 *
	 * @return string
	 */
	public function inject_card( $content ) {

		$post = get_post();
		if ( ! $post instanceof WP_Post || 'movie' !== $post->post_type || ! is_singular( 'movie' ) || get_queried_object_id() !== $post->ID ) {
			return $content;
		}

		// Not for meta descriptions and excerpts built from the content.
		if ( doing_action( 'wp_head' ) || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}

		$position = $this->card_position( $post->ID );
		// A movie holding the block shows it where it is, unless the card
		// goes after the content: the block then prints nothing.
		if ( 'none' === $position || ( 'before' === $position && has_block( 'wpmovielibrary/movie', $post ) ) ) {
			return $content;
		}

		$card = Card::get_instance()->render( $post->ID, [ 'heading' => $this->heading_level( $post->ID ), 'attributes' => 'class="wpmovielibrary-card alignwide"' ] );

		return 'after' === $position ? $content . $card : $card . $content;
	}

	/**
	 * Where the card of a movie goes on its own page: `before` or `after`
	 * the content, or `none`.
	 *
	 * Block themes always put it first, their template having no other
	 * title; classic themes follow the `display.card` setting. Elsewhere
	 * (lists, other pages), `before`: the block shows where it is.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return string
	 */
	public function card_position( int $post_id ) : string {

		if ( wp_is_block_theme() || ! is_singular( 'movie' ) || get_queried_object_id() !== $post_id ) {
			return 'before';
		}

		$position = (string) Settings::get_instance()->get( 'display.card' );

		return in_array( $position, [ 'after', 'none' ], true ) ? $position : 'before';
	}

	/**
	 * Heading level of a card's title: 1 on a movie page of a block theme,
	 * whose template has no other title; 2 elsewhere.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return int
	 */
	public function heading_level( int $post_id ) : int {

		if ( ! wp_is_block_theme() || ! is_singular( 'movie' ) || get_queried_object_id() !== $post_id ) {
			return 2;
		}

		// The plugin's template has no other title; a theme's own single
		// template (or one edited in the Site Editor) may print the post
		// title as h1 already.
		global $_wp_current_template_content;

		return is_string( $_wp_current_template_content ) && str_contains( $_wp_current_template_content, '<!-- wp:post-title' ) ? 2 : 1;
	}

	/**
	 * A movie without an excerpt shows its overview, cut as WordPress cuts
	 * excerpts.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string       $excerpt Excerpt.
	 * @param WP_Post|null $post    Post.
	 *
	 * @return string
	 */
	public function excerpt( $excerpt, $post = null ) {

		$post = get_post( $post );
		if ( ! $post instanceof WP_Post || 'movie' !== $post->post_type ) {
			return $excerpt;
		}

		if ( '' === trim( (string) $excerpt ) ) {
			$overview = Formatter::get_instance()->text( $post->ID, 'overview' );
			if ( '' !== $overview ) {
				/** This filter is documented in wp-includes/formatting.php */
				$length = (int) apply_filters( 'excerpt_length', 55 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter, as wp_trim_excerpt().
				/** This filter is documented in wp-includes/formatting.php */
				$more    = (string) apply_filters( 'excerpt_more', ' [&hellip;]' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter, as wp_trim_excerpt().
				$excerpt = wp_trim_words( $overview, $length, $more );
			}
		}

		/**
		 * Filters a movie's excerpt.
		 *
		 * @since 3.0.0
		 *
		 * @param string $excerpt  Excerpt: the movie's own, else its overview.
		 * @param int    $movie_id Movie post ID.
		 */
		return (string) apply_filters( 'wpmovielibrary/movie/excerpt', $excerpt, $post->ID );
	}
}
