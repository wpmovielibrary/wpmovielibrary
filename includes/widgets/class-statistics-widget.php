<?php
/**
 * Define the statistics widget.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Registrars\Taxonomies;

/**
 * 2.1's statistics widget: a sentence counting the library, with
 * `%total%`, `%collections%`, `%genres%`, `%actors%` and, since 3.0,
 * `%directors%` markers.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Statistics_Widget extends Widget {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function __construct() {

		parent::__construct(
			'wpmoly-statistics-widget',
			__( 'Movie Statistics', 'wpmovielibrary' ),
			[
				'classname'   => 'wpmoly-statistics-widget',
				'description' => __( 'A few numbers about your movie library.', 'wpmovielibrary' ),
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

		return [
			'title'       => [ 'type' => 'text', 'label' => __( 'Title', 'wpmovielibrary' ), 'default' => __( 'Statistics', 'wpmovielibrary' ) ],
			'description' => [ 'type' => 'text', 'label' => __( 'Description', 'wpmovielibrary' ), 'default' => '' ],
			'format'      => [
				'type'    => 'textarea',
				'label'   => __( 'Text', 'wpmovielibrary' ),
				// %token% markers are replaced with str_replace(), not sprintf(); 2.1 wordings, kept for their translations.
				// phpcs:disable WordPress.WP.I18n.UnorderedPlaceholdersText
				/* translators: keep the %total%, %collections%, %genres% and %actors% markers untranslated: they are replaced with counts. */
				'default' => __( 'All combined you have a total of %total% in your library, regrouped in %collections%, %genres% and %actors%.', 'wpmovielibrary' ),
				/* translators: keep the %total%, %collections%, %genres%, %actors% and %directors% markers untranslated. */
				'help'    => __( 'Markers: %total%, %collections%, %genres%, %actors%, %directors%.', 'wpmovielibrary' ),
				// phpcs:enable
			],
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

		return 'wpmoly-widget wpmoly-statistics';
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

		$movies = (int) ( wp_count_posts( 'movie' )->publish ?? 0 );
		$counts = [];
		foreach ( [ 'collection', 'genre', 'actor', 'director' ] as $key ) {
			$count          = wp_count_terms( [ 'taxonomy' => Taxonomies::name( $key ), 'hide_empty' => true ] );
			$counts[ $key ] = is_wp_error( $count ) ? 0 : (int) $count;
		}

		$link = static function ( string $url, string $text ) : string {
			return '' === $url ? $text : '<a href="' . esc_url( $url ) . '">' . $text . '</a>';
		};

		$strong = static fn( int $count ) => '<strong>' . esc_html( number_format_i18n( $count ) ) . '</strong>';

		// Taxonomies have no page listing their terms (2.1's archive pages
		// are gone): only the movies are linked.
		$markers = [
			/* translators: %s: number of movies */
			'%total%'       => $link( (string) get_post_type_archive_link( 'movie' ), sprintf( _n( '%s movie', '%s movies', $movies, 'wpmovielibrary' ), $strong( $movies ) ) ),
			/* translators: %s: number of collections */
			'%collections%' => sprintf( _n( '%s collection', '%s collections', $counts['collection'], 'wpmovielibrary' ), $strong( $counts['collection'] ) ),
			/* translators: %s: number of genres */
			'%genres%'      => sprintf( _n( '%s genre', '%s genres', $counts['genre'], 'wpmovielibrary' ), $strong( $counts['genre'] ) ),
			/* translators: %s: number of actors */
			'%actors%'      => sprintf( _n( '%s actor', '%s actors', $counts['actor'], 'wpmovielibrary' ), $strong( $counts['actor'] ) ),
			/* translators: %s: number of directors */
			'%directors%'   => sprintf( _n( '%s director', '%s directors', $counts['director'], 'wpmovielibrary' ), $strong( $counts['director'] ) ),
		];

		$text = wpautop( wp_kses( (string) $instance['format'], [ 'ul' => [], 'ol' => [], 'li' => [], 'p' => [], 'span' => [], 'em' => [], 'i' => [], 'strong' => [], 'b' => [], 'br' => [] ] ) );

		return '<div class="wpmovielibrary-statistics">' . wp_kses_post( str_replace( array_keys( $markers ), array_values( $markers ), $text ) ) . '</div>';
	}
}
