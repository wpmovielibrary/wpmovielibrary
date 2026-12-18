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
				$args['orderby']  = 'meta_value_num';
				$args['meta_key'] = Post_Meta::key( 'rating' );
				if ( 'all' !== $instance['select_rating'] ) {
					$args['meta_query'] = [ [ 'key' => Post_Meta::key( 'rating' ), 'value' => (float) $instance['select_rating'], 'type' => 'DECIMAL(3,1)' ] ];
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
					// Lists live in the snapshot, or in the 2.1 meta of
					// movies not enriched yet.
					$args['meta_query'] = [
						'relation' => 'OR',
						[ 'key' => Post_Meta::key( 'snapshot' ), 'value' => $value, 'compare' => 'LIKE' ],
						[ 'key' => '_wpmoly_movie_' . $key, 'value' => $value, 'compare' => 'LIKE' ],
					];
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
