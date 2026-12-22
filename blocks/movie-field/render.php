<?php
/**
 * Front-end rendering of the movie data block.
 *
 * @package WPMovieLibrary
 *
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\WPMovieLibrary\Display\Movie_Field' ) ) {
	return;
}

echo \WPMovieLibrary\Display\Movie_Field::get_instance()->render( $attributes, (int) ( $block->context['postId'] ?? get_the_ID() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by Movie_Field::render()
