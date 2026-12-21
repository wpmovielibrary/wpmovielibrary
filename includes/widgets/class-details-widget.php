<?php
/**
 * Define the details widget.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Display\Formatter;
use WPMovieLibrary\Display\Legacy_Archives;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;

/**
 * 2.1's details widget: the values of a detail (status, media…), linked
 * to their archives.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Details_Widget extends Widget {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function __construct() {

		parent::__construct(
			'wpmovielibrary-details-widget',
			__( 'Movie Details', 'wpmovielibrary' ),
			[
				'classname'   => 'wpmovielibrary-details-widget',
				'description' => __( 'The values of a movie detail (status, media…), linked to their movies.', 'wpmovielibrary' ),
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

		$formatter = Formatter::get_instance();
		$details   = [];
		foreach ( [ 'status', 'media', 'rating', 'language', 'subtitles', 'format' ] as $key ) {
			$details[ $key ] = $formatter->label( $key );
		}

		return [
			'title'       => [ 'type' => 'text', 'label' => __( 'Title', 'wpmovielibrary' ), 'default' => __( 'Movie Details', 'wpmovielibrary' ) ],
			'description' => [ 'type' => 'text', 'label' => __( 'Description', 'wpmovielibrary' ), 'default' => '' ],
			'detail'      => [ 'type' => 'select', 'label' => __( 'Detail', 'wpmovielibrary' ), 'default' => 'status', 'choices' => $details ],
			'list'        => [ 'type' => 'checkbox', 'label' => __( 'Show as dropdown', 'wpmovielibrary' ), 'default' => 0 ],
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

		return 'wpmoly details ' . sanitize_html_class( (string) $instance['detail'] );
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

		$detail = (string) $instance['detail'];
		$items  = [];

		$archives = Legacy_Archives::get_instance();
		$legacy   = $archives->enabled();

		if ( 'rating' === $detail && $legacy ) {
			// As 2.1: every rating with its 2.1 label, linked to the
			// movies with that rating (`/movies/rating/3.5/`).
			$formatter = Formatter::get_instance();
			foreach ( $this->rating_labels() as $rating => $label ) {
				$items[] = [
					'label' => ! empty( $instance['list'] )
						? sprintf( '%s (%s&#9733;)', $label, $rating )
						: '<span class="movie-rating-display">' . $formatter->stars( (float) $rating ) . ' <span class="rating-label">' . esc_html( $label ) . '</span></span>',
					'url'   => $archives->url( [ 'key' => 'rating', 'value' => $rating ] ),
					'count' => null,
				];
			}

			return $this->links( $items, ! empty( $instance['list'] ), __( 'Select a rating', 'wpmovielibrary' ) );
		}

		if ( 'rating' === $detail ) {
		} elseif ( in_array( $detail, Taxonomies::keys( 'details' ), true ) ) {
			$taxonomy = Taxonomies::name( $detail );
			$viewable = is_taxonomy_viewable( $taxonomy );
			$terms    = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => true ] );
			foreach ( is_array( $terms ) ? $terms : [] as $term ) {
				// A private detail (status) has no archive: its 2.1 URL on a
				// 2.1 site, else the movies.
				if ( $viewable ) {
					$link = get_term_link( $term );
				} else {
					$link = $legacy ? $archives->url( [ 'key' => $detail, 'value' => $term->slug ] ) : (string) get_post_type_archive_link( 'movie' );
				}
				$items[] = [ 'label' => esc_html( $term->name ), 'url' => is_wp_error( $link ) ? '' : $link, 'count' => null ];
			}
		}

		/* translators: %s: detail name, such as Media */
		// Whole sentences: a lowercased label inside "Select a %s" cannot
		// be translated (gender, articles, capitals).
		$prompts = [
			'status'    => __( 'Select a status', 'wpmovielibrary' ),
			'media'     => __( 'Select a media', 'wpmovielibrary' ),
			'language'  => __( 'Select a language', 'wpmovielibrary' ),
			'subtitles' => __( 'Select subtitles', 'wpmovielibrary' ),
			'format'    => __( 'Select a format', 'wpmovielibrary' ),
		];

		return $this->links( $items, ! empty( $instance['list'] ), $prompts[ $detail ] ?? __( 'Select', 'wpmovielibrary' ) );
	}
	/**
	 * The 2.1 rating labels, by rating (2.1 wordings, so its translations
	 * apply).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return string[]
	 */
	private function rating_labels() : array {

		return [
			'0.0' => __( 'Not rated', 'wpmovielibrary' ),
			'0.5' => __( 'Junk', 'wpmovielibrary' ),
			'1.0' => __( 'Very bad', 'wpmovielibrary' ),
			'1.5' => __( 'Bad', 'wpmovielibrary' ),
			'2.0' => __( 'Not that bad', 'wpmovielibrary' ),
			'2.5' => __( 'Average', 'wpmovielibrary' ),
			'3.0' => __( 'Not bad', 'wpmovielibrary' ),
			'3.5' => __( 'Good', 'wpmovielibrary' ),
			'4.0' => __( 'Very good', 'wpmovielibrary' ),
			'4.5' => __( 'Excellent', 'wpmovielibrary' ),
			'5.0' => __( 'Masterpiece', 'wpmovielibrary' ),
		];
	}

	/**
	 * Number of published movies by rating.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return int[] Count by rating (`'3.5'`).
	 */
	private function rating_counts() : array {

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one grouped count for the widget.
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT CAST( m.meta_value AS DECIMAL(3,1) ) AS rating, COUNT(*) AS movies FROM {$wpdb->postmeta} m
			INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'movie' AND p.post_status = 'publish'
			WHERE m.meta_key = %s AND m.meta_value <> '' GROUP BY rating",
			Post_Meta::key( 'rating' )
		) );

		$counts = [];
		foreach ( (array) $rows as $row ) {
			$counts[ number_format( (float) $row->rating, 1, '.', '' ) ] = (int) $row->movies;
		}

		return $counts;
	}
}
