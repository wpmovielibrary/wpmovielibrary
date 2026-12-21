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

		if ( 'rating' === $detail ) {
			// Ratings have no archive since 3.0: they lead to the movies.
			$formatter = Formatter::get_instance();
			$archive   = (string) get_post_type_archive_link( 'movie' );
			for ( $rating = 5.0; $rating >= 0.5; $rating -= 0.5 ) {
				$items[] = [
					'label' => empty( $instance['list'] ) ? $formatter->stars( $rating ) : sprintf( '%s ★', number_format_i18n( $rating, 1 ) ),
					'url'   => $archive,
					'count' => null,
				];
			}
		} elseif ( in_array( $detail, Taxonomies::keys( 'details' ), true ) ) {
			$taxonomy = Taxonomies::name( $detail );
			$viewable = is_taxonomy_viewable( $taxonomy );
			$terms    = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => true ] );
			foreach ( is_array( $terms ) ? $terms : [] as $term ) {
				// A private detail (status) has no archive: it leads to the movies, as ratings.
				$link    = $viewable ? get_term_link( $term ) : (string) get_post_type_archive_link( 'movie' );
				$items[] = [ 'label' => esc_html( $term->name ), 'url' => is_wp_error( $link ) ? '' : $link, 'count' => null ];
			}
		}

		/* translators: %s: detail name, such as Media */
		return $this->links( $items, ! empty( $instance['list'] ), sprintf( __( 'Select a %s', 'wpmovielibrary' ), strtolower( Formatter::get_instance()->label( $detail ) ) ) );
	}
}
