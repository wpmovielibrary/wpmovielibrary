<?php
/**
 * Admin layout: plugin header, menu and the page content.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var string $content     Page content, rendered and escaped by its template; none above core screens.
 * @var string $plugin_page Current plugin page slug.
 * @var string $hook_suffix Current screen id.
 * @var string $post_type   Current post type, on list screens.
 * @var string $variant     Layout variant, as an `is-{variant}` class: `movies` covers the core movie list.
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$content ??= '';
$variant ??= '';
$hook_suffix ??= '';
$plugin_page ??= '';
$post_type ??= '';
?>
<div class="<?php echo esc_attr( implode( ' ', array_filter( [ 'wpmovielibrary-wrapper', '' === $content ? 'is-header' : '', $variant ? 'is-' . $variant : '' ] ) ) ); ?>">
	<div class="wpmovielibrary-header">
		<div class="wpmovielibrary-brand">
			<img class="wpmovielibrary-logo" src="<?php echo esc_url( WPMOLY_URL . 'admin/assets/images/logo-mark.svg' ); ?>" width="543" height="403" alt="" />
			<span class="wpmovielibrary-brand-text">
				<span class="wpmovielibrary-name"><?php esc_html_e( 'My Movie Library', 'wpmovielibrary' ); ?></span>
				<a class="wpmovielibrary-version" href="<?php echo esc_url( admin_url( 'admin.php?page=wpmovielibrary-about' ) ); ?>" title="<?php esc_attr_e( 'About wpMovieLibrary', 'wpmovielibrary' ); ?>"><?php echo esc_html( WPMOLY_VERSION ); ?></a>
			</span>
		</div>
	</div>
	<div class="wpmovielibrary-menu">
		<ul>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<li class="<?php echo esc_attr( 'wpmovielibrary' === $plugin_page ? 'is-active' : '' ); ?>"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpmovielibrary' ) ); ?>"><?php esc_html_e( 'Dashboard', 'wpmovielibrary' ); ?></a></li>
			<?php endif; ?>
			<li class="<?php echo esc_attr( 'edit-movie' === $hook_suffix && 'movie' === $post_type ? 'is-active' : '' ); ?>"><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=movie' ) ); ?>"><?php esc_html_e( 'Movies', 'wpmovielibrary' ); ?></a></li>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<li class="<?php echo esc_attr( 'wpmovielibrary-importer' === $plugin_page ? 'is-active' : '' ); ?>"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpmovielibrary-importer' ) ); ?>"><?php esc_html_e( 'Importer', 'wpmovielibrary' ); ?></a></li>
			<li class="<?php echo esc_attr( 'wpmovielibrary-settings' === $plugin_page ? 'is-active' : '' ); ?>"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpmovielibrary-settings' ) ); ?>"><?php esc_html_e( 'Settings', 'wpmovielibrary' ); ?></a></li>
			<?php endif; ?>
		</ul>
	</div>
	<?php if ( '' !== $content ) : ?>
		<div class="wpmovielibrary-notices"><hr class="wp-header-end"></div>
		<div class="wpmovielibrary-content">
			<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered and escaped by the page template ?>
		</div>
	<?php endif; ?>
</div>
