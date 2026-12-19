<?php
/**
 * Define the 2.1 movie migrator.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Migration;

use WP_Error;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Migrate one movie from 2.1 to the 3.0 data model
 * (`docs/data-model-3.0.md`, 5.2).
 *
 * Local and idempotent: no TMDb call, 2.1 meta, terms and attachment meta are
 * only read. Whatever the movie already has in 3.0 (imported or edited before
 * its turn came) is kept: a 3.0 meta that exists, or a 3.0 taxonomy that
 * holds terms, is never overwritten. The movie is done when
 * `_wpmovielibrary_schema` is set.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Movie_Migrator {

	/**
	 * Data format version written to `_wpmovielibrary_schema`.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const SCHEMA = 1;

	/**
	 * 2.1 text meta copied as they are, entities decoded: 2.1 key → 3.0 key.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const TEXT = [
		'title'          => 'title',
		'original_title' => 'original_title',
		'tagline'        => 'tagline',
		'overview'       => 'overview',
		'certification'  => 'certification',
	];

	/**
	 * 2.1 numeric meta: 2.1 key → 3.0 key.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const INTEGERS = [
		'tmdb_id' => 'tmdb_id',
		'runtime' => 'runtime',
		'budget'  => 'budget',
		'revenue' => 'revenue',
	];

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Movie_Migrator
	 */
	private static $_instance = null;

	/**
	 * Whether the current run only reports what it would write.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var bool
	 */
	private bool $dry_run = false;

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
	 * @return Movie_Migrator
	 */
	public static function get_instance() {

		if ( ! is_object( self::$_instance ) ) {
			self::$_instance = new self;
		}

		return self::$_instance;
	}

	/**
	 * Whether a movie is in the 3.0 format.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return bool
	 */
	public function done( int $post_id ) : bool {

		return (int) get_post_meta( $post_id, Post_Meta::key( 'schema' ), true ) >= self::SCHEMA;
	}

	/**
	 * Migrate a movie.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int  $post_id Movie post ID.
	 * @param bool $dry_run Only report what would be written.
	 *
	 * @return array|WP_Error {
	 *     What was (or would be) written.
	 *
	 *     @type string[] $meta   3.0 meta keys.
	 *     @type int[]    $terms  Term count by taxonomy key.
	 *     @type int      $images Attachments tagged as poster or backdrop.
	 * } Or an error.
	 */
	public function migrate( int $post_id, bool $dry_run = false ) {

		$post = get_post( $post_id );
		if ( ! $post || 'movie' !== $post->post_type ) {
			return new WP_Error( 'wpmoly_invalid_movie', __( 'Invalid movie.', 'wpmovielibrary' ) );
		}

		$this->dry_run = $dry_run;

		$result = [
			'meta'   => $this->migrate_meta( $post_id ),
			'terms'  => [],
			'images' => 0,
		];

		$terms = $this->migrate_terms( $post_id );
		if ( is_wp_error( $terms ) ) {
			return $terms;
		}
		$result['terms']  = $terms;
		$result['images'] = $this->migrate_images( $post_id );

		// Unwritten, the movie would be neither done nor failed, and every
		// batch would stall on it.
		if ( ! $dry_run && ! update_post_meta( $post_id, Post_Meta::key( 'schema' ), self::SCHEMA ) && ! $this->done( $post_id ) ) {
			return new WP_Error( 'wpmoly_schema_not_saved', __( 'The movie was copied but could not be marked as migrated (database error).', 'wpmovielibrary' ) );
		}

		return $result;
	}

	/**
	 * Copy and normalize the 2.1 meta.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return string[] 3.0 keys written.
	 */
	private function migrate_meta( int $post_id ) : array {

		$values = [];

		foreach ( self::TEXT as $old => $new ) {
			$values[ $new ] = $this->text( $this->old_meta( $post_id, $old ) );
		}

		foreach ( self::INTEGERS as $old => $new ) {
			$value = $this->old_meta( $post_id, $old );
			$values[ $new ] = is_numeric( $value ) && (int) $value > 0 ? (int) $value : null;
		}

		// Queued 2.1 imports may hold their TMDb id outside the movie meta.
		if ( ! $values['tmdb_id'] ) {
			$value = get_post_meta( $post_id, '_wpmoly_tmdb_id', true );
			$values['tmdb_id'] = is_numeric( $value ) && (int) $value > 0 ? (int) $value : null;
		}

		$imdb_id = trim( (string) $this->old_meta( $post_id, 'imdb_id' ) );
		$values['imdb_id'] = preg_match( '/^tt\d+$/', $imdb_id ) ? $imdb_id : null;

		foreach ( [ 'release_date', 'local_release_date' ] as $key ) {
			$value = trim( (string) $this->old_meta( $post_id, $key ) );
			$values[ $key ] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) && '0000-00-00' !== $value ? $value : null;
		}
		$values['year'] = $values['release_date'] ? (int) substr( $values['release_date'], 0, 4 ) : null;

		$homepage = trim( (string) $this->old_meta( $post_id, 'homepage' ) );
		$values['homepage'] = $homepage ? ( esc_url_raw( $homepage ) ?: null ) : null;

		// 2.1 stores `0.0` for "not rated": 3.0 leaves the meta absent.
		$rating = $this->old_meta( $post_id, 'rating' );
		$values['rating'] = is_numeric( $rating ) && (float) $rating > 0 ? min( 5, round( (float) $rating * 2 ) / 2 ) : null;

		$written = [];
		foreach ( $values as $key => $value ) {
			if ( null === $value || '' === $value ) {
				continue;
			}
			$meta_key = Post_Meta::key( $key );
			if ( metadata_exists( 'post', $post_id, $meta_key ) ) {
				continue;
			}
			if ( ! $this->dry_run ) {
				// update_post_meta() unslashes its value.
				update_post_meta( $post_id, $meta_key, wp_slash( $value ) );
			}
			$written[] = $key;
		}

		return $written;
	}

	/**
	 * Copy the 2.1 terms and details to the 3.0 taxonomies.
	 *
	 * Terms come from the 2.1 taxonomies, not from the comma strings: terms
	 * are what users curated. Directors have no 2.1 taxonomy and come from
	 * the director meta, split on commas.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return int[]|WP_Error Term count by taxonomy key, or an error.
	 */
	private function migrate_terms( int $post_id ) {

		$lists = [];

		foreach ( Legacy::TAXONOMIES as $key ) {
			if ( ! taxonomy_exists( $key ) ) {
				continue;
			}
			$terms = wp_get_object_terms( $post_id, $key, [ 'orderby' => 'term_order', 'order' => 'ASC' ] );
			if ( is_wp_error( $terms ) ) {
				return $terms;
			}
			$lists[ $key ] = array_map( fn( $term ) => [
				'name' => $this->text( $term->name ),
				'slug' => $term->slug,
			], $terms );
		}

		$directors = $this->text( $this->old_meta( $post_id, 'director' ) );
		$lists['director'] = array_map(
			fn( $name ) => [ 'name' => $name, 'slug' => '' ],
			array_values( array_unique( array_filter( array_map( 'trim', explode( ',', $directors ) ) ) ) )
		);

		// Details: slugs are the 2.1 values (`config/defaults.php`).
		foreach ( [ 'status', 'media', 'format', 'language', 'subtitles' ] as $key ) {
			$value = get_post_meta( $post_id, "_wpmoly_movie_{$key}", true );
			$slugs = array_filter( array_map( fn( $slug ) => sanitize_title( (string) $slug ), (array) maybe_unserialize( $value ) ) );
			$slugs = array_diff( $slugs, [ 'none' ] );
			$lists[ $key ] = array_map( fn( $slug ) => [ 'name' => '', 'slug' => $slug ], array_values( array_unique( $slugs ) ) );
		}

		$counts = [];
		foreach ( $lists as $key => $terms ) {
			if ( ! $terms ) {
				continue;
			}
			$taxonomy = Taxonomies::name( $key );
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			// Terms set in 3.0 before the movie's turn came are kept.
			$current = wp_get_object_terms( $post_id, $taxonomy, [ 'fields' => 'ids' ] );
			if ( is_wp_error( $current ) || $current ) {
				continue;
			}

			$counts[ $key ] = count( $terms );
			if ( $this->dry_run ) {
				continue;
			}

			$ids = [];
			foreach ( $terms as $term ) {
				$id = $this->term( $taxonomy, $term['name'], $term['slug'] );
				if ( is_wp_error( $id ) ) {
					return $id;
				}
				$ids[] = $id;
			}

			// Sortable taxonomies (actors) keep this order as term_order.
			$result = wp_set_object_terms( $post_id, array_values( array_unique( $ids ) ), $taxonomy );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		return $counts;
	}

	/**
	 * Find or create a 3.0 term.
	 *
	 * Matched by slug when the 2.1 term had one (2.1 terms, details), else by
	 * name (directors). A term created for a detail without a default term
	 * takes its slug as name.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $taxonomy 3.0 taxonomy name.
	 * @param string $name     Term name; empty for details.
	 * @param string $slug     Term slug; empty to match by name.
	 *
	 * @return int|WP_Error Term ID, or an error.
	 */
	private function term( string $taxonomy, string $name, string $slug ) {

		$existing = $slug ? get_term_by( 'slug', $slug, $taxonomy ) : false;
		if ( ! $existing && '' !== $name ) {
			$existing = get_term_by( 'name', $name, $taxonomy );
		}
		if ( $existing ) {
			return (int) $existing->term_id;
		}

		$args = $slug ? [ 'slug' => $slug ] : [];
		$term = wp_insert_term( '' !== $name ? $name : $slug, $taxonomy, $args );

		if ( is_wp_error( $term ) ) {
			// Same name, another slug: reuse the existing term.
			$id = (int) $term->get_error_data( 'term_exists' );
			return $id ?: $term;
		}

		return (int) $term['term_id'];
	}

	/**
	 * Tag the movie's 2.1 images.
	 *
	 * Attachments of the movie (`post_parent`, never the TMDb id: two movies
	 * may share one) carrying 2.1 poster or image meta get the 3.0 image
	 * type and TMDb path. The first backdrop becomes the movie's backdrop,
	 * and the first poster its featured image when it has none.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return int Attachments tagged.
	 */
	private function migrate_images( int $post_id ) : int {

		$attachments = get_posts( [
			'post_type'        => 'attachment',
			'post_parent'      => $post_id,
			'post_status'      => 'inherit',
			'posts_per_page'   => -1,
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'fields'           => 'ids',
		] );

		$thumbnail = (int) get_post_thumbnail_id( $post_id );
		$poster    = (string) $this->old_meta( $post_id, 'poster' );
		$first     = [ 'poster' => 0, 'backdrop' => 0 ];
		$count     = 0;

		foreach ( $attachments as $attachment_id ) {
			if ( '' !== (string) get_post_meta( $attachment_id, '_wpmoly_poster_related_tmdb_id', true ) ) {
				$type = 'poster';
				$data = get_post_meta( $attachment_id, '_wpmoly_poster_related_meta_data', true );
			} elseif ( '' !== (string) get_post_meta( $attachment_id, '_wpmoly_image_related_tmdb_id', true ) ) {
				$type = 'backdrop';
				$data = get_post_meta( $attachment_id, '_wpmoly_image_related_meta_data', true );
			} else {
				continue;
			}

			$first[ $type ] = $first[ $type ] ?: $attachment_id;
			++$count;

			$path = is_array( $data ) ? (string) ( $data['file_path'] ?? '' ) : '';
			// 2.1 keeps no data for posters: the featured one is the
			// movie's poster path.
			if ( '' === $path && 'poster' === $type && $attachment_id === $thumbnail ) {
				$path = $poster;
			}

			if ( $this->dry_run ) {
				continue;
			}

			if ( ! metadata_exists( 'post', $attachment_id, Post_Meta::key( 'image_type' ) ) ) {
				update_post_meta( $attachment_id, Post_Meta::key( 'image_type' ), $type );
			}
			if ( '' !== $path && ! metadata_exists( 'post', $attachment_id, Post_Meta::key( 'image_tmdb_path' ) ) ) {
				update_post_meta( $attachment_id, Post_Meta::key( 'image_tmdb_path' ), $path );
			}
		}

		if ( ! $this->dry_run ) {
			if ( $first['backdrop'] && ! metadata_exists( 'post', $post_id, Post_Meta::key( 'backdrop_id' ) ) ) {
				update_post_meta( $post_id, Post_Meta::key( 'backdrop_id' ), $first['backdrop'] );
			}
			if ( $first['poster'] && ! $thumbnail ) {
				set_post_thumbnail( $post_id, $first['poster'] );
			}
		}

		return $count;
	}

	/**
	 * Read a 2.1 movie meta.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $key     2.1 key, without its `_wpmoly_movie_` prefix.
	 *
	 * @return mixed
	 */
	private function old_meta( int $post_id, string $key ) {

		return get_post_meta( $post_id, "_wpmoly_movie_{$key}", true );
	}

	/**
	 * Normalize a 2.1 string: entities decoded, empty markers removed.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param mixed $value Stored value.
	 *
	 * @return string
	 */
	private function text( $value ) : string {

		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$value = trim( html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

		return in_array( $value, [ 'NULL', 'a:0:{}' ], true ) ? '' : $value;
	}
}
