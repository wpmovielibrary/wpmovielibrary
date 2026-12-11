<?php
/**
 * WPMovieLibrary Dashboard Class extension.
 * 
 * Create a Statistics Widget.
 *
 * @package   WPMovieLibrary
 * @author    Charlie MERLAND <charlie@caercam.org>
 * @license   GPL-3.0
 * @link      https://www.caercam.org/
 * @copyright 2016 CaerCam.org
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPMOLY_Dashboard_Stats_Widget' ) ) :

	class WPMOLY_Dashboard_Stats_Widget extends WPMOLY_Dashboard {

		/**
		 * Widget ID
		 * 
		 * @since    1.0
		 * 
		 * @var      string
		 */
		protected $widget_id = 'wpmoly_dashboard_stats_widget';

		/**
		 * Constructor
		 *
		 * @since   1.0.0
		 */
		public function __construct() {}

		/**
		 * The Widget content.
		 * 
		 * @since    1.0
		 */
		public function dashboard_widget() {

			$count = (array) wp_count_posts( 'movie' );
			$count = array(
				'movie'       => $count['publish'],
				'imported'    => $count['import-draft'],
				'queued'      => $count['import-queued'],
				'draft'       => $count['draft'],
				'total'       => 0,
			);
			$count['total'] = array_sum( $count );
			$count['collections'] = wp_count_terms( 'collection' );
			$count['genres'] = wp_count_terms( 'genre' );
			$count['actors'] = wp_count_terms( 'actor' );
			$count = array_map( 'intval', $count );

			$links = array();
			$list = array(
				'movie' => array(
					'single' => __( 'One movie', 'wpmovielibrary' ),
					/* translators: %d: number of movies (always more than one) */
					'plural' => __( '%d movies', 'wpmovielibrary' ),
					'empty'  => __( 'No movie added yet.', 'wpmovielibrary' ),
					'url'    => admin_url( 'edit.php?post_type=movie' ),
					'icon'   => 'wpmolicon icon-movie',
					'string' => '<a href="%s">%s</a>'
				),
				'draft' => array(
					'single' => __( 'One movie draft', 'wpmovielibrary' ),
					/* translators: %d: number of movies (always more than one) */
					'plural' => __( '%d movies drafts', 'wpmovielibrary' ),
					'empty'  => __( 'No draft', 'wpmovielibrary' ),
					'url'    => admin_url( 'edit.php?post_status=draft&post_type=movie' ),
					'icon'   => 'wpmolicon icon-edit',
					'string' => '<a href="%s">%s</a>'
				),
				'queued' => array(
					'single' => __( 'One queued movie', 'wpmovielibrary' ),
					/* translators: %d: number of movies (always more than one) */
					'plural' => __( '%d queued movies', 'wpmovielibrary' ),
					'empty'  => __( 'No queued movie.', 'wpmovielibrary' ),
					'url'    => admin_url( 'admin.php?page=wpmovielibrary-import&amp;wpmoly_section=wpmoly_import_queue' ),
					'icon'   => 'wpmolicon icon-queued',
					'string' => '<a href="%s">%s</a>'
				),
				'imported' => array(
					'single' => __( 'One imported movie', 'wpmovielibrary' ),
					/* translators: %d: number of movies (always more than one) */
					'plural' => __( '%d imported movies', 'wpmovielibrary' ),
					'empty'  => __( 'No imported movie.', 'wpmovielibrary' ),
					'url'    => admin_url( 'admin.php?page=wpmovielibrary-import&amp;wpmoly_section=wpmoly_imported' ),
					'icon'   => 'wpmolicon icon-import',
					'string' => '<a href="%s">%s</a>'
				)
			);

			foreach ( $list as $status => $data ) {
				if ( isset( $count[ $status ] ) ) {
					$movies = $count[ $status ];
					if ( $movies ) {
						$plural = ( 1 < $movies ? sprintf( $data['plural'], $movies ) : $data['single'] );
						$link = sprintf( $data['string'], $data['url'], $plural, $movies );
					}
					else
						$link = $data['empty'];

					$links[] = '<li><span class="' . $data['icon'] . '"></span> ' . $link . '</li>';

				}
			}

			$links = implode( '', $links );
			extract( $count );

			/* translators: %s: number of movies */
			$movies = sprintf( _n( '<strong>%s</strong> movie', '<strong>%s</strong> movies', $movie, 'wpmovielibrary' ), $movie );
			$movies = sprintf( '<a href="%s">%s</a>', admin_url( 'edit.php?post_type=movie' ), $movies );

			/* translators: %s: number of collections */
			$collections = sprintf( _n( '<strong>%s</strong> collection', '<strong>%s</strong> collections', $collections, 'wpmovielibrary' ), $collections );
			$collections = sprintf( '<a href="%s">%s</a>', admin_url( 'edit-tags.php?taxonomy=collection&post_type=movie' ), $collections );

			/* translators: %s: number of genres */
			$genres = sprintf( _n( '<strong>%s</strong> genre', '<strong>%s</strong> genres', $genres, 'wpmovielibrary' ), $genres );
			$genres = sprintf( '<a href="%s">%s</a>', admin_url( 'edit-tags.php?taxonomy=genre&post_type=movie' ), $genres );

			/* translators: %s: number of actors */
			$actors = sprintf( _n( '<strong>%s</strong> actor', '<strong>%s</strong> actors', $actors, 'wpmovielibrary' ), $actors );
			$actors = sprintf( '<a href="%s">%s</a>', admin_url( 'edit-tags.php?taxonomy=actor&post_type=movie' ), $actors );

			/* translators: 1: number of movies, 2: number of collections, 3: number of genres, 4: number of actors (each one a link) */
			$text = sprintf( __( 'All combined you have a total of %1$s in your library, regrouped in %2$s, %3$s and %4$s.', 'wpmovielibrary' ), $movies, $collections, $genres, $actors );

			echo self::render_admin_template( '/dashboard-statistics/statistics.php', array( 'links' => $links, 'text' => $text ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the template escapes its output
		}

		/**
		 * Widget's configuration callback
		 * 
		 * @since    1.0
		 * 
		 * @param    string    $context box context
		 * @param    mixed     $object gets passed to the box callback function as first parameter
		 */
		public function dashboard_widget_handle( $context, $object ) {}

	}

endif;