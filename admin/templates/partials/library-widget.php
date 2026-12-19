<?php
/**
 * Dashboard sidebar: library counts and taxonomy links.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var array $totals Library counts.
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// One line per count: a link when there is something to see. Labels are
// complete strings, so that they translate.
$library_lines = [
	[
		'count' => $totals['movies'],
		'link'  => admin_url( 'edit.php?post_type=movie' ),
		'icon'  => 'movies',
		/* translators: %s: number of movies */
		'label' => _n( '%s movie', '%s movies', $totals['movies'], 'wpmovielibrary' ),
		'none'  => __( 'No movies', 'wpmovielibrary' ),
	],
	[
		'count' => $totals['drafts'],
		'link'  => admin_url( 'edit.php?post_status=draft&post_type=movie' ),
		'icon'  => 'drafts',
		/* translators: %s: number of draft movies */
		'label' => _n( '%s draft', '%s drafts', $totals['drafts'], 'wpmovielibrary' ),
		'none'  => __( 'No drafts', 'wpmovielibrary' ),
	],
	[
		'count' => $totals['imported'],
		'link'  => admin_url( 'admin.php?page=wpmovielibrary-importer' ),
		'icon'  => 'import',
		/* translators: %s: number of import drafts */
		'label' => _n( '%s import draft', '%s import drafts', $totals['imported'], 'wpmovielibrary' ),
		'none'  => __( 'No import drafts', 'wpmovielibrary' ),
	],
	[
		'count' => $totals['queued'],
		'link'  => admin_url( 'admin.php?page=wpmovielibrary-importer' ),
		'icon'  => 'queue',
		/* translators: %s: number of queued movies */
		'label' => _n( '%s queued import', '%s queued imports', $totals['queued'], 'wpmovielibrary' ),
		'none'  => __( 'No queued imports', 'wpmovielibrary' ),
	],
];
$library_icons = [
	'movies' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Pro 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license (Commercial License) Copyright 2024 Fonticons, Inc.--><path d="M361.9 32l-1 1-127 127h92.1l1-1 127-127H361.9zM512 160V41.9L393.9 160H512zM294.1 32H201.9l-1 1L73.9 160h92.1l1-1 127-127zM0 32V160H6.1l1-1 127-127H0zM512 192H0V480H512V192z"/></svg>',
	'drafts' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Pro 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license (Commercial License) Copyright 2024 Fonticons, Inc.--><path d="M256 512A256 256 0 1 0 256 0a256 256 0 1 0 0 512zM144 288L252.7 179.3l80 80L224 368l-96 16 16-96zm256-96l-44.7 44.7-80-80L320 112l80 80z"/></svg>',
	'import' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512"><!--!Font Awesome Pro 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license (Commercial License) Copyright 2024 Fonticons, Inc.--><path d="M144 480H0V336c0-62.7 40.1-116 96-135.8V192c0-88.4 71.6-160 160-160c59.3 0 111 32.2 138.7 80.2C409.9 102 428.3 96 448 96c53 0 96 43 96 96v36c55.2 14.2 96 64.3 96 124V480H512 144zm79-167l80 80 17 17 17-17 80-80 17-17L400 262.1l-17 17-39 39V184 160H296v24V318.1l-39-39-17-17L206.1 296l17 17z"/></svg>',
	'queue'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><!--!Font Awesome Pro 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license (Commercial License) Copyright 2024 Fonticons, Inc.--><path d="M0 32H576V480H0V32zM128 288a32 32 0 1 0 0-64 32 32 0 1 0 0 64zm32-128a32 32 0 1 0 -64 0 32 32 0 1 0 64 0zM128 384a32 32 0 1 0 0-64 32 32 0 1 0 0 64zm96-248H200v48h24H448h24V136H448 224zm0 96H200v48h24H448h24V232H448 224zm0 96H200v48h24H448h24V328H448 224z"/></svg>',
];
$term_links = [];
foreach ( [
	/* translators: %s: number of genres */
	'genre'      => _n( '%s genre', '%s genres', $totals['genres'], 'wpmovielibrary' ),
	/* translators: %s: number of directors */
	'director'   => _n( '%s director', '%s directors', $totals['directors'], 'wpmovielibrary' ),
	/* translators: %s: number of actors */
	'actor'      => _n( '%s actor', '%s actors', $totals['actors'], 'wpmovielibrary' ),
	/* translators: %s: number of collections */
	'collection' => _n( '%s collection', '%s collections', $totals['collections'], 'wpmovielibrary' ),
] as $key => $label ) {
	$count              = $totals[ 'collection' === $key ? 'collections' : $key . 's' ];
	$term_links[ $key ] = '<a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . \WPMovieLibrary\Registrars\Taxonomies::name( $key ) . '&post_type=movie' ) ) . '">' . sprintf( esc_html( $label ), '<strong>' . esc_html( number_format_i18n( $count ) ) . '</strong>' ) . '</a>';
}
$library_summary = sprintf(
	/* translators: 1: genres link, 2: directors link, 3: actors link, 4: collections link */
	esc_html__( 'Your movies are sorted into %1$s, %2$s, %3$s and %4$s.', 'wpmovielibrary' ),
	$term_links['genre'],
	$term_links['director'],
	$term_links['actor'],
	$term_links['collection']
);
?>
<div class="wpmovielibrary-widget library-widget">
	<div class="wpmovielibrary-widget-header"><?php esc_html_e( 'My Movie Library', 'wpmovielibrary' ); ?></div>
	<div class="wpmovielibrary-widget-content">
		<ul>
			<?php foreach ( $library_lines as $line ) : ?>
				<li>
					<?php if ( $line['count'] ) : ?>
						<a href="<?php echo esc_url( $line['link'] ); ?>"><?php echo $library_icons[ $line['icon'] ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?> <?php echo esc_html( sprintf( $line['label'], number_format_i18n( $line['count'] ) ) ); ?></a>
					<?php else : ?>
						<span><?php echo $library_icons[ $line['icon'] ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?> <?php echo esc_html( $line['none'] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p><?php echo $library_summary; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped above ?></p>
	</div>
</div>

