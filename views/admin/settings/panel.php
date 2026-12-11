<?php
/**
 * Settings panel template.
 *
 * @since    2.1.5
 *
 * @var    array    $sections Settings sections
 * @var    array    $menu Sidebar menu
 * @var    array    $settings Current settings
 * @var    int      $current Current section index
 * @var    array    $notices Notices to display
 * @var    string   $export Current settings, JSON-encoded
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function

$links = array(
	array( 'url' => 'https://github.com/wpmovielibrary/wpmovielibrary', 'title' => __( 'Visit us on GitHub', 'wpmovielibrary' ), 'icon' => 'wpmolicon icon-github' ),
	array( 'url' => 'https://www.facebook.com/wpmovielibrary', 'title' => __( 'Like us on Facebook', 'wpmovielibrary' ), 'icon' => 'wpmolicon icon-facebook' ),
	array( 'url' => 'https://twitter.com/WPMovieLibrary', 'title' => __( 'Follow us on Twitter', 'wpmovielibrary' ), 'icon' => 'wpmolicon icon-twitter' ),
	array( 'url' => 'https://wplibraries.com', 'title' => __( 'Find us on wpLibraries.com', 'wpmovielibrary' ), 'icon' => 'wpmolicon icon-wordpress' ),
);

$buttons = function() {
?>
				<div class="wpmoly-settings-buttons">
					<span class="wpmoly-settings-changed" hidden><?php esc_html_e( 'Settings have changed, you should save them!', 'wpmovielibrary' ); ?></span>
					<button type="submit" class="button button-primary" name="wpmoly_action" value="save"><?php esc_html_e( 'Save Changes', 'wpmovielibrary' ); ?></button>
					<button type="submit" class="button" name="wpmoly_action" value="reset_section" data-confirm="<?php esc_attr_e( 'Are you sure? Resetting will lose all custom values in this section.', 'wpmovielibrary' ); ?>"><?php esc_html_e( 'Reset Section', 'wpmovielibrary' ); ?></button>
					<button type="submit" class="button" name="wpmoly_action" value="reset_all" data-confirm="<?php esc_attr_e( 'Are you sure? Resetting will lose all custom values.', 'wpmovielibrary' ); ?>"><?php esc_html_e( 'Reset All', 'wpmovielibrary' ); ?></button>
				</div>
<?php
};
?>
<div class="wrap wpmoly-settings-wrap">

	<h1 class="screen-reader-text"><?php esc_html_e( 'Settings', 'wpmovielibrary' ); ?></h1>

<?php foreach ( $notices as $notice ) : ?>
	<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> is-dismissible"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
<?php endforeach; ?>

	<form id="wpmoly-settings-form" class="wpmoly-settings" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">

		<input type="hidden" name="action" value="wpmoly_save_settings" />
		<input type="hidden" name="wpmoly_section" id="wpmoly-settings-current" value="<?php echo esc_attr( $current ); ?>" />
		<?php wp_nonce_field( WPMOLY_Settings_Panel::NONCE ); ?>

		<div class="wpmoly-settings-header">
			<h2><?php echo esc_html( WPMOLY_NAME ); ?> <span class="wpmoly-settings-version"><?php echo esc_html( WPMOLY_VERSION ); ?></span></h2>
		</div>

		<div class="wpmoly-settings-toolbar">
<?php $buttons(); ?>
		</div>

		<div class="wpmoly-settings-body">

			<nav class="wpmoly-settings-menu" aria-label="<?php esc_attr_e( 'Settings sections', 'wpmovielibrary' ); ?>">
				<ul>
<?php foreach ( $menu as $item ) :
	if ( 'divide' == $item['type'] ) : ?>
					<li class="wpmoly-settings-menu-divide" role="separator"></li>
<?php continue; endif;

	$section  = $sections[ $item['index'] ];
	$target   = empty( $section['fields'] ) && ! empty( $item['children'] ) ? $item['children'][0] : $item['index'];
	$active   = ( $current == $item['index'] || in_array( $current, $item['children'] ) );
	$icon     = ! empty( $section['icon'] ) ? $section['icon'] : 'wpmolicon icon-cogs';
?>
					<li class="wpmoly-settings-menu-item<?php if ( $active ) echo ' active'; ?><?php if ( ! empty( $item['children'] ) ) echo ' has-children'; ?>">
						<a href="#wpmoly-settings-section-<?php echo esc_attr( $target ); ?>" data-section="<?php echo esc_attr( $target ); ?>"<?php if ( $current == $target ) echo ' aria-current="page"'; ?>><span class="<?php echo esc_attr( $icon ); ?>"></span> <?php echo esc_html( $section['title'] ); ?></a>
<?php if ( ! empty( $item['children'] ) ) : ?>
						<ul>
<?php foreach ( $item['children'] as $child ) : ?>
							<li class="wpmoly-settings-menu-subitem<?php if ( $current == $child ) echo ' active'; ?>">
								<a href="#wpmoly-settings-section-<?php echo esc_attr( $child ); ?>" data-section="<?php echo esc_attr( $child ); ?>"<?php if ( $current == $child ) echo ' aria-current="page"'; ?>><?php if ( ! empty( $sections[ $child ]['icon'] ) ) : ?><span class="<?php echo esc_attr( $sections[ $child ]['icon'] ); ?>"></span> <?php endif; echo esc_html( $sections[ $child ]['title'] ); ?></a>
							</li>
<?php endforeach; ?>
						</ul>
<?php endif; ?>
					</li>
<?php endforeach; ?>
				</ul>
			</nav>

			<div class="wpmoly-settings-content">
<?php foreach ( $sections as $i => $section ) :
	if ( empty( $section['fields'] ) )
		continue;

	$has_import = false;
	foreach ( $section['fields'] as $field )
		if ( isset( $field['type'] ) && 'import_export' == $field['type'] )
			$has_import = true;
?>
				<section class="wpmoly-settings-section" id="wpmoly-settings-section-<?php echo esc_attr( $i ); ?>" data-section="<?php echo esc_attr( $i ); ?>"<?php if ( $current != $i ) echo ' hidden'; ?>>
					<h2><?php echo esc_html( ! empty( $section['heading'] ) ? $section['heading'] : $section['title'] ); ?></h2>
<?php if ( ! empty( $section['desc'] ) ) : ?>
					<div class="wpmoly-settings-section-desc"><?php echo wp_kses_post( $section['desc'] ); ?></div>
<?php endif; ?>
<?php if ( $has_import ) : ?>
					<div class="wpmoly-settings-import-export">
						<h3><?php esc_html_e( 'Import Options', 'wpmovielibrary' ); ?></h3>
						<p class="description"><?php esc_html_e( 'Paste the content of a settings export below, then click Import. Exports from previous versions of WPMovieLibrary work too.', 'wpmovielibrary' ); ?></p>
						<textarea name="wpmoly_import" id="wpmoly-settings-import" class="large-text code" rows="6" data-ignore-changes="1"></textarea>
						<p><button type="submit" class="button" name="wpmoly_action" value="import" id="wpmoly-settings-import-button" data-confirm="<?php esc_attr_e( 'Are you sure? Importing will overwrite your current settings.', 'wpmovielibrary' ); ?>"><?php esc_html_e( 'Import', 'wpmovielibrary' ); ?></button></p>

						<h3><?php esc_html_e( 'Export Options', 'wpmovielibrary' ); ?></h3>
						<p class="description"><?php esc_html_e( 'Copy this to save your settings, or to move them to another site.', 'wpmovielibrary' ); ?></p>
						<textarea id="wpmoly-settings-export" class="large-text code" rows="6" readonly data-ignore-changes="1"><?php echo esc_textarea( $export ); ?></textarea>
						<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wpmoly_export_settings' ), WPMOLY_Settings_Panel::NONCE ) ); ?>"><?php esc_html_e( 'Download Data File', 'wpmovielibrary' ); ?></a></p>
					</div>
<?php else : WPMOLY_Settings_Panel::render_section( $section, $settings ); endif; ?>
				</section>
<?php endforeach; ?>
			</div>

		</div>

		<div class="wpmoly-settings-footer">
			<div class="wpmoly-settings-links">
<?php foreach ( $links as $link ) : ?>
				<a href="<?php echo esc_url( $link['url'] ); ?>" title="<?php echo esc_attr( $link['title'] ); ?>" target="_blank" rel="noopener noreferrer"><span class="<?php echo esc_attr( $link['icon'] ); ?>" aria-hidden="true"></span><span class="screen-reader-text"><?php echo esc_html( $link['title'] ); ?></span></a>
<?php endforeach; ?>
			</div>
<?php $buttons(); ?>
		</div>

	</form>
</div>
