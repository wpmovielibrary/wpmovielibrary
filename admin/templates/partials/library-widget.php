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
	'movies' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true" focusable="false"><path d="M80-160v-640h60l74 152h130l-74-152h89l74 152h130l-74-152h89l74 152h130l-74-152h172v640H80Z"/></svg>',
	'drafts' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true" focusable="false"><path d="M360-360v-170l424-424 168 170-422 424H360Zm440-355 68-70-84-84-69 69 85 85ZM120-120v-720h465L300-555v255h252l288-288v468H120Z"/></svg>',
	'import' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true" focusable="false"><path d="M251-160q-88 0-149.5-61.5T40-371q0-78 50-137t127-71q18-90 83-150t151-68v349l-83-83-43 43 156 156 156-156-43-43-83 83v-349q101 11 169 90t68 185v24q72-2 122 46.5T920-329q0 69-50 119t-119 50H251Z"/></svg>',
	'queue'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true" focusable="false"><path d="M270-286h60v-60h-60v60Zm0-164h60v-60h-60v60Zm0-164h60v-60h-60v60Zm162 328h244v-60H432v60Zm0-164h244v-60H432v60Zm0-164h244v-60H432v60ZM120-120v-720h720v720H120Z"/></svg>',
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

