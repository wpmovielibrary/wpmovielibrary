<?php
/**
 * The 2.1 global functions, for themes written for 2.1.
 *
 * Loaded only on a site that ran 2.1 and while the `display.legacy_api`
 * setting is on (`Legacy\API::wanted()`). Each function answers from 3.0
 * data through `Legacy\API`, in the shape 2.1 returned. Procedural code
 * outside the main plugin file, by exception (decided 2026-12-21): these
 * names are the API themes call.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 * @since 3.0.0
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- 2.1's own names, `wpmoly_` prefix.

use WPMovieLibrary\Legacy\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wpmoly_o' ) ) {
	/**
	 * A 2.1 setting.
	 *
	 * @since 3.0.0
	 *
	 * @param string $search  Setting name.
	 * @param mixed  $default Value when unset.
	 *
	 * @return mixed
	 */
	function wpmoly_o( $search = '', $default = null ) {
		return API::get_instance()->option( $search, $default );
	}
}

if ( ! function_exists( 'wpmoly_get_movie' ) ) {
	/**
	 * A movie.
	 *
	 * @since 3.0.0
	 *
	 * @param int|WP_Post|null $post_id Movie.
	 * @param string           $output  OBJECT, ARRAY_A or ARRAY_N.
	 * @param string           $filter  Sanitation filter.
	 *
	 * @return mixed
	 */
	function wpmoly_get_movie( $post_id = null, $output = OBJECT, $filter = 'raw' ) {
		return get_post( $post_id, $output, $filter );
	}
}

if ( ! function_exists( 'wpmoly_get_movie_by_title' ) ) {
	/**
	 * A movie by its title.
	 *
	 * @since 3.0.0
	 *
	 * @param string $movie_title Title.
	 * @param string $output      OBJECT, ARRAY_A or ARRAY_N.
	 *
	 * @return mixed
	 */
	function wpmoly_get_movie_by_title( $movie_title, $output = OBJECT ) {
		return API::get_instance()->movie_by_title( $movie_title, $output );
	}
}

if ( ! function_exists( 'wpmoly_get_movies' ) ) {
	/**
	 * Movies.
	 *
	 * @since 3.0.0
	 *
	 * @param array|string|null $args 2.1 arguments.
	 *
	 * @return WP_Post[]
	 */
	function wpmoly_get_movies( $args = null ) {
		return API::get_instance()->movies( $args );
	}
}

if ( ! function_exists( 'wpmoly_get_movies_by_detail' ) ) {
	/**
	 * Movies by a detail value.
	 *
	 * @since 3.0.0
	 *
	 * @param string $detail Detail key.
	 * @param string $value  Value.
	 *
	 * @return WP_Post[]
	 */
	function wpmoly_get_movies_by_detail( $detail, $value ) {
		return API::get_instance()->movies_by( $detail, $value );
	}
}

if ( ! function_exists( 'wpmoly_get_movies_by_meta' ) ) {
	/**
	 * Movies by a meta value.
	 *
	 * @since 3.0.0
	 *
	 * @param string $meta  Meta key.
	 * @param string $value Value.
	 *
	 * @return WP_Post[]
	 */
	function wpmoly_get_movies_by_meta( $meta, $value ) {
		return API::get_instance()->movies_by( $meta, $value );
	}
}

if ( ! function_exists( 'wpmoly_get_movie_meta' ) ) {
	/**
	 * A movie's meta.
	 *
	 * @since 3.0.0
	 *
	 * @param int|null $post_id Movie ID.
	 * @param string   $meta    Key, `data` or `details`.
	 *
	 * @return mixed
	 */
	function wpmoly_get_movie_meta( $post_id = null, $meta = 'data' ) {
		return API::get_instance()->meta( $post_id, $meta );
	}
}

if ( ! function_exists( 'wpmoly_get_movie_details' ) ) {
	/**
	 * A movie's details.
	 *
	 * @since 3.0.0
	 *
	 * @param int|null $post_id Movie ID.
	 *
	 * @return mixed
	 */
	function wpmoly_get_movie_details( $post_id = null ) {
		return API::get_instance()->meta( $post_id, 'details' );
	}
}

if ( ! function_exists( 'wpmoly_get_movie_status' ) ) {
	/**
	 * A movie's status.
	 *
	 * @since 3.0.0
	 *
	 * @param int|null $post_id Movie ID.
	 *
	 * @return mixed
	 */
	function wpmoly_get_movie_status( $post_id = null ) {
		return API::get_instance()->meta( $post_id, 'status' );
	}
}

