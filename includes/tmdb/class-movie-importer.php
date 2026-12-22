<?php
/**
 * Define the TMDb movie importer class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\TMDb;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;
use WPMovieLibrary\Settings;

use WP_Error;

/**
 * Import TMDb data into a movie post: snapshot, meta and terms.
 *
 * Shared by the movie editor block and the bulk importer through the
 * `wpmovielibrary/v1/movies/{id}/import` REST route. Images are handled
 * separately by `Images`, so that metadata imports stay fast.
 *
 * The TMDb response, trimmed by `trim()`, is stored as the snapshot
 * (`_wpmovielibrary_snapshot`, `docs/data-model-3.0.md` 3.2); meta and terms
 * hold effective values derived from it. On a refresh, the refresh rule applies: a field whose effective
 * value still equals what the previous snapshot gave is updated; a field that
 * differs was edited by the user and is kept. On a first sync (no snapshot at
 * all: migrated 2.1 movie, fields typed by hand), non-empty fields are kept
 * and only empty ones filled. After another movie was picked (snapshot of
 * another TMDb id), every field is replaced.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Movie_Importer {

	/**
	 * Data format version written to `_wpmovielibrary_schema`.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const SCHEMA = 1;

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Movie_Importer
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
	 * @return Movie_Importer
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
	private function init() {}

	/**
	 * Fetch a movie from TMDb and write it to a movie post.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int  $post_id      Movie post ID.
	 * @param int  $tmdb_id      TMDb movie ID.
	 * @param bool $update_title Whether to replace the post title with the
	 *                           TMDb title (refresh rule applies). The block
	 *                           editor manages the title itself; the bulk
	 *                           importer needs this.
	 * @param bool $fresh        Bypass the TMDb response cache (refresh).
	 *
	 * @return array|WP_Error {
	 *     @type array    $meta    Effective meta after the import, by key.
	 *     @type array    $terms   Effective term names after the import, by
	 *                             taxonomy key.
	 *     @type array    $images  TMDb paths of the `poster` and `backdrop`.
	 *     @type string[] $kept    Meta and taxonomy keys kept because the
	 *                             user had edited them.
	 *     @type array    $fetched Snapshot envelope: `date`, `language`,
	 *                             `country`, `source`.
	 * } Or an error.
	 */
	public function import( int $post_id, int $tmdb_id, bool $update_title = false, bool $fresh = false ) {

		$post = get_post( $post_id );
		if ( ! $post || 'movie' !== $post->post_type ) {
			return new WP_Error( 'wpmoly_invalid_movie', __( 'Invalid movie.', 'wpmovielibrary' ), [ 'status' => 404 ] );
		}

		$client   = Client::get_instance();
		$response = $client->get_movie( $tmdb_id, $fresh );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( $tmdb_id !== (int) ( $response['id'] ?? 0 ) ) {
			return new WP_Error( 'wpmoly_tmdb_invalid_response', __( 'TMDb returned an invalid response.', 'wpmovielibrary' ), [ 'status' => 502 ] );
		}

		// Map from the trimmed response, so that the next refresh compares
		// against exactly what the stored snapshot gives.
		$response = $this->trim( $response );
		$mapper   = Mapper::get_instance();
		$previous = $this->snapshot( $post_id );
		// First sync: no snapshot at all (migrated 2.1 movie, fields typed
		// by hand). What the movie holds cannot be told from TMDb's values,
		// so it is all kept and only empty fields are filled. Another TMDb
		// id than the movie had (snapshot or meta) means the user picked
		// another movie: everything is replaced.
		$known = (int) get_post_meta( $post_id, Post_Meta::key( 'tmdb_id' ), true );
		$first = ! $previous && ( ! $known || $known === $tmdb_id );
		if ( $tmdb_id !== (int) ( $previous['id'] ?? 0 ) ) {
			$previous = [];
		}

		$data = $this->filter_terms( $mapper->movie( $response ), $response );
		$old  = $previous ? $this->mapped( $previous ) : null;
		$kept = [];

		foreach ( Post_Meta::keys( 'movie' ) as $key ) {
			if ( ! array_key_exists( $key, $data['meta'] ) ) {
				continue;
			}
			$meta_key = Post_Meta::key( $key );
			if ( $first && ! $this->blank( get_post_meta( $post_id, $meta_key, true ) )
				&& ! $this->same( get_post_meta( $post_id, $meta_key, true ), $data['meta'][ $key ] ) ) {
				$kept[] = $key;
				continue;
			}
			if ( $old && metadata_exists( 'post', $post_id, $meta_key )
				&& ! $this->same( get_post_meta( $post_id, $meta_key, true ), $old['meta'][ $key ] ?? '' ) ) {
				$kept[] = $key;
				continue;
			}
			// update_post_meta() unslashes its value; slash it first so
			// backslashes in TMDb strings survive.
			update_post_meta( $post_id, $meta_key, wp_slash( $data['meta'][ $key ] ) );
		}

		foreach ( $data['terms'] as $taxonomy => $terms ) {
			// Compared as sets of term ids (only sortable taxonomies keep an
			// order), so that a term renamed on the site or on TMDb, or
			// stored with entities (`&amp;`), is still the same term.
			$current = $this->term_ids( $post_id, $taxonomy );
			if ( ( $old && $current !== $this->find_terms( $taxonomy, $old['terms'][ $taxonomy ] ?? [] ) )
				|| ( $first && $current && $current !== $this->find_terms( $taxonomy, $terms ) ) ) {
				$kept[] = $taxonomy;
				continue;
			}
			$result = $this->set_terms( $post_id, $taxonomy, $terms );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		$fetched = [
			'date'     => gmdate( 'c' ),
			'language' => $client->language(),
			'country'  => (string) Settings::get_instance()->get( 'tmdb.country' ),
			'source'   => $client->source(),
		];

		// What this snapshot gave, kept with it: the next refresh compares
		// the movie with these values, not with the snapshot mapped again
		// under settings, filters or code that may have changed since (a
		// new country setting would make the local release look edited).
		$envelope = $fetched + [
			'values' => [
				'meta'  => $data['meta'],
				'terms' => $data['terms'],
			],
		];

		update_post_meta( $post_id, Post_Meta::key( 'snapshot' ), wp_slash( (string) wp_json_encode(
			[ '_fetched' => $envelope ] + $response,
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		) ) );
		update_post_meta( $post_id, Post_Meta::key( 'schema' ), self::SCHEMA );

		$title = $data['meta']['title'];
		$title_free = $first ? in_array( $post->post_title, [ '', $title ], true ) : ( ! $old || in_array( $post->post_title, [ '', $old['meta']['title'] ], true ) );
		if ( $update_title && '' !== $title && $title_free ) {
			wp_update_post( wp_slash( [
				'ID'         => $post_id,
				'post_title' => $title,
			] ) );
		} elseif ( $update_title && '' !== $title ) {
			$kept[] = 'post_title';
		}

		$meta = [];
		foreach ( array_keys( $data['meta'] ) as $key ) {
			$meta[ $key ] = get_post_meta( $post_id, Post_Meta::key( $key ), true );
		}

		$terms = [];
		foreach ( array_keys( $data['terms'] ) as $taxonomy ) {
			$terms[ $taxonomy ] = $this->term_names( $post_id, $taxonomy );
		}

		return [
			'meta'    => $meta,
			'terms'   => $terms,
			'images'  => $data['images'],
			'kept'    => $kept,
			'fetched' => $fetched,
		];
	}

	/**
	 * Trim a TMDb response before it is stored and mapped.
	 *
	 * Keeps every image but only the crew jobs worth displaying, and drops
	 * fields the plugin never uses from people and images. The full crew
	 * of a well-known movie runs to hundreds of entries, most of the
	 * response's weight.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $response TMDb `movie/{id}` response.
	 *
	 * @return array
	 */
	private function trim( array $response ) : array {

		/**
		 * Filter the crew jobs kept in the snapshot.
		 *
		 * A job left out cannot be displayed later without refreshing
		 * the movie.
		 *
		 * @since 3.0.0
		 *
		 * @param string[] $jobs TMDb job names.
		 */
		$jobs = (array) apply_filters( 'wpmovielibrary/snapshot/crew_jobs', [
			'Director',
			'Screenplay',
			'Writer',
			'Story',
			'Novel',
			'Characters',
			'Producer',
			'Executive Producer',
			'Original Music Composer',
			'Director of Photography',
			'Editor',
			'Casting',
			'Production Design',
			'Art Direction',
			'Costume Design',
		] );

		$people = [ 'adult', 'gender', 'popularity', 'credit_id', 'known_for_department', 'original_name' ];

		if ( isset( $response['credits']['crew'] ) && is_array( $response['credits']['crew'] ) ) {
			$response['credits']['crew'] = array_values( array_filter(
				$response['credits']['crew'],
				fn( $person ) => in_array( $person['job'] ?? '', $jobs, true )
			) );
		}

		foreach ( [ 'cast', 'crew' ] as $list ) {
			foreach ( (array) ( $response['credits'][ $list ] ?? [] ) as $i => $person ) {
				$response['credits'][ $list ][ $i ] = array_diff_key( (array) $person, array_flip( $people ) );
			}
		}

		/**
		 * Filter the number of images of each type kept in the snapshot.
		 *
		 * TMDb sorts images by vote, so a limit keeps the best ones.
		 *
		 * @since 3.0.0
		 *
		 * @param int $limit Images per type (posters, backdrops, logos);
		 *                   0 keeps them all.
		 */
		$limit = max( 0, (int) apply_filters( 'wpmovielibrary/snapshot/image_limit', 0 ) );

		foreach ( (array) ( $response['images'] ?? [] ) as $type => $images ) {
			if ( ! is_array( $images ) ) {
				continue;
			}
			if ( $limit ) {
				$images = array_slice( $images, 0, $limit );
			}
			$response['images'][ $type ] = array_map(
				fn( $image ) => array_diff_key( (array) $image, array_flip( [ 'aspect_ratio', 'vote_average', 'vote_count' ] ) ),
				$images
			);
		}

		return $response;
	}

	/**
	 * What the stored snapshot gives for each field, as the importer maps it.
	 *
	 * For the editor: a field whose effective value differs was edited, and
	 * can be reverted to this value.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return array|null {
	 *     @type array $meta  Mapped meta values by unprefixed key.
	 *     @type array $terms Term names by unprefixed taxonomy key, in order.
	 *     @type string $release_country Country of the local release date and
	 *                                   certification (ISO 3166-1), or empty.
	 * } Or null without a snapshot.
	 */
	public function values( int $post_id ) {

		$snapshot = $this->snapshot( $post_id );
		if ( ! $snapshot ) {
			return null;
		}

		$data = $this->mapped( $snapshot );

		return [
			'meta'            => $data['meta'],
			'terms'           => array_map( [ $this, 'names' ], $data['terms'] ),
			// With the country setting of the import, as the stored values.
			'release_country' => Mapper::get_instance()->release_country(
				(array) ( $snapshot['release_dates']['results'] ?? [] ),
				(string) ( $snapshot['_fetched']['country'] ?? '' )
			),
		];
	}

	/**
	 * Read a movie's stored snapshot.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return array Decoded snapshot, `_fetched` envelope included; empty
	 *               when the movie has none (migrated 2.1 movies, manual
	 *               entries).
	 */
	public function snapshot( int $post_id ) : array {

		$snapshot = json_decode( (string) get_post_meta( $post_id, Post_Meta::key( 'snapshot' ), true ), true );

		return is_array( $snapshot ) ? $snapshot : [];
	}

	/**
	 * Fill the taxonomies a snapshot knows about but was not used for: those
	 * added to the plugin after the movie was imported. No TMDb call.
	 *
	 * Recorded in the snapshot as an import does, so that the refresh rule
	 * applies to them. Terms the movie already has are kept.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 */
	public function fill_terms( int $post_id ) {

		$snapshot = $this->snapshot( $post_id );
		if ( ! is_array( $snapshot['_fetched']['values']['terms'] ?? null ) ) {
			return;
		}

		$data    = $this->filter_terms( Mapper::get_instance()->movie( $snapshot ), $snapshot );
		$missing = array_diff_key( $data['terms'], $snapshot['_fetched']['values']['terms'] );
		if ( ! $missing ) {
			return;
		}

		foreach ( $missing as $taxonomy => $terms ) {
			if ( ! $this->term_ids( $post_id, $taxonomy ) && is_wp_error( $this->set_terms( $post_id, $taxonomy, $terms ) ) ) {
				return;
			}
		}

		$snapshot['_fetched']['values']['terms'] += $missing;
		update_post_meta( $post_id, Post_Meta::key( 'snapshot' ), wp_slash( (string) wp_json_encode( $snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
	}

	/**
	 * The meta and terms a stored snapshot gave when it was written.
	 *
	 * Kept in its `_fetched` envelope since 3.0.0; a snapshot without them
	 * is mapped again.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $snapshot Stored snapshot, `_fetched` envelope included.
	 *
	 * @return array {
	 *     @type array $meta  Mapped meta values by unprefixed key.
	 *     @type array $terms Terms (`name`, `tmdb_id`) by unprefixed taxonomy key, in order.
	 * }
	 */
	private function mapped( array $snapshot ) : array {

		$values = $snapshot['_fetched']['values'] ?? null;
		if ( is_array( $values ) && is_array( $values['meta'] ?? null ) && is_array( $values['terms'] ?? null ) ) {
			return $values;
		}

		$data = $this->filter_terms( Mapper::get_instance()->movie( $snapshot ), $snapshot );

		return [
			'meta'  => $data['meta'],
			'terms' => $data['terms'],
		];
	}

	/**
	 * Apply the `wpmovielibrary/import/terms` filter to mapped terms.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $data     Mapped movie, from `Mapper::movie()`.
	 * @param array $snapshot Trimmed TMDb response the data was mapped from.
	 *
	 * @return array Mapped movie with filtered terms.
	 */
	private function filter_terms( array $data, array $snapshot ) : array {

		foreach ( $data['terms'] as $taxonomy => $terms ) {
			/**
			 * Filter the terms written on import, per taxonomy.
			 *
			 * Every taxonomy TMDb gives is filled; return an empty array to
			 * leave one alone.
			 *
			 * @since 3.0.0
			 *
			 * @param array  $terms    List of `name` and `tmdb_id`, in order.
			 * @param string $taxonomy Unprefixed taxonomy key: `genre`, `actor`, `director`,
			 *                         `production_company`, `production_country`,
			 *                         `spoken_language`, `keyword`.
			 * @param array  $snapshot Trimmed TMDb response.
			 */
			$data['terms'][ $taxonomy ] = array_values( (array) apply_filters( 'wpmovielibrary/import/terms', $terms, $taxonomy, $snapshot ) );
		}

		return $data;
	}

	/**
	 * Attach terms to a movie, in order, matching existing terms by TMDb id
	 * first, then by name.
	 *
	 * A term matched by name gets the TMDb id when it has none. Two people
	 * with the same name share one term, as in 2.1.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id  Movie post ID.
	 * @param string $taxonomy Unprefixed taxonomy key.
	 * @param array  $terms    List of `name` and `tmdb_id`.
	 *
	 * @return array|WP_Error Term taxonomy IDs, or an error.
	 */
	private function set_terms( int $post_id, string $taxonomy, array $terms ) {

		$name = Taxonomies::name( $taxonomy );
		$ids  = [];

		foreach ( $terms as $term ) {
			$term_id = $this->term( $taxonomy, $term );
			if ( is_wp_error( $term_id ) ) {
				return $term_id;
			}

			$ids[] = $term_id;
		}

		// Sortable taxonomies (actors) store this order as term_order.
		return wp_set_object_terms( $post_id, array_values( array_unique( $ids ) ), $name );
	}

	/**
	 * The term of a mapped term, created when there is none; a term found
	 * by name gets the TMDb id.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $taxonomy Unprefixed taxonomy key.
	 * @param array  $term     Mapped term: `name` and `tmdb_id`.
	 *
	 * @return int|WP_Error Term ID, or an error.
	 */
	private function term( string $taxonomy, array $term ) {

		$tmdb_id = (int) ( $term['tmdb_id'] ?? 0 );
		$term_id = $this->find_term( $taxonomy, $term );

		if ( ! $term_id ) {
			$inserted = wp_insert_term( wp_slash( (string) $term['name'] ), Taxonomies::name( $taxonomy ), array_intersect_key( $term, [ 'slug' => true ] ) );
			if ( is_wp_error( $inserted ) ) {
				return $inserted;
			}
			$term_id = (int) $inserted['term_id'];
		}

		$meta_key = Post_Meta::key( 'tmdb_id' );
		if ( 0 < $tmdb_id && ! get_term_meta( $term_id, $meta_key, true ) ) {
			update_term_meta( $term_id, $meta_key, $tmdb_id );
		}

		return $term_id;
	}

	/**
	 * The actor term of a member of a movie's TMDb cast, created when
	 * there is none.
	 *
	 * Lets whoever may edit the movie add an actor from its cast without
	 * the right to create terms: only people of the snapshot's cast.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id   Movie post ID.
	 * @param int $person_id TMDb person ID.
	 *
	 * @return int|WP_Error Term ID, or an error.
	 */
	public function cast_term( int $post_id, int $person_id ) {

		$snapshot = $this->snapshot( $post_id );
		foreach ( (array) ( $snapshot['credits']['cast'] ?? [] ) as $member ) {
			if ( $person_id === (int) ( $member['id'] ?? 0 ) && '' !== trim( (string) ( $member['name'] ?? '' ) ) ) {
				return $this->term( 'actor', [ 'name' => (string) $member['name'], 'tmdb_id' => $person_id ] );
			}
		}

		return new WP_Error( 'wpmoly_not_in_cast', __( 'This person is not in the movie\'s TMDb cast.', 'wpmovielibrary' ), [ 'status' => 404 ] );
	}

	/**
	 * Find the existing term for a mapped term: by TMDb id first, then by
	 * name.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $taxonomy Unprefixed taxonomy key.
	 * @param array  $term     Mapped term: `name` and `tmdb_id`.
	 *
	 * @return int Term ID, 0 when there is none.
	 */
	private function find_term( string $taxonomy, array $term ) : int {

		$name    = Taxonomies::name( $taxonomy );
		$tmdb_id = (int) ( $term['tmdb_id'] ?? 0 );

		if ( 0 < $tmdb_id ) {
			$found = get_terms( [
				'taxonomy'   => $name,
				'hide_empty' => false,
				'fields'     => 'ids',
				'number'     => 1,
				'meta_key'   => Post_Meta::key( 'tmdb_id' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- term by TMDb id, one result.
				'meta_value' => $tmdb_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- term by TMDb id, one result.
			] );
			if ( is_array( $found ) && ! empty( $found[0] ) ) {
				return (int) $found[0];
			}
		}

		// Countries and languages: by ISO code, whatever the name.
		if ( ! empty( $term['slug'] ) ) {
			$found = get_term_by( 'slug', (string) $term['slug'], $name );
			if ( $found ) {
				return (int) $found->term_id;
			}
		}

		$found = term_exists( (string) ( $term['name'] ?? '' ), $name );

		return is_array( $found ) ? (int) $found['term_id'] : 0;
	}

	/**
	 * Existing terms of mapped terms, as a sorted set of term IDs.
	 *
	 * Mapped terms without a term (never created, or deleted since) are
	 * left out: no movie can hold them.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $taxonomy Unprefixed taxonomy key.
	 * @param array  $terms    List of `name` and `tmdb_id`.
	 *
	 * @return int[]
	 */
	private function find_terms( string $taxonomy, array $terms ) : array {

		$ids = array_filter( array_map( fn( $term ) => $this->find_term( $taxonomy, (array) $term ), $terms ) );
		$ids = array_values( array_unique( $ids ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * Terms attached to a movie, as a sorted set of term IDs.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id  Movie post ID.
	 * @param string $taxonomy Unprefixed taxonomy key.
	 *
	 * @return int[]
	 */
	private function term_ids( int $post_id, string $taxonomy ) : array {

		$ids = wp_get_object_terms( $post_id, Taxonomies::name( $taxonomy ), [ 'fields' => 'ids' ] );
		$ids = is_array( $ids ) ? array_map( 'intval', $ids ) : [];
		sort( $ids );

		return $ids;
	}

	/**
	 * Names of the terms attached to a movie, in stored order.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id  Movie post ID.
	 * @param string $taxonomy Unprefixed taxonomy key.
	 *
	 * @return string[]
	 */
	private function term_names( int $post_id, string $taxonomy ) : array {

		$terms = wp_get_object_terms( $post_id, Taxonomies::name( $taxonomy ), [
			'fields'  => 'names',
			'orderby' => 'term_order',
		] );

		return is_array( $terms ) ? array_map( 'strval', $terms ) : [];
	}

	/**
	 * Names of mapped terms.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $terms List of `name` and `tmdb_id`.
	 *
	 * @return string[]
	 */
	private function names( array $terms ) : array {

		return array_values( array_map( fn( $term ) => (string) $term['name'], $terms ) );
	}

	/**
	 * Whether a stored meta value is empty for the first sync rule: an
	 * empty string, or a zero (the editor and older versions stored `0`
	 * for a cleared number), which TMDb's value fills.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param mixed $stored Stored meta value.
	 *
	 * @return bool
	 */
	private function blank( $stored ) : bool {

		return '' === trim( (string) $stored ) || ( is_numeric( $stored ) && 0.0 === (float) $stored );
	}

	/**
	 * Whether a stored meta value equals a mapped TMDb value.
	 *
	 * Meta are stored as strings; numbers are compared as numbers so that
	 * `7.5` and `"7.50"` match.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param mixed $stored Stored meta value.
	 * @param mixed $mapped Value the previous snapshot gave.
	 *
	 * @return bool
	 */
	private function same( $stored, $mapped ) : bool {

		if ( is_int( $mapped ) || is_float( $mapped ) ) {
			return is_numeric( $stored ) ? (float) $stored === (float) $mapped : ( '' === (string) $stored && 0 == $mapped );
		}

		return (string) $stored === (string) $mapped;
	}
}
