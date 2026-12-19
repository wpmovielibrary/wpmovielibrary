<?php
/**
 * Dashboard page.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var array $totals       Library counts.
 * @var array $leaderboards Taxonomy leaderboards, see Admin\Dashboard.
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="wpmovielibrary-panels">
	<?php $this->partial( 'partials/migration' ); ?>
	<?php $this->partial( 'partials/enrichment' ); ?>
	<?php if ( 0 === $totals['movies'] ) : ?>
		<?php $this->partial( 'partials/welcome' ); ?>
	<?php else : ?>
		<?php $this->partial( 'partials/recently-added-movies' ); ?>
		<?php $this->partial( 'partials/most-rated-movies' ); ?>
		<?php $this->partial( 'partials/most-hated-movies' ); ?>
		<?php foreach ( $leaderboards as $leaderboard ) : ?>
			<?php $this->partial( 'partials/leaderboard', [ 'leaderboard' => $leaderboard ] ); ?>
		<?php endforeach; ?>
	<?php endif; ?>
</div>
<div class="wpmovielibrary-sidebar is-wide">
	<?php $this->partial( 'partials/library-widget' ); ?>
	<?php $this->partial( 'partials/shortcuts-widget' ); ?>
	<?php $this->partial( 'partials/support-widget' ); ?>
	<?php $this->partial( 'partials/rating-widget' ); ?>
</div>

