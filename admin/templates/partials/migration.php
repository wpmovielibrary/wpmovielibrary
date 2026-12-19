<?php
/**
 * Dashboard panel: 2.1 → 3.0 migration progress, failures and settings report.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var array|null $migration Migration::summary().
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$migration ??= null;

$show_report    = $migration && ( $migration['report'] || $migration['errors'] ) && ! $migration['dismissed'];
$show_migration = $migration && ( ! $migration['finished'] || $migration['failed'] || $show_report );
/* translators: 1: movies done, 2: total movies */
$progress       = __( '%1$s of %2$s movies updated', 'wpmovielibrary' );
?>
<?php if ( $show_migration ) : ?>
<div id="wpmovielibrary-migration" class="wpmovielibrary-panel wpmovielibrary-migration col-span-12" x-data="wpmovielibraryMigration( <?php echo esc_attr( wp_json_encode( [ 'done' => $migration['done'], 'total' => $migration['total'], 'finished' => $migration['finished'] ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ); ?> )" x-bind:class="{ 'is-running': running }">
	<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'Update to wpMovieLibrary 3.0', 'wpmovielibrary' ); ?></div>
	<div class="wpmovielibrary-panel-content">
		<div class="wpmovielibrary-migration-progress">
			<progress max="<?php echo esc_attr( max( 1, $migration['total'] ) ); ?>" value="<?php echo esc_attr( $migration['done'] ); ?>" x-bind:max="Math.max( 1, total )" x-bind:value="done"></progress>
			<p>
				<span class="wpmovielibrary-migration-count" x-text="progress( $el.dataset.template )" data-template="<?php echo esc_attr( $progress ); ?>"><?php echo esc_html( sprintf( $progress, number_format_i18n( $migration['done'] ), number_format_i18n( $migration['total'] ) ) ); ?></span>
				<span class="wpmovielibrary-migration-note"><?php esc_html_e( 'Your 2.1 data is left untouched: you can go back to version 2.1.5 at any time.', 'wpmovielibrary' ); ?></span>
			</p>
		</div>

		<?php if ( $migration['failed'] ) : ?>
			<div class="wpmovielibrary-migration-failed">
				<p><?php esc_html_e( 'These movies could not be updated:', 'wpmovielibrary' ); ?></p>
				<ul>
					<?php foreach ( $migration['failed'] as $failed ) : ?>
						<li><a href="<?php echo esc_url( $failed['link'] ); ?>"><?php echo esc_html( $failed['title'] ); ?></a> — <?php echo esc_html( $failed['message'] ); ?></li>
					<?php endforeach; ?>
				</ul>
				<button type="button" class="button" x-on:click="run( true )" x-bind:disabled="running"><?php esc_html_e( 'Try again', 'wpmovielibrary' ); ?></button>
			</div>
		<?php endif; ?>

		<?php if ( $show_report ) : ?>
			<div class="wpmovielibrary-migration-report">
				<?php foreach ( $migration['errors'] as $error ) : ?>
					<p><?php echo esc_html( $error['label'] ); ?> <code><?php echo esc_html( $error['message'] ); ?></code></p>
				<?php endforeach; ?>
				<?php if ( $migration['report'] ) : ?>
					<p><?php esc_html_e( 'Some of your 2.1 settings work differently in 3.0. To keep the 2.1 behaviour, add the matching lines to your theme\'s functions.php or to a small plugin.', 'wpmovielibrary' ); ?></p>
					<?php foreach ( $migration['report'] as $entry ) : ?>
						<div class="wpmovielibrary-migration-report-entry">
							<p><?php echo esc_html( $entry['label'] ); ?></p>
							<?php if ( '' !== $entry['snippet'] ) : ?>
								<pre><code><?php echo esc_html( $entry['snippet'] ); ?></code></pre>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
				<button type="button" class="button" x-on:click="dismiss()"><?php esc_html_e( 'Hide these notes', 'wpmovielibrary' ); ?></button>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>

