<?php
/**
 * Define the importer admin page class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Import\Manager;

/**
 * Render the plugin importer page.
 *
 * Single-action class: instantiated on demand by Backstage and invoked
 * directly. The page is server-side HTML driven by Alpine
 * (`admin/assets/js/importer.js`); drafts and the queue are loaded through
 * the importer REST routes.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Importer {

	use Renderable;

	/**
	 * Render the importer page.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function __invoke() {

		// Only `plugin_page` is needed: the shared layout uses it to flag the
		// active nav item.
		$this->render( 'importer', [
			'plugin_page' => 'wpmovielibrary-importer',
			'state'       => [
				'counts'    => Manager::get_instance()->counts(),
				'maxDrafts' => Manager::MAX_DRAFTS,
				'imageBase' => 'https://image.tmdb.org/t/p/',
				'i18n'      => [
					'notMatched'      => __( 'Not matched with a TMDb movie yet', 'wpmovielibrary' ),
					'match'           => __( 'Match', 'wpmovielibrary' ),
					'change'          => __( 'Change', 'wpmovielibrary' ),
					'noDrafts'        => __( 'No import drafts. Paste a list of titles above to start.', 'wpmovielibrary' ),
					'noSearchResults' => __( 'No drafts match your search.', 'wpmovielibrary' ),
					'noResults'       => __( 'No movie found.', 'wpmovielibrary' ),
					/* translators: 1: current page, 2: number of pages */
					'page'            => __( '%1$d of %2$d', 'wpmovielibrary' ),
					/* translators: %s: movie title */
					'matching'        => __( 'Match “%s”', 'wpmovielibrary' ),
					/* translators: %s: movie title */
					'removeFromQueue' => __( 'Remove “%s” from the queue', 'wpmovielibrary' ),
					/* translators: %s: number of movies */
					'more'            => __( 'and %s more…', 'wpmovielibrary' ),
					/* translators: %d: seconds */
					'waiting'         => __( 'TMDb asked to slow down, resuming in %d s', 'wpmovielibrary' ),
					'pause'           => __( 'Pause', 'wpmovielibrary' ),
					'pausing'         => __( 'Pausing…', 'wpmovielibrary' ),
					'failed'          => __( 'Failed, see the log', 'wpmovielibrary' ),
					'directedBy'      => __( 'by', 'wpmovielibrary' ),
					'steps'           => [
						'data'     => __( 'Importing details…', 'wpmovielibrary' ),
						'poster'   => __( 'Downloading the poster…', 'wpmovielibrary' ),
						'backdrop' => __( 'Downloading the backdrop…', 'wpmovielibrary' ),
						'publish'  => __( 'Publishing…', 'wpmovielibrary' ),
					],
				],
			],
		] );
	}
}
