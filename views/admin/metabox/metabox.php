<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

<?php if ( ! is_null( $post_type ) ) : ?>

		<p><?php /* translators: %s: post type name */ printf( esc_html__( 'You can convert this %s to Movie to access WPMovieLibrary features without duplicating your content.', 'wpmovielibrary' ), esc_html( $post_type ) ); ?></p>
		<p id="wpmoly-convert-button">
			<a href="<?php echo esc_url( wpmoly_nonce_url( admin_url( "post.php?post={$post_id}&action=edit&wpmoly_convert_post_type=1" ), 'convert-post-type' ) ) ?>" class="button button-primary button-large"><?php /* translators: %s: post type name */ printf( esc_html__( 'Convert %s to Movie', 'wpmovielibrary' ), esc_html( $post_type ) ); ?></a>
		</p>
<?php else : ?>
		<?php do_action( 'wpmoly_before_metabox_content' ); ?>
		<input type="hidden" id="wpmoly-autocomplete-collection" value="<?php echo esc_attr( wpmoly_o( 'collection-autocomplete' ) ); ?>" />
		<input type="hidden" id="wpmoly-autocomplete-genre" value="<?php echo esc_attr( wpmoly_o( 'genre-autocomplete' ) ); ?>" />
		<input type="hidden" id="wpmoly-autocomplete-actor" value="<?php echo esc_attr( wpmoly_o( 'actor-autocomplete' ) ); ?>" />

		<div id="wpmoly-meta" class="wpmoly-meta">

			<div id="wpmoly-meta-menu-bg"></div>
			<ul id="wpmoly-meta-menu" class="hide-if-no-js">

<?php foreach ( $tabs as $id => $tab ) : ?>

				<li id="wpmoly-meta-<?php echo esc_attr( $id ) ?>" class="tab<?php echo esc_attr( $tab['active'] ) ?>"><a href="#" onclick="wpmoly_meta_panel.navigate( '<?php echo esc_js( $id ) ?>' ) ; return false;"><span class="<?php echo esc_attr( $tab['icon'] ) ?>"></span>&nbsp; <span class="text"><?php echo esc_html( $tab['title'] ) ?></span></a></li>
<?php endforeach; ?>
				<li class="tab off"><a href="#" onclick="wpmoly_meta_panel.resize() ; return false;"><span class="wpmolicon icon-collapse"></span>&nbsp; <span class="text"><?php esc_html_e( 'Collapse', 'wpmovielibrary' ) ?></span></a></li>
			</ul>

			<div id="wpmoly-meta-panels">

				<?php do_action( 'wpmoly_before_metabox_panels' ); ?>

<?php foreach ( $panels as $id => $panel ) : ?>

				<div id="wpmoly-meta-<?php echo esc_attr( $id ) ?>-panel" class="panel<?php echo esc_attr( $panel['active'] ) ?> hide-if-js"><?php echo $panel['content'] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- panel markup with form controls, rendered by the metabox/panels/ templates which escape their output. ?></div>
<?php endforeach; ?>

				<?php do_action( 'wpmoly_after_metabox_panels' ); ?>
			</div>
			<div style="clear:both"></div>

		</div>

		<?php do_action( 'wpmoly_after_metabox_content' ); ?>

<?php endif; ?>