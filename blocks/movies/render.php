<?php
/**
 * Front-end rendering of the movie grid block: published movies, as
 * posters or cards.
 *
 * @package WPMovieLibrary
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\WPMovieLibrary\Display\Movie_Grid' ) ) {
	return;
}

// Escaped by the list and card templates.
echo \WPMovieLibrary\Display\Movie_Grid::get_instance()->render( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the list and card templates
