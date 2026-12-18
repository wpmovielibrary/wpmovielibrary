<?php
/**
 * Front-end rendering of the movie block: the movie card.
 *
 * @package WPMovieLibrary
 *
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpmovielibrary_post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
if ( 'movie' !== get_post_type( $wpmovielibrary_post_id ) || ! class_exists( '\WPMovieLibrary\Display\Card' ) ) {
	return;
}

// Escaped by the card template.
$wpmovielibrary_card = \WPMovieLibrary\Display\Card::get_instance()->render(
	$wpmovielibrary_post_id,
	[
		'attributes' => get_block_wrapper_attributes( [ 'class' => 'wpmovielibrary-card' ] ),
		'heading'    => \WPMovieLibrary\Frontstage::get_instance()->heading_level( $wpmovielibrary_post_id ),
	]
);

echo $wpmovielibrary_card; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the card template
