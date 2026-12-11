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
		<label for="<?php echo esc_attr( $widget->get_field_id( 'taxonomy' ) ); ?>"><h4 class="wpmoly-widget-title"><?php esc_html_e( 'Taxonomy', 'wpmovielibrary' ); ?></h4></label> 
		<select class="widefat" id="<?php echo esc_attr( $widget->get_field_id( 'taxonomy' ) ); ?>" name="<?php echo esc_attr( $widget->get_field_name( 'taxonomy' ) ); ?>">
			<option value="collection" <?php selected( $taxonomy, 'collection' ); ?>><?php esc_html_e( 'Collections', 'wpmovielibrary' ); ?></option>
			<option value="genre" <?php selected( $taxonomy, 'genre' ); ?>><?php esc_html_e( 'Genres', 'wpmovielibrary' ); ?></option>
			<option value="actor" <?php selected( $taxonomy, 'actor' ); ?>><?php esc_html_e( 'Actors', 'wpmovielibrary' ); ?></option>
		</select>
		<label for="<?php echo esc_attr( $widget->get_field_id( 'orderby' ) ); ?>"><h4 class="wpmoly-widget-title"><?php esc_html_e( 'Order taxonomies by ...', 'wpmovielibrary' ); ?></h4></label> 
		<select class="widefat" id="<?php echo esc_attr( $widget->get_field_id( 'orderby' ) ); ?>" name="<?php echo esc_attr( $widget->get_field_name( 'orderby' ) ); ?>">
			<option value="count" <?php selected( $orderby, 'count' ); ?>><?php esc_html_e( 'Movie count', 'wpmovielibrary' ); ?></option>
			<option value="name" <?php selected( $orderby, 'name' ); ?>><?php esc_html_e( 'Taxonomy name', 'wpmovielibrary' ); ?></option>
		</select>
		<label for="<?php echo esc_attr( $widget->get_field_id( 'order' ) ); ?>"><h4 class="wpmoly-widget-title"><?php esc_html_e( 'Sort taxonomies ...', 'wpmovielibrary' ); ?></h4></label>
		<select class="widefat" id="<?php echo esc_attr( $widget->get_field_id( 'order' ) ); ?>" name="<?php echo esc_attr( $widget->get_field_name( 'order' ) ); ?>">
			<option value="ASC" <?php selected( $order, 'ASC' ); ?>><?php esc_html_e( 'Ascending', 'wpmovielibrary' ); ?></option>
			<option value="DESC" <?php selected( $order, 'DESC' ); ?>><?php esc_html_e( 'Descending', 'wpmovielibrary' ); ?></option>
		</select>
	</p>
	<p>
		<input id="<?php echo esc_attr( $widget->get_field_id( 'list' ) ); ?>" name="<?php echo esc_attr( $widget->get_field_name( 'list' ) ); ?>" type="checkbox" value="1" <?php checked( $list, 1 ); ?> /> 
		<label for="<?php echo esc_attr( $widget->get_field_id( 'list' ) ); ?>"><?php esc_html_e( 'Show as dropdown', 'wpmovielibrary' ); ?></label><br />
		<input id="<?php echo esc_attr( $widget->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $widget->get_field_name( 'count' ) ); ?>" type="checkbox" value="1" <?php checked( $count, 1 ); ?> /> 
		<label for="<?php echo esc_attr( $widget->get_field_id( 'count' ) ); ?>"><?php esc_html_e( 'Show movies count', 'wpmovielibrary' ); ?></label><br />
		<input id="<?php echo esc_attr( $widget->get_field_id( 'css' ) ); ?>" name="<?php echo esc_attr( $widget->get_field_name( 'css' ) ); ?>" type="checkbox" value="1" <?php checked( $css, 1 ); ?> /> 
		<label for="<?php echo esc_attr( $widget->get_field_id( 'css' ) ); ?>"><?php esc_html_e( 'Custom Style (only for dropdown)', 'wpmovielibrary' ); ?></label>
		<label for="<?php echo esc_attr( $widget->get_field_id( 'limit' ) ); ?>"><h4 class="wpmoly-widget-title"><?php esc_html_e( 'Number of collections to show', 'wpmovielibrary' ); ?></h4></label>
		<input id="<?php echo esc_attr( $widget->get_field_id( 'limit' ) ); ?>" name="<?php echo esc_attr( $widget->get_field_name( 'limit' ) ); ?>" type="text" size="3" value="<?php echo esc_attr( $limit ); ?>" /> <em><?php esc_html_e( 'Set to 0 to disable limit. Not recommended.', 'wpmovielibrary' ); ?></em>
	</p>