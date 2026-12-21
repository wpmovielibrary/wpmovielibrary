<?php
/**
 * Define the movies widget.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Query;
use WPMovieLibrary\Display\Shortcodes;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;

/**
 * 2.1's movies widget: latest, random, best rated movies, or movies with a
 * status, a media or a meta value.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Movies_Widget extends Widget {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function __construct() {

		parent::__construct(
			'wpmovielibrary-movies-widget',
			__( 'Movies', 'wpmovielibrary' ),
			[
				'classname'   => 'wpmovielibrary-movies-widget',
				'description' => __( 'Latest, random or best rated movies, or movies by status, media or metadata.', 'wpmovielibrary' ),
			]
		);
	}

	/**
	 * Fields.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @return array
	 */
	protected function fields() : array {

		$all = [ 'all' => __( 'All', 'wpmovielibrary' ) ];

		$ratings = $all;
		for ( $rating = 5.0; $rating >= 0; $rating -= 0.5 ) {
			$ratings[ number_format( $rating, 1 ) ] = number_format_i18n( $rating, 1 );
		}

		return [
			'title'                => [ 'type' => 'text', 'label' => __( 'Title', 'wpmovielibrary' ), 'default' => __( 'Movies', 'wpmovielibrary' ) ],
			'description'          => [ 'type' => 'text', 'label' => __( 'Description', 'wpmovielibrary' ), 'default' => '' ],
			'select'               => [
				'type'    => 'select',
				'label'   => __( 'Movies', 'wpmovielibrary' ),
				'default' => 'date',
				'choices' => [
					'date'   => __( 'Latest', 'wpmovielibrary' ),
					'title'  => __( 'By title', 'wpmovielibrary' ),
					'random' => __( 'Random', 'wpmovielibrary' ),
					'rating' => __( 'By rating', 'wpmovielibrary' ),
					'status' => __( 'By status', 'wpmovielibrary' ),
					'media'  => __( 'By media', 'wpmovielibrary' ),
					'meta'   => __( 'By metadata', 'wpmovielibrary' ),
				],
			],
			'select_status'        => [ 'type' => 'select', 'label' => __( 'Status', 'wpmovielibrary' ), 'default' => 'all', 'choices' => $all + $this->terms( 'status' ) ],
			'select_media'         => [ 'type' => 'select', 'label' => __( 'Media', 'wpmovielibrary' ), 'default' => 'all', 'choices' => $all + $this->terms( 'media' ) ],
			'select_rating'        => [ 'type' => 'select', 'label' => __( 'Rating', 'wpmovielibrary' ), 'default' => 'all', 'choices' => $ratings ],
			'select_meta'          => [
				'type'    => 'select',
				'label'   => __( 'Metadata', 'wpmovielibrary' ),
				'default' => 'all',
				'choices' => $all + [
					'release_date'         => __( 'Release Date', 'wpmovielibrary' ),
					'production_companies' => __( 'Production', 'wpmovielibrary' ),
					'production_countries' => __( 'Country', 'wpmovielibrary' ),
					'spoken_languages'     => __( 'Languages', 'wpmovielibrary' ),
					'certification'        => __( 'Certification', 'wpmovielibrary' ),
				],
			],
			'release_date'         => [ 'type' => 'text', 'label' => __( 'Release Date', 'wpmovielibrary' ), 'default' => '' ],
			'production_companies' => [ 'type' => 'text', 'label' => __( 'Production', 'wpmovielibrary' ), 'default' => '' ],
			'production_countries' => [ 'type' => 'text', 'label' => __( 'Country', 'wpmovielibrary' ), 'default' => '' ],
			'spoken_languages'     => [ 'type' => 'text', 'label' => __( 'Languages', 'wpmovielibrary' ), 'default' => '' ],
			'certification'        => [ 'type' => 'text', 'label' => __( 'Certification', 'wpmovielibrary' ), 'default' => '' ],
			'sort'                 => [ 'type' => 'select', 'label' => __( 'Order', 'wpmovielibrary' ), 'default' => 'DESC', 'choices' => [ 'DESC' => __( 'Descending', 'wpmovielibrary' ), 'ASC' => __( 'Ascending', 'wpmovielibrary' ) ] ],
			'limit'                => [ 'type' => 'number', 'label' => __( 'Number of movies', 'wpmovielibrary' ), 'default' => '4' ],
			'show_poster'          => [ 'type' => 'select', 'label' => __( 'Posters', 'wpmovielibrary' ), 'default' => 'normal', 'choices' => [ 'normal' => __( 'Normal', 'wpmovielibrary' ), 'small' => __( 'Small', 'wpmovielibrary' ), 'no' => __( 'None', 'wpmovielibrary' ) ] ],
			'show_title'           => [ 'type' => 'select', 'label' => __( 'Titles', 'wpmovielibrary' ), 'default' => 'no', 'choices' => [ 'no' => __( 'Hidden', 'wpmovielibrary' ), 'after' => __( 'Shown', 'wpmovielibrary' ) ] ],
			'show_rating'          => [ 'type' => 'select', 'label' => __( 'Ratings', 'wpmovielibrary' ), 'default' => 'starsntext', 'choices' => [ 'starsntext' => __( 'Stars and number', 'wpmovielibrary' ), 'stars' => __( 'Stars', 'wpmovielibrary' ), 'no' => __( 'Hidden', 'wpmovielibrary' ) ] ],
			'exclude_current'      => [ 'type' => 'checkbox', 'label' => __( 'Random movies: leave out the movie being viewed', 'wpmovielibrary' ), 'default' => 0 ],
		];
	}

	/**
	 * The 2.1 classes of this widget.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @param array $instance Settings.
	 *
	 * @return string
	 */
	protected function legacy_style( array $instance ) : string {

		return 'wpmoly movies';
	}

	/**
	 * Widget body.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @param array $instance Settings.
	 *
	 * @return string
	 */
	protected function content( array $instance ) : string {

		$args = [
			'post_type'           => 'movie',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, (int) $instance['limit'] ),
			'order'               => 'ASC' === $instance['sort'] ? 'ASC' : 'DESC',
			'orderby'             => 'date',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		];

		// phpcs:disable WordPress.DB.SlowDBQuery -- filtering movies by detail, rating or meta, as 2.1
		switch ( $instance['select'] ) {
			case 'title':
				$args['orderby'] = 'title';
				break;
			case 'random':
				$args['orderby'] = 'rand';
				if ( ! empty( $instance['exclude_current'] ) && is_singular( 'movie' ) ) {
					$args['post__not_in'] = [ get_queried_object_id() ]; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- one movie
				}
				break;
			case 'rating':
				$args = Shortcodes::get_instance()->sort_by_meta( $args, 'rating', 'numeric' );
				if ( 'all' !== $instance['select_rating'] ) {
					$args['meta_query'][] = [ 'key' => Post_Meta::key( 'rating' ), 'value' => (float) $instance['select_rating'], 'type' => 'DECIMAL(3,1)' ];
				}
				break;
			case 'status':
			case 'media':
				$key   = (string) $instance['select'];
				$value = (string) $instance[ 'select_' . $key ];
				$args['tax_query'] = [
					'all' === $value
						? [ 'taxonomy' => Taxonomies::name( $key ), 'operator' => 'EXISTS' ]
						: [ 'taxonomy' => Taxonomies::name( $key ), 'field' => 'slug', 'terms' => $value ],
				];
				break;
			case 'meta':
				$key   = (string) $instance['select_meta'];
				$value = trim( (string) ( $instance[ $key ] ?? '' ) );
				if ( '' === $value ) {
					break;
				}
				if ( in_array( $key, [ 'release_date', 'certification' ], true ) ) {
					$args['meta_query'] = [ [ 'key' => Post_Meta::key( $key ), 'value' => $value, 'compare' => 'LIKE' ] ];
				} elseif ( in_array( $key, [ 'production_companies', 'production_countries', 'spoken_languages' ], true ) ) {
					$args['post__in'] = $this->listed( $key, $value ) ?: [ 0 ];
				}
				break;
		}
		// phpcs:enable WordPress.DB.SlowDBQuery

		$details = [];
		if ( 'no' !== $instance['show_rating'] ) {
			$details[] = 'rating';
		}

		$list = Shortcodes::get_instance()->movie_list( new WP_Query( $args ), [
			'poster'  => 'no' === $instance['show_poster'] ? '' : ( 'small' === $instance['show_poster'] ? 'thumbnail' : 'medium' ),
			'title'   => 'no' !== $instance['show_title'] || 'no' === $instance['show_poster'],
			'details' => $details,
			'numbers' => 'starsntext' === $instance['show_rating'],
		] );

		return '' === $list ? '<p>' . esc_html__( 'Nothing to display.', 'wpmovielibrary' ) . '</p>' : $list;
	}

	/**
	 * Movies whose list (production companies, countries or spoken
	 * languages) holds a value, by name or code, case ignored.
	 *
	 * Lists live in the snapshot, or in the 2.1 meta of movies not
	 * enriched yet. The database narrows the candidates with the JSON
	 * pieces an entry would hold (a plain `LIKE` on the snapshot matched
	 * `FR` in nearly every movie, through its release dates); each
	 * candidate is then checked.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key   `production_companies`, `production_countries` or `spoken_languages`.
	 * @param string $value Name or code.
	 *
	 * @return int[] Movie IDs.
	 */
	private function listed( string $key, string $value ) : array {

		$snapshot = Post_Meta::key( 'snapshot' );
		$json     = fn( $name, $text ) => '"' . $name . '":' . wp_json_encode( $text, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$pieces   = [ $json( 'name', $value ) ];
		if ( 'production_countries' === $key ) {
			$pieces[] = $json( 'iso_3166_1', strtoupper( $value ) ) . ',"name"';
		} elseif ( 'spoken_languages' === $key ) {
			$pieces[] = $json( 'iso_639_1', strtolower( $value ) ) . ',"name"';
			$pieces[] = $json( 'english_name', $value );
		}

		$meta_query = [
			'relation' => 'OR',
			[ 'key' => '_wpmoly_movie_' . $key, 'value' => $value, 'compare' => 'LIKE' ],
		];
		foreach ( $pieces as $piece ) {
			$meta_query[] = [ 'key' => $snapshot, 'value' => $piece, 'compare' => 'LIKE' ];
		}

		$candidates = get_posts( [
			'post_type'      => 'movie',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- 2.1 widget filter, narrowed then checked.
		] );
		update_meta_cache( 'post', $candidates );

		$needle = mb_strtolower( $value );
		$fields = [ 'name', 'iso_3166_1', 'iso_639_1', 'english_name' ];

		return array_values( array_filter( array_map( 'intval', $candidates ), function ( $post_id ) use ( $key, $snapshot, $needle, $fields ) {
			$data = json_decode( (string) get_post_meta( $post_id, $snapshot, true ), true );
			if ( is_array( $data ) ) {
				foreach ( (array) ( $data[ $key ] ?? [] ) as $entry ) {
					foreach ( $fields as $field ) {
						if ( isset( $entry[ $field ] ) && mb_strtolower( (string) $entry[ $field ] ) === $needle ) {
							return true;
						}
					}
				}
				return false;
			}
			$legacy = array_map( 'trim', explode( ',', html_entity_decode( (string) get_post_meta( $post_id, '_wpmoly_movie_' . $key, true ), ENT_QUOTES, 'UTF-8' ) ) );

			return in_array( $needle, array_map( 'mb_strtolower', $legacy ), true );
		} ) );
	}

	/**
	 * Terms of a details taxonomy, slug → name.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key Taxonomy key.
	 *
	 * @return string[]
	 */
	private function terms( string $key ) : array {

		$terms = get_terms( [ 'taxonomy' => Taxonomies::name( $key ), 'hide_empty' => false ] );

		return is_array( $terms ) ? wp_list_pluck( $terms, 'name', 'slug' ) : [];
	}
}