if ( ! function_exists( 'wpmoly_get_movie_media' ) ) {
	/**
	 * A movie's media.
	 *
	 * @since 3.0.0
	 *
	 * @param int|null $post_id Movie ID.
	 *
	 * @return mixed
	 */
	function wpmoly_get_movie_media( $post_id = null ) {
		return API::get_instance()->meta( $post_id, 'media' );
	}
}

if ( ! function_exists( 'wpmoly_get_movie_rating' ) ) {
	/**
	 * A movie's rating.
	 *
	 * @since 3.0.0
	 *
	 * @param int|null $post_id Movie ID.
	 *
	 * @return mixed
	 */
	function wpmoly_get_movie_rating( $post_id = null ) {
		return API::get_instance()->meta( $post_id, 'rating' );
	}
}

if ( ! function_exists( 'wpmoly_get_movie_language' ) ) {
	/**
	 * A movie's languages.
	 *
	 * @since 3.0.0
	 *
	 * @param int|null $post_id Movie ID.
	 *
	 * @return mixed
	 */
	function wpmoly_get_movie_language( $post_id = null ) {
		return API::get_instance()->meta( $post_id, 'language' );
	}
}

if ( ! function_exists( 'wpmoly_get_movie_subtitles' ) ) {
	/**
	 * A movie's subtitles.
	 *
	 * @since 3.0.0
	 *
	 * @param int|null $post_id Movie ID.
	 *
	 * @return mixed
	 */
	function wpmoly_get_movie_subtitles( $post_id = null ) {
		return API::get_instance()->meta( $post_id, 'subtitles' );
	}
}

if ( ! function_exists( 'wpmoly_get_movie_format' ) ) {
	/**
	 * A movie's formats.
	 *
	 * @since 3.0.0
	 *
	 * @param int|null $post_id Movie ID.
	 *
	 * @return mixed
	 */
	function wpmoly_get_movie_format( $post_id = null ) {
		return API::get_instance()->meta( $post_id, 'format' );
	}
}

if ( ! function_exists( 'wpmoly_has_movie_meta' ) ) {
	/**
	 * Whether the current movie has a meta or detail value.
	 *
	 * @since 3.0.0
	 *
	 * @param string $meta  Key.
	 * @param string $value Value.
	 *
	 * @return bool
	 */
	function wpmoly_has_movie_meta( $meta, $value ) {
		return in_array( $value, (array) API::get_instance()->meta( null, $meta ) ); // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- loose, as 2.1 ('3.5' and 3.5).
	}
}

if ( ! function_exists( 'wpmoly_is_movie_media' ) ) {
	/**
	 * Whether the current movie has this media.
	 *
	 * @since 3.0.0
	 *
	 * @param string $media Value.
	 *
	 * @return bool
	 */
	function wpmoly_is_movie_media( $media ) {
		return wpmoly_has_movie_meta( 'media', $media );
	}
}

if ( ! function_exists( 'wpmoly_is_movie_status' ) ) {
	/**
	 * Whether the current movie has this status.
	 *
	 * @since 3.0.0
	 *
	 * @param string $status Value.
	 *
	 * @return bool
	 */
	function wpmoly_is_movie_status( $status ) {
		return wpmoly_has_movie_meta( 'status', $status );
	}
}

if ( ! function_exists( 'wpmoly_is_movie_rating' ) ) {
	/**
	 * Whether the current movie has this rating.
	 *
	 * @since 3.0.0
	 *
	 * @param string $rating Value.
	 *
	 * @return bool
	 */
	function wpmoly_is_movie_rating( $rating ) {
		return wpmoly_has_movie_meta( 'rating', $rating );
	}
}

if ( ! function_exists( 'wpmoly_is_movie_language' ) ) {
	/**
	 * Whether the current movie has this language.
	 *
	 * @since 3.0.0
	 *
	 * @param string $language Value.
	 *
	 * @return bool
	 */
	function wpmoly_is_movie_language( $language ) {
		return wpmoly_has_movie_meta( 'language', $language );
	}
}

if ( ! function_exists( 'wpmoly_is_movie_subtitles' ) ) {
	/**
	 * Whether the current movie has this subtitles.
	 *
	 * @since 3.0.0
	 *
	 * @param string $subtitles Value.
	 *
	 * @return bool
	 */
	function wpmoly_is_movie_subtitles( $subtitles ) {
		return wpmoly_has_movie_meta( 'subtitles', $subtitles );
	}
}

if ( ! function_exists( 'wpmoly_is_movie_format' ) ) {
	/**
	 * Whether the current movie has this format.
	 *
	 * @since 3.0.0
	 *
	 * @param string $format Value.
	 *
	 * @return bool
	 */
	function wpmoly_is_movie_format( $format ) {
		return wpmoly_has_movie_meta( 'format', $format );
	}
}
