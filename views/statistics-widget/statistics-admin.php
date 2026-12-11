<?php

defined( 'ABSPATH' ) || exit;
extract( $instance );
?>
	<p>
		<label for="<?php echo esc_attr( $widget->get_field_id( 'title' ) ); ?>"><h4 class="wpmoly-widget-title"><?php esc_html_e( 'Title', 'wpmovielibrary' ); ?></h4></label> 
		<input class="widefat" id="<?php echo esc_attr( $widget->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $widget->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
	</p>
	<p>
		<label for="<?php echo esc_attr( $widget->get_field_id( 'description' ) ); ?>"><h4 class="wpmoly-widget-title"><?php esc_html_e( 'Description', 'wpmovielibrary' ); ?></h4></label> 
		<textarea class="widefat" id="<?php echo esc_attr( $widget->get_field_id( 'description' ) ); ?>" name="<?php echo esc_attr( $widget->get_field_name( 'description' ) ); ?>"><?php echo esc_textarea( $description ); ?></textarea>
	</p>
	<p>
		<label for="<?php echo esc_attr( $widget->get_field_id( 'format' ) ); ?>"><h4 class="wpmoly-widget-title"><?php esc_html_e( 'Format', 'wpmovielibrary' ); ?></h4></label>
		<em><?php esc_html_e( 'You can edit the format of the Widget\'s content; basic HTML tags are allowed (ul, ol, li, p, span, em, i, p, strong, b, br). Format Tags are:', 'wpmovielibrary' ) ?></em><br />
		<ul>
			<li><em><code>{total}</code>: <?php esc_html_e( 'Total number of movies', 'wpmovielibrary' ) ?>.</em></li>
			<li><em><code>{collections}</code>: <?php esc_html_e( 'Number of Collections.', 'wpmovielibrary' ) ?></em></li>
			<li><em><code>{genres}</code>: <?php esc_html_e( 'Number of Genres.', 'wpmovielibrary' ) ?></em></li>
			<li><em><code>{actors}</code>: <?php esc_html_e( 'Number of Actors.', 'wpmovielibrary' ) ?></em></li>
		</ul>
		<textarea class="widefat" id="<?php echo esc_attr( $widget->get_field_id( 'format' ) ); ?>" name="<?php echo esc_attr( $widget->get_field_name( 'format' ) ); ?>"><?php echo wp_kses( $format, array( 'ul' => array(), 'ol' => array(), 'li' => array(), 'p' => array(), 'span' => array(), 'em' => array(), 'i' => array(), 'p' => array(), 'strong' => array(), 'b' => array(), 'br' => array() ) ); ?></textarea>
	</p>
