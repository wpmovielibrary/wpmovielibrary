<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables, local to the including function
?>

		<fieldset class="inline-edit-col-wpmoly">
			<h4><?php esc_html_e( 'Movie Dtails', 'wpmovielibrary' ) ?></h4>
			<div class="inline-edit-col">
<?php foreach ( $fields as $id => $field ) : ?>
				<div class="inline-edit-group">
					<label>
						<span class="title"><span class="<?php echo esc_attr( $field['icon'] ) ?>"></span><?php echo esc_html( $field['title'] ); ?></span>
						<select class="inline-edit-movie-detail movie-<?php echo esc_attr( $id ) ?>" <?php if ( true == $field['multi'] ) echo ' multiple="true"'; ?> id="movie-<?php echo esc_attr( $id ) ?>" name="wpmoly_details[<?php echo esc_attr( $id ) ?>]<?php if ( true == $field['multi'] ) echo '[]'; ?>" >
							<option value=""><?php esc_html_e( 'None', 'wpmovielibrary' ) ?></option>
<?php foreach ( $field['options'] as $slug => $title ) : ?>
							<option value="<?php echo esc_attr( $slug ) ?>"><?php echo esc_html( $title ); ?></option>
<?php endforeach; ?>

						</select>
					</label>
				</div>
<?php endforeach; ?>
				<?php wpmoly_nonce_field( 'quickedit-movie-details', $referer = false ) ?>
				<input type="hidden" name="<?php echo esc_attr( $check ) ?>" value="true" />
			</div>
		</fieldset>
