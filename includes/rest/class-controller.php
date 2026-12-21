<?php
/**
 * Define the plugin REST API controller class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\REST;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WPMovieLibrary\Import\Enrichment;
use WPMovieLibrary\Import\Manager;
use WPMovieLibrary\Migration\Migration;
use WPMovieLibrary\Query\Movies;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\TMDb\Client;
use WPMovieLibrary\TMDb\Images;
use WPMovieLibrary\TMDb\Mapper;
use WPMovieLibrary\TMDb\Movie_Importer;

/**
 * Register the plugin's REST routes, under `wpmovielibrary/v1`.
 *
 * - `GET  /tmdb/search`         — search TMDb movies by title.
 * - `GET  /tmdb/movies/{id}`    — normalized TMDb details, for preview.
 * - `GET  /movies`              — search, filter, sort and page the library.
 * - `POST /movies/{id}/import`  — import TMDb meta and terms into a movie.
 * - `POST /movies/{id}/images`  — download a poster or backdrop.
 * - `POST /movies/{id}/actors`  — actor term of a member of the snapshot cast.
 * - `GET  /import`              — import drafts or queued movies.
 * - `POST /import`              — create import drafts from titles.
 * - `POST /import/{action}`     — enqueue, dequeue or delete movies.
 * - `POST /import/{id}/match`   — import a TMDb movie into a draft.
 * - `POST /import/{id}/step`    — run one step of the import queue.
 * - `GET  /enrichment`          — TMDb enrichment state.
 * - `GET  /enrichment/movies`   — movies to enrich.
 * - `POST /enrichment/{id}`     — enrich one movie.
 * - `POST /enrichment/retry`    — forget the enrichment failures.
 * - `GET  /migration`           — 2.1 migration state and settings report.
 * - `POST /migration/batch`     — migrate a batch of movies.
 * - `POST /migration/dismiss`   — hide the settings report notice.
 *
 * Permissions and parameters: the REST API table of AGENTS.md.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Controller {

	/**
	 * REST namespace.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const NAMESPACE = 'wpmovielibrary/v1';

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Controller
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
	 * @return Controller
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

		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
		add_action( 'rest_api_init', [ $this, 'register_fields' ] );
	}

	/**
	 * Expose the TMDb snapshot, the values mapped from it and the images
	 * already downloaded on movies, read-only, in the `edit` context.
	 *
	 * The snapshot is written server-side only; it is never accepted from
	 * an editor save.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register_fields() {

		register_rest_field( 'movie', 'tmdb_snapshot', [
			'get_callback' => fn( $movie ) => Movie_Importer::get_instance()->snapshot( (int) $movie['id'] ) ?: null,
			'schema'       => [
				'description' => __( 'TMDb snapshot: the trimmed TMDb response and its `_fetched` envelope.', 'wpmovielibrary' ),
				'type'        => [ 'object', 'null' ],
				'context'     => [ 'edit' ],
				'readonly'    => true,
			],
		] );

		register_rest_field( 'movie', 'tmdb_images', [
			'get_callback' => fn( $movie ) => (object) Images::get_instance()->attachments( (int) $movie['id'] ),
			'schema'       => [
				'description' => __( 'TMDb images already downloaded for the movie: attachment `id`, `type` and `url` by TMDb path.', 'wpmovielibrary' ),
				'type'        => 'object',
				'context'     => [ 'edit' ],
				'readonly'    => true,
			],
		] );

		register_rest_field( 'movie', 'tmdb_values', [
			'get_callback' => fn( $movie ) => Movie_Importer::get_instance()->values( (int) $movie['id'] ),
			'schema'       => [
				'description' => __( 'What the TMDb snapshot gives for each meta and taxonomy, to tell edited fields from TMDb ones.', 'wpmovielibrary' ),
				'type'        => [ 'object', 'null' ],
				'context'     => [ 'edit' ],
				'readonly'    => true,
			],
		] );
	}

	/**
	 * Register the REST routes.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register_routes() {

		register_rest_route( self::NAMESPACE, '/tmdb/search', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'search' ],
			'permission_callback' => [ $this, 'can_search' ],
			'args'                => [
				'query' => [
					'type'              => 'string',
					'required'          => true,
					'minLength'         => 1,
					'sanitize_callback' => 'sanitize_text_field',
				],
				'year' => [
					'type'    => 'integer',
					'default' => 0,
					'minimum' => 0,
				],
				'page' => [
					'type'    => 'integer',
					'default' => 1,
					'minimum' => 1,
					'maximum' => 500,
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/tmdb/movies/(?P<tmdb_id>\d+)', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'details' ],
			'permission_callback' => [ $this, 'can_search' ],
			'args'                => [
				'tmdb_id' => [
					'type'    => 'integer',
					'minimum' => 1,
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/movies', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'movies' ],
			'permission_callback' => [ $this, 'can_list_movies' ],
			'args'                => Movies::get_instance()->schema(),
		] );

		register_rest_route( self::NAMESPACE, '/movies/(?P<id>\d+)/import', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'import' ],
			'permission_callback' => [ $this, 'can_edit_movie' ],
			'args'                => [
				'id' => [
					'type'    => 'integer',
					'minimum' => 1,
				],
				'tmdb_id' => [
					'type'     => 'integer',
					'required' => true,
					'minimum'  => 1,
				],
				'update_title' => [
					'type'    => 'boolean',
					'default' => false,
				],
				'refresh' => [
					'type'    => 'boolean',
					'default' => false,
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/movies/(?P<id>\d+)/images', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'download_image' ],
			'permission_callback' => [ $this, 'can_upload_image' ],
			'args'                => [
				'id' => [
					'type'    => 'integer',
					'minimum' => 1,
				],
				'type' => [
					'type'     => 'string',
					'required' => true,
					'enum'     => Images::TYPES,
				],
				'path' => [
					'type'              => 'string',
					'required'          => true,
					'validate_callback' => fn( $path ) => is_string( $path ) && Images::get_instance()->is_valid_path( $path ),
				],
				'featured' => [
					'type' => 'boolean',
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/movies/(?P<id>\d+)/actors', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'cast_actor' ],
			'permission_callback' => [ $this, 'can_edit_movie' ],
			'args'                => [
				'id'        => [
					'type'    => 'integer',
					'minimum' => 1,
				],
				'person_id' => [
					'type'     => 'integer',
					'required' => true,
					'minimum'  => 1,
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/import', [
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'import_items' ],
				'permission_callback' => [ $this, 'can_import' ],
				'args'                => [
					'status'   => [
						'type'    => 'string',
						'enum'    => [ Manager::DRAFT, Manager::QUEUED ],
						'default' => Manager::DRAFT,
					],
					'page'     => [
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					],
					'per_page' => [
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
						'default' => 20,
					],
					'search'   => [
						'type'    => 'string',
						'default' => '',
					],
					'exclude'  => [
						'type'    => 'array',
						'items'   => [ 'type' => 'integer' ],
						'default' => [],
					],
					'orderby'  => [
						'type'    => 'string',
						'enum'    => [ 'date', 'title' ],
						'default' => 'date',
					],
					'order'    => [
						'type'    => 'string',
						'enum'    => [ 'asc', 'desc' ],
						'default' => 'desc',
					],
				],
			],
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'create_drafts' ],
				'permission_callback' => [ $this, 'can_import' ],
				'args'                => [
					'titles' => [
						'type'     => 'array',
						'required' => true,
						'items'    => [ 'type' => 'string' ],
						'maxItems' => Manager::MAX_DRAFTS,
					],
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/import/(?P<action>enqueue|dequeue|delete)', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'import_action' ],
			'permission_callback' => [ $this, 'can_import' ],
			'args'                => [
				'ids' => [
					'type'     => 'array',
					'required' => true,
					'items'    => [ 'type' => 'integer', 'minimum' => 1 ],
					'maxItems' => Manager::MAX_DRAFTS,
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/import/(?P<id>\d+)/match', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'import_match' ],
			'permission_callback' => [ $this, 'can_import' ],
			'args'                => [
				'tmdb_id' => [
					'type'     => 'integer',
					'required' => true,
					'minimum'  => 1,
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/import/(?P<id>\d+)/step', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'import_step' ],
			'permission_callback' => [ $this, 'can_import' ],
			'args'                => [
				'step' => [
					'type'     => 'string',
					'required' => true,
					'enum'     => Manager::STEPS,
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/enrichment', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'enrichment' ],
			'permission_callback' => [ $this, 'can_migrate' ],
		] );

		register_rest_route( self::NAMESPACE, '/enrichment/movies', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'enrichment_movies' ],
			'permission_callback' => [ $this, 'can_migrate' ],
			'args'                => [
				'page'     => [
					'type'    => 'integer',
					'minimum' => 1,
					'default' => 1,
				],
				'per_page' => [
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 500,
					'default' => 100,
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/enrichment/(?P<id>\d+)', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'enrich' ],
			'permission_callback' => [ $this, 'can_migrate' ],
			'args'                => [
				'id' => [
					'type'    => 'integer',
					'minimum' => 1,
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/enrichment/retry', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'enrichment_retry' ],
			'permission_callback' => [ $this, 'can_migrate' ],
		] );

		register_rest_route( self::NAMESPACE, '/migration', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'migration' ],
			'permission_callback' => [ $this, 'can_migrate' ],
		] );

		register_rest_route( self::NAMESPACE, '/migration/batch', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'migration_batch' ],
			'permission_callback' => [ $this, 'can_migrate' ],
			'args'                => [
				'retry' => [
					'type'    => 'boolean',
					'default' => false,
				],
			],
		] );

		register_rest_route( self::NAMESPACE, '/migration/dismiss', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'migration_dismiss' ],
			'permission_callback' => [ $this, 'can_migrate' ],
		] );
	}

	/**
	 * Get the migration state.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return WP_REST_Response
	 */
	public function migration() {

		return rest_ensure_response( Migration::get_instance()->summary() );
	}

	/**
	 * Migrate a batch of movies.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response
	 */
	public function migration_batch( WP_REST_Request $request ) {

		$migration = Migration::get_instance();
		$migration->batch( 2.0, 50, (bool) $request->get_param( 'retry' ) );

		return rest_ensure_response( $migration->summary() );
	}

	/**
	 * Hide the settings report from the admin notice.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return WP_REST_Response
	 */
	public function migration_dismiss() {

		Migration::get_instance()->dismiss_report();

		return $this->migration();
	}

	/**
	 * Search TMDb movies.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function search( WP_REST_Request $request ) {

		$query  = trim( (string) $request['query'] );
		$client = Client::get_instance();
		$mapper = Mapper::get_instance();

		// Direct ids: `tmdb:{id}` (or a bare number) and IMDb `tt…` ids.
		if ( preg_match( '/^(?:tmdb:)?(\d{1,10})$/i', $query, $match ) ) {
			$movie = $client->get_movie( (int) $match[1] );
			if ( is_wp_error( $movie ) ) {
				// An unknown id is no result, not an error.
				return 'wpmoly_tmdb_not_found' === $movie->get_error_code() ? rest_ensure_response( $mapper->search_results( [] ) ) : $movie;
			}
			return rest_ensure_response( $mapper->search_results( [ 'results' => [ $movie ], 'total_results' => 1, 'total_pages' => 1 ] ) );
		}

		if ( preg_match( '/^tt\d{5,10}$/i', $query ) ) {
			$found = $client->find_imdb( strtolower( $query ) );
			if ( is_wp_error( $found ) ) {
				return $found;
			}
			$results = (array) ( $found['movie_results'] ?? [] );
			return rest_ensure_response( $mapper->search_results( [ 'results' => $results, 'total_results' => count( $results ), 'total_pages' => 1 ] ) );
		}

		$response = $client->search_movies(
			$query,
			(int) $request['year'],
			(int) $request['page']
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return rest_ensure_response( Mapper::get_instance()->search_results( $response ) );
	}

	/**
	 * Get normalized TMDb details for a movie, without importing them.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function details( WP_REST_Request $request ) {

		$response = Client::get_instance()->get_movie( (int) $request['tmdb_id'] );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return rest_ensure_response( Mapper::get_instance()->movie( $response ) );
	}

	/**
	 * Import TMDb meta and terms into a movie.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function import( WP_REST_Request $request ) {

		$result = Movie_Importer::get_instance()->import(
			(int) $request['id'],
			(int) $request['tmdb_id'],
			(bool) $request['update_title'],
			(bool) $request['refresh']
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * The actor term of a member of a movie's TMDb cast, created when
	 * there is none. The movie is not changed: the editor adds the term
	 * to its actors, saved with the movie.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error `id`, `name` and `meta` (TMDb id),
	 *                                   as the core term endpoint.
	 */
	public function cast_actor( WP_REST_Request $request ) {

		$term_id = Movie_Importer::get_instance()->cast_term( (int) $request['id'], (int) $request['person_id'] );
		if ( is_wp_error( $term_id ) ) {
			return $term_id;
		}

		$term = get_term( $term_id );

		return rest_ensure_response( [
			'id'   => (int) $term_id,
			'name' => html_entity_decode( (string) ( $term->name ?? '' ), ENT_QUOTES, 'UTF-8' ),
			'meta' => [ Post_Meta::key( 'tmdb_id' ) => (int) $request['person_id'] ],
		] );
	}

	/**
	 * Download a TMDb poster or backdrop and attach it to a movie.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function download_image( WP_REST_Request $request ) {

		$result = Images::get_instance()->download(
			(int) $request['id'],
			$request['type'],
			$request['path'],
			$request->has_param( 'featured' ) ? (bool) $request['featured'] : null
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$response = rest_ensure_response( $result );
		$response->set_status( $result['existing'] ? 200 : 201 );

		return $response;
	}

	/**
	 * List import drafts or queued movies, with the importer counts.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response
	 */
	public function import_items( WP_REST_Request $request ) {

		$manager = Manager::get_instance();
		$result  = $manager->items( $request['status'], [
			'page'     => $request['page'],
			'per_page' => $request['per_page'],
			'search'   => $request['search'],
			'exclude'  => $request['exclude'],
			'orderby'  => $request['orderby'],
			'order'    => $request['order'],
		] );

		return rest_ensure_response( $result + [ 'counts' => $manager->counts() ] );
	}

	/**
	 * Search, filter, sort and page the library's movies.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response
	 */
	public function movies( WP_REST_Request $request ) {

		$query  = Movies::get_instance();
		$result = $query->query( $request->get_params() );

		return rest_ensure_response( $result + [ 'counts' => $query->counts() ] );
	}

	/**
	 * Create import drafts from a list of titles.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_drafts( WP_REST_Request $request ) {

		$manager = Manager::get_instance();
		$items   = $manager->create_drafts( (array) $request['titles'] );
		if ( is_wp_error( $items ) ) {
			return $items;
		}

		$response = rest_ensure_response( [ 'items' => $items, 'counts' => $manager->counts() ] );
		$response->set_status( 201 );

		return $response;
	}

	/**
	 * Queue, unqueue or delete import items.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response
	 */
	public function import_action( WP_REST_Request $request ) {

		$manager = Manager::get_instance();
		$action  = (string) $request['action'];
		$ids     = $manager->$action( (array) $request['ids'] );

		return rest_ensure_response( [ 'ids' => $ids, 'counts' => $manager->counts() ] );
	}

	/**
	 * Match an import draft with a TMDb movie.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function import_match( WP_REST_Request $request ) {

		$item = Manager::get_instance()->match( (int) $request['id'], (int) $request['tmdb_id'] );

		return is_wp_error( $item ) ? $item : rest_ensure_response( $item );
	}

	/**
	 * Run one step of a queued movie.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function import_step( WP_REST_Request $request ) {

		$manager = Manager::get_instance();
		$result  = $manager->step( (int) $request['id'], (string) $request['step'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result + [ 'counts' => $manager->counts() ] );
	}

	/**
	 * Get the enrichment state.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return WP_REST_Response
	 */
	public function enrichment() {

		return rest_ensure_response( Enrichment::get_instance()->summary() );
	}

	/**
	 * List the movies to enrich.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response
	 */
	public function enrichment_movies( WP_REST_Request $request ) {

		return rest_ensure_response( Enrichment::get_instance()->movies( (int) $request['page'], (int) $request['per_page'] ) );
	}

	/**
	 * Enrich one movie from TMDb.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function enrich( WP_REST_Request $request ) {

		$result = Enrichment::get_instance()->enrich( (int) $request['id'] );

		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * Forget the enrichment failures.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return WP_REST_Response
	 */
	public function enrichment_retry() {

		$enrichment = Enrichment::get_instance();
		$enrichment->retry();

		return rest_ensure_response( $enrichment->summary() );
	}

	/**
	 * Permission: list the library's movies, drafts included.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return bool
	 */
	public function can_list_movies() : bool {

		$type = get_post_type_object( 'movie' );

		return $type && current_user_can( $type->cap->edit_posts );
	}

	/**
	 * Permission callback for the importer routes: the importer page's
	 * capability. Each movie is checked again by the import manager.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return bool
	 */
	public function can_import() : bool {

		return current_user_can( 'manage_options' );
	}

	/**
	 * Permission callback for the TMDb read routes.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return bool
	 */
	public function can_search() : bool {

		// Whoever may edit movies, as the movie list.
		return $this->can_list_movies();
	}

	/**
	 * Permission callback for the migration routes.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return bool
	 */
	public function can_migrate() : bool {

		return current_user_can( 'manage_options' );
	}

	/**
	 * Permission callback for the movie import route.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return bool|WP_Error
	 */
	public function can_edit_movie( WP_REST_Request $request ) {

		$post = get_post( (int) $request['id'] );
		if ( ! $post || 'movie' !== $post->post_type ) {
			return new WP_Error( 'wpmoly_invalid_movie', __( 'Invalid movie.', 'wpmovielibrary' ), [ 'status' => 404 ] );
		}

		if ( 'trash' === $post->post_status ) {
			return new WP_Error( 'wpmoly_trashed_movie', __( 'This movie is in the trash: restore it first.', 'wpmovielibrary' ), [ 'status' => 409 ] );
		}

		return current_user_can( 'edit_post', $post->ID );
	}

	/**
	 * Permission callback for the image download route.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return bool|WP_Error
	 */
	public function can_upload_image( WP_REST_Request $request ) {

		$can_edit = $this->can_edit_movie( $request );
		if ( true !== $can_edit ) {
			return $can_edit;
		}

		return current_user_can( 'upload_files' );
	}
}
