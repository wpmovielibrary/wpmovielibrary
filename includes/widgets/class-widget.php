<?php
/**
 * Define the base widget.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Widget;
use WPMovieLibrary\Migration\Legacy;

/**
 * Base of the four 2.1 widgets: fields declared once drive the form, the
 * saving and the defaults. The 2.1 widget ids are kept, so placed widgets
 * keep their settings.
 *
 * WordPress instantiates widgets itself: they are not singletons.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
abstract class Widget extends WP_Widget {

	/**
	 * Fields: name → `type` (text, textarea, select, checkbox, number),
	 * `label`, `default`, `choices` (select).
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @return array
	 */
	abstract protected function fields() : array;

	/**
	 * Widget body.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @param array $instance Settings, defaults filled.
	 *
	 * @return string HTML, empty to hide the widget.
	 */
	abstract protected function content( array $instance ) : string;

	/**
	 * The 2.1 classes of the widget's markup (`wpmoly details rating`),
	 * on a 2.1 site only, where themes may style them.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @var string
	 */
	protected string $style = '';

	/**
	 * The 2.1 classes of this widget, for these settings.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @param array $instance Settings.
	 *
	 * @return string
	 */
	protected function legacy_style( array $instance ) : string {

		return '';
	}

	/**
	 * 2.1 classes after 3.0 ones, when there are any.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @param string $suffix Classes after the widget's own 2.1 classes (`list item`).
	 *
	 * @return string Leading space included, or ''.
	 */
	protected function legacy( string $suffix = '' ) : string {

		return '' === $this->style ? '' : ' ' . trim( $this->style . ' ' . $suffix );
	}

	/**
	 * Output the widget.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $args     Sidebar arguments.
	 * @param array $instance Settings.
	 */
	public function widget( $args, $instance ) {

		$instance    = $this->defaults( (array) $instance );
		$this->style = false !== get_option( Legacy::SETTINGS ) ? $this->legacy_style( $instance ) : '';
		$content     = $this->content( $instance );
		if ( '' === $content ) {
			return;
		}

		wp_enqueue_style( 'wpmovielibrary' );

		/** This filter is documented in wp-includes/widgets/class-wp-widget-pages.php */
		$title = (string) apply_filters( 'widget_title', (string) $instance['title'], $instance, $this->id_base );

		echo $args['before_widget'] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup
		if ( '' !== $title ) {
			echo ( $args['before_title'] ?? '' ) . esc_html( $title ) . ( $args['after_title'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup
		}
		echo '<div class="wpmovielibrary-widget' . esc_attr( $this->legacy() ) . '">';
		if ( '' !== (string) ( $instance['description'] ?? '' ) ) {
			echo '<p class="wpmovielibrary-widget-description' . esc_attr( $this->legacy( 'description' ) ) . '">' . esc_html( $instance['description'] ) . '</p>';
		}
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by content()
		echo '</div>';
		echo $args['after_widget'] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup
	}

	/**
	 * Save the settings.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Previous settings.
	 *
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {

		$instance = (array) $old_instance;
		foreach ( $this->fields() as $name => $field ) {
			$value = $new_instance[ $name ] ?? '';
			switch ( $field['type'] ) {
				case 'checkbox':
					$instance[ $name ] = empty( $value ) ? 0 : 1;
					break;
				case 'number':
					$instance[ $name ] = (string) absint( $value );
					break;
				case 'textarea':
					$instance[ $name ] = wp_kses( (string) $value, [ 'ul' => [], 'ol' => [], 'li' => [], 'p' => [], 'span' => [], 'em' => [], 'i' => [], 'strong' => [], 'b' => [], 'br' => [] ] );
					break;
				case 'select':
					$value             = (string) $value;
					$instance[ $name ] = array_key_exists( $value, $field['choices'] ) ? $value : (string) $field['default'];
					break;
				default:
					$instance[ $name ] = sanitize_text_field( (string) $value );
			}
		}

		return $instance;
	}

	/**
	 * Output the settings form.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $instance Settings.
	 *
	 * @return string
	 */
	public function form( $instance ) {

		$instance = $this->defaults( (array) $instance );
		foreach ( $this->fields() as $name => $field ) {
			$id    = $this->get_field_id( $name );
			$input = $this->get_field_name( $name );
			$value = $instance[ $name ];

			echo '<p>';
			switch ( $field['type'] ) {
				case 'checkbox':
					printf( '<input type="checkbox" class="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> <label for="%1$s">%4$s</label>', esc_attr( $id ), esc_attr( $input ), checked( ! empty( $value ), true, false ), esc_html( $field['label'] ) );
					break;
				case 'select':
					printf( '<label for="%1$s">%2$s</label> <select class="widefat" id="%1$s" name="%3$s">', esc_attr( $id ), esc_html( $field['label'] ), esc_attr( $input ) );
					foreach ( $field['choices'] as $key => $label ) {
						printf( '<option value="%s" %s>%s</option>', esc_attr( (string) $key ), selected( (string) $value, (string) $key, false ), esc_html( $label ) );
					}
					echo '</select>';
					break;
				case 'textarea':
					printf( '<label for="%1$s">%2$s</label><textarea class="widefat" rows="5" id="%1$s" name="%3$s">%4$s</textarea>', esc_attr( $id ), esc_html( $field['label'] ), esc_attr( $input ), esc_textarea( (string) $value ) );
					if ( ! empty( $field['help'] ) ) {
						echo '<small>' . esc_html( $field['help'] ) . '</small>';
					}
					break;
				default:
					printf( '<label for="%1$s">%2$s</label> <input class="widefat" type="%5$s" id="%1$s" name="%3$s" value="%4$s" />', esc_attr( $id ), esc_html( $field['label'] ), esc_attr( $input ), esc_attr( (string) $value ), 'number' === $field['type'] ? 'number' : 'text' );
			}
			echo '</p>';
		}

		return 'form';
	}

	/**
	 * Settings with defaults for missing and empty values (2.1 saved
	 * empty strings for untouched fields).
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @param array $instance Settings.
	 *
	 * @return array
	 */
	protected function defaults( array $instance ) : array {

		foreach ( $this->fields() as $name => $field ) {
			if ( ! isset( $instance[ $name ] ) || ( '' === $instance[ $name ] && 'checkbox' !== $field['type'] && 'description' !== $name ) ) {
				$instance[ $name ] = $field['default'];
			}
		}

		return $instance;
	}

	/**
	 * A list of links, or a menu that opens the chosen link.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @param array[] $items    `label`, `url`, `count` (null to hide).
	 * @param bool    $dropdown Render as a menu.
	 * @param string  $prompt   Menu prompt.
	 *
	 * @return string
	 */
	protected function links( array $items, bool $dropdown, string $prompt ) : string {

		if ( ! $items ) {
			return '';
		}

		if ( $dropdown ) {
			wp_enqueue_script( 'wpmovielibrary-widgets' );

			$options = '<option value="">' . esc_html( $prompt ) . '</option>';
			foreach ( $items as $item ) {
				$label    = null === $item['count'] ? $item['label'] : sprintf( '%s (%s)', $item['label'], number_format_i18n( (int) $item['count'] ) );
				$options .= '<option value="' . esc_url( $item['url'] ) . '">' . esc_html( $label ) . '</option>';
			}

			return '<select class="wpmovielibrary-widget-menu' . esc_attr( $this->legacy( 'list' ) ) . '" aria-label="' . esc_attr( $prompt ) . '" data-wpmovielibrary-navigate>' . $options . '</select>';
		}

		$html = '';
		foreach ( $items as $item ) {
			$count = null === $item['count'] ? '' : ' <span class="wpmovielibrary-widget-count">' . esc_html( number_format_i18n( (int) $item['count'] ) ) . '</span>';
			$label = '' === $item['url'] ? wp_kses_post( $item['label'] ) : '<a href="' . esc_url( $item['url'] ) . '">' . wp_kses_post( $item['label'] ) . '</a>';
			$html .= '<li' . ( '' === $this->style ? '' : ' class="' . esc_attr( trim( $this->legacy( 'list item' ) ) ) . '"' ) . '>' . $label . $count . '</li>';
		}

		return '<ul class="wpmovielibrary-widget-list' . esc_attr( $this->legacy( 'list' ) ) . '">' . $html . '</ul>';
	}
}
