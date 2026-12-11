<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>


					<div id="wpmoly-tmdb" class="wpmoly-tmdb">

						<div id="wpmoly-movie-meta-search" class="wpmoly-movie-meta-search">

							<p><strong><?php esc_html_e( 'Find movie on TMDb:', 'wpmovielibrary' ); ?></strong></p>

							<div>
								<?php wpmoly_nonce_field( 'search-movies' ) ?>
								<select id="tmdb_search_lang" name="wpmoly[lang]" onchange="wpmoly_edit_meta.lang=this.value;">
<?php foreach ( $languages as $code => $lang ) : ?>
									<option value="<?php echo esc_attr( $code ) ?>" <?php selected( wpmoly_o( 'api-language' ), $code ); ?>><?php echo esc_html( $lang ) ?></option>
<?php endforeach; ?>
								</select>
								<select id="tmdb_search_type" name="wpmoly[tmdb_search_type]">
									<option value="title" selected="selected"><?php esc_html_e( 'Movie Title', 'wpmovielibrary' ); ?></option>
									<option value="id"><?php esc_html_e( 'TMDb ID', 'wpmovielibrary' ); ?></option>
								</select>
								<input id="tmdb_query" type="text" name="wpmoly[tmdb_query]" value="" size="30" maxlength="32" placeholder="<?php esc_attr_e( 'ex: The Secret Life of Walter Mitty', 'wpmovielibrary' ); ?>" />
								<a id="tmdb_search_clean" title="<?php esc_attr_e( 'Clean Search', 'wpmovielibrary' ); ?>" href="#"><span class="wpmolicon icon-no-alt"></span></a>
								<a id="tmdb_search" name="wpmoly[tmdb_search]" title="<?php esc_attr_e( 'Search', 'wpmovielibrary' ); ?>" href="<?php echo esc_url( get_edit_post_link() ) ?>&amp;wpmoly_auto_fetch=1" onclick="wpmoly.editor.meta.search(); return false;" class="button button-secondary button-icon"><span class="wpmolicon icon-search"></span></a>
								<a id="tmdb_update" name="wpmoly[tmdb_update]" title="<?php esc_attr_e( 'Update', 'wpmovielibrary' ); ?>" href="<?php echo esc_url( get_edit_post_link() ) ?>&amp;wpmoly_auto_fetch=1" onclick="wpmoly.editor.meta.update(); return false;" class="button button-secondary button-icon"><span class="wpmolicon icon-update"></span></a>
								<span class="spinner"></span>
								<?php wpmoly_nonce_field( 'empty-movie-meta' ) ?>
								<?php wpmoly_nonce_field( 'save-movie-meta' ) ?>
								<a id="tmdb_empty" name="wpmoly[tmdb_empty]" title="<?php esc_attr_e( 'Empty Results', 'wpmovielibrary' ); ?>" href="<?php echo esc_url( get_edit_post_link() ) ?>&amp;wpmovielibrary-empty-meta=1" onclick="wpmoly.editor.meta.empty_results(); return false;" class="button button-secondary button-empty button-icon hide-if-no-js"><span class="wpmolicon icon-erase"></span></a>
							</div>

							<div id="wpmoly_status"></div>

							<div id="meta_data"></div>

							<input type="hidden" id="wpmoly_actor_limit" class="hide-if-js hide-if-no-js" value="<?php echo esc_attr( wpmoly_o( 'actor-limit' ) ) ?>" />
							<input type="hidden" id="wpmoly_poster_featured" class="hide-if-js hide-if-no-js" value="<?php echo ( 1 == wpmoly_o( 'poster-featured' ) ? '1' : '0' ) ?>" />

						</div>

						<div id="wpmoly-movie-meta" class="wpmoly-movie-meta">
<?php 
foreach ( $metas as $slug => $meta ) :
	$value = '';
	if ( ! $empty && isset( $metadata[ $slug ] ) )
		$value = apply_filters( 'wpmoly_stringify_array', $metadata[ $slug ] );
?>
							<div class="wpmoly-movie-meta-edit wpmoly-movie-meta-edit-<?php echo esc_attr( $slug ); ?> <?php echo esc_attr( $meta['size'] ) ?>">
								<div class="wpmoly-movie-meta-label">
									<label for="meta_data_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $meta['title'] ); // Already translated in includes/config/wpmoly-movies.php. ?></label>
								</div>
								<div class="wpmoly-movie-meta-value">
<?php if ( 'textarea' == $meta['type'] ) : ?>
									<textarea id="meta_data_<?php echo esc_attr( $slug ); ?>" name="meta[<?php echo esc_attr( $slug ); ?>]" class="meta-data-field" rows="6"><?php echo esc_textarea( $value ) ?></textarea>
<?php elseif ( in_array( $meta['type'], array( 'text', 'hidden' ) ) ) : ?>
									<input type="<?php echo esc_attr( $meta['type'] ); ?>" id="meta_data_<?php echo esc_attr( $slug ); ?>" name="meta[<?php echo esc_attr( $slug ); ?>]" class="meta-data-field" value="<?php echo esc_attr( $value ) ?>" />
<?php endif; ?>
								</div>
							</div>
<?php endforeach; ?>

						</div>

					</div>