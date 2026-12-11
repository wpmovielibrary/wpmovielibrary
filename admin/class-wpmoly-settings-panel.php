<?php
/**
 * WPMovieLibrary Settings Panel Class extension.
 *
 * Internal replacement for the ReduxFramework settings panel. Renders the
 * sections and fields defined in includes/config/wpmoly-settings.php and
 * stores them in the 'wpmoly_settings' option, using the exact same format
 * ReduxFramework used so existing settings keep working.
 *
 * @package   WPMovieLibrary
 * @author    Charlie MERLAND <charlie@caercam.org>
 * @license   GPL-3.0
 * @link      https://www.caercam.org/
 * @copyright 2016 Charlie MERLAND
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPMOLY_Settings_Panel' ) ) :

	class WPMOLY_Settings_Panel extends WPMOLY_Module {

		/**
		 * Settings page slug.
		 *
		 * @var    string
		 */
		const PAGE = 'wpmovielibrary-settings';

		/**
		 * Nonce action for every settings form action.
		 *
		 * @var    string
		 */
		const NONCE = 'wpmoly-save-settings';

		/**
		 * Field types that do not hold any value.
		 *
		 * @var    array
		 */
		private static $no_value = array( 'section', 'info', 'divide', 'raw', 'import_export' );

		/**
		 * Constructor
		 *
		 * @since    2.1.5
		 */
		public function __construct() {

			$this->register_hook_callbacks();
		}

		/**
		 * Register callbacks for actions and filters
		 *
		 * @since    2.1.5
		 */
		public function register_hook_callbacks() {

			add_action( 'admin_init', array( 'WPMOLY_Settings', 'maybe_save_defaults' ) );
			add_action( 'admin_post_wpmoly_save_settings', array( $this, 'save' ) );
			add_action( 'admin_post_wpmoly_export_settings', array( $this, 'export' ) );
		}

		/**
		 * Initializes variables
		 *
		 * @since    2.1.5
		 */
		public function init() {}

		/**
		 * Prepares sites to use the plugin during activation
		 *
		 * @since    2.1.5
		 *
		 * @param    bool    $network_wide
		 */
		public function activate( $network_wide ) {}

		/**
		 * Rolls back activation procedures when de-activating the plugin
		 *
		 * @since    2.1.5
		 */
		public function deactivate() {}

		/** * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
		 *
		 *                            Sections
		 *
		 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

		/**
		 * Get the settings sections with all dynamic field options
		 * resolved.
		 *
		 * @since    2.1.5
		 *
		 * @return   array
		 */
		public static function get_sections() {

			static $sections = null;

			if ( ! is_null( $sections ) )
				return $sections;

			$sections = (array) WPMOLY_Settings::get_default_settings();
			foreach ( $sections as $i => $section ) {
				if ( empty( $section['fields'] ) || ! is_array( $section['fields'] ) )
					continue;
				foreach ( $section['fields'] as $slug => $field )
					$sections[ $i ]['fields'][ $slug ] = self::prepare_field( $field );
			}

			return $sections;
		}

		/**
		 * Build the sidebar menu: top-level sections, their
		 * subsections and dividers.
		 *
		 * @since    2.1.5
		 *
		 * @return   array
		 */
		private static function get_menu() {

			$menu   = array();
			$parent = null;

			foreach ( self::get_sections() as $i => $section ) {

				if ( isset( $section['type'] ) && 'divide' == $section['type'] ) {
					$menu[] = array( 'type' => 'divide' );
					$parent = null;
					continue;
				}

				if ( empty( $section['title'] ) )
					continue;

				if ( ! empty( $section['subsection'] ) && ! is_null( $parent ) ) {
					$menu[ $parent ]['children'][] = $i;
					continue;
				}

				$menu[] = array( 'type' => 'section', 'index' => $i, 'children' => array() );
				$parent = count( $menu ) - 1;
			}

			return $menu;
		}

		/**
		 * Resolve dynamic field options: WordPress data, movie tags.
		 *
		 * @since    2.1.5
		 *
		 * @param    array    $field Field definition
		 *
		 * @return   array
		 */
		private static function prepare_field( $field ) {

			if ( empty( $field['type'] ) )
				return $field;

			$movie_tags = array( 'wpmoly-headbox-title', 'wpmoly-headbox-subtitle', 'wpmoly-headbox-details-1', 'wpmoly-headbox-details-2', 'wpmoly-headbox-details-3' );
			if ( isset( $field['id'] ) && in_array( $field['id'], $movie_tags ) )
				$field['options'] = WPMOLY_Settings::get_available_movie_tags();

			if ( ! empty( $field['data'] ) && empty( $field['options'] ) ) {

				$options = array();
				if ( 'post_types' == $field['data'] ) {
					$post_types = get_post_types( array( 'public' => true ), 'objects' );
					unset( $post_types['attachment'], $post_types['movie'] );
					foreach ( $post_types as $name => $post_type )
						$options[ $name ] = $post_type->labels->name;
				} else if ( 'pages' == $field['data'] ) {
					$pages = get_pages( array( 'post_status' => 'publish,private,draft' ) );
					foreach ( $pages as $page )
						/* translators: %d: page ID */
						$options[ $page->ID ] = '' != $page->post_title ? $page->post_title : sprintf( __( '#%d (no title)', 'wpmovielibrary' ), $page->ID );
				}

				$field['options'] = $options;
			}

			if ( 'select' == $field['type'] && ! empty( $field['sortable'] ) )
				$field['multi'] = true;

			/**
			 * Filter a settings field definition before use.
			 *
			 * @since    2.1.5
			 *
			 * @param    array    $field Field definition
			 */
			return apply_filters( 'wpmoly_filter_settings_field', $field );
		}

		/** * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
		 *
		 *                            Rendering
		 *
		 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

		/**
		 * Render the settings page.
		 *
		 * @since    2.1.5
		 */
		public static function render_page() {

			if ( ! current_user_can( 'manage_options' ) )
				wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wpmovielibrary' ) );

			$sections = self::get_sections();
			$settings = WPMOLY_Settings::get_settings();
			if ( ! is_array( $settings ) )
				$settings = array();

			// Display only: which tab to open
			$current = isset( $_GET['section'] ) ? absint( $_GET['section'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! isset( $sections[ $current ] ) || empty( $sections[ $current ]['fields'] ) )
				$current = self::get_first_section();

			$attributes = array(
				'sections' => $sections,
				'menu'     => self::get_menu(),
				'settings' => $settings,
				'current'  => $current,
				'notices'  => self::get_notices(),
				'export'   => wp_json_encode( $settings ),
			);

			// The template escapes its own output
			echo self::render_admin_template( 'settings/panel.php', $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/**
		 * Get the index of the first section holding fields.
		 *
		 * @since    2.1.5
		 *
		 * @return   int
		 */
		private static function get_first_section() {

			foreach ( self::get_sections() as $i => $section )
				if ( ! empty( $section['fields'] ) )
					return $i;

			return 0;
		}

		/**
		 * Render a section's fields.
		 *
		 * @since    2.1.5
		 *
		 * @param    array    $section Section definition
		 * @param    array    $settings Current settings
		 */
		public static function render_section( $section, $settings ) {

			if ( empty( $section['fields'] ) )
				return;

			echo '<table class="form-table wpmoly-settings-table"><tbody>';

			foreach ( $section['fields'] as $field ) {

				if ( empty( $field['type'] ) )
					continue;

				// Group heading: close the current table, open a new one
				if ( 'section' == $field['type'] ) {
					echo '</tbody></table>';
					if ( ! empty( $field['title'] ) || ! empty( $field['subtitle'] ) ) {
						echo '<div class="wpmoly-settings-group">';
						if ( ! empty( $field['title'] ) )
							echo '<h3>' . esc_html( $field['title'] ) . '</h3>';
						if ( ! empty( $field['subtitle'] ) )
							echo '<p class="description">' . wp_kses_post( $field['subtitle'] ) . '</p>';
						echo '</div>';
					}
					$class = ! empty( $field['indent'] ) ? 'form-table wpmoly-settings-table wpmoly-settings-table-indent' : 'form-table wpmoly-settings-table';
					echo '<table class="' . esc_attr( $class ) . '"><tbody>';
					continue;
				}

				self::render_row( $field, $settings );
			}

			echo '</tbody></table>';
		}

		/**
		 * Render a single field row.
		 *
		 * @since    2.1.5
		 *
		 * @param    array    $field Field definition
		 * @param    array    $settings Current settings
		 */
		private static function render_row( $field, $settings ) {

			$id    = isset( $field['id'] ) ? $field['id'] : '';
			$class = array( 'wpmoly-settings-field', 'wpmoly-settings-field-' . sanitize_html_class( $field['type'] ) );
			if ( ! empty( $field['indent'] ) )
				$class[] = 'wpmoly-settings-field-indent';

			$required = '';
			if ( ! empty( $field['required'] ) ) {
				$conditions = $field['required'];
				if ( ! is_array( reset( $conditions ) ) )
					$conditions = array( $conditions );
				$required = wp_json_encode( $conditions );
			}

			$row = sprintf(
				'<tr class="%s" id="%s"%s>',
				esc_attr( implode( ' ', $class ) ),
				esc_attr( 'wpmoly-settings-row-' . $id ),
				$required ? ' data-required="' . esc_attr( $required ) . '"' : ''
			);

			// Full-width fields
			if ( in_array( $field['type'], array( 'info', 'raw', 'import_export' ) ) ) {
				echo $row . '<td colspan="2">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
				self::render_control( $field, null );
				echo '</td></tr>';
				return;
			}

			$value = self::get_value( $field, $settings );

			echo $row; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
			echo '<th scope="row">';
			if ( ! empty( $field['title'] ) )
				printf( '<label for="%s">%s</label>', esc_attr( $id ), esc_html( $field['title'] ) );
			if ( ! empty( $field['subtitle'] ) )
				echo '<span class="wpmoly-settings-subtitle">' . wp_kses_post( $field['subtitle'] ) . '</span>';
			echo '</th><td>';

			self::render_control( $field, $value );

			foreach ( array( 'desc', 'description' ) as $key )
				if ( ! empty( $field[ $key ] ) )
					echo '<div class="description wpmoly-settings-desc">' . wp_kses_post( $field[ $key ] ) . '</div>';

			echo '</td></tr>';
		}

		/**
		 * Get a field's current value, or its default.
		 *
		 * @since    2.1.5
		 *
		 * @param    array    $field Field definition
		 * @param    array    $settings Current settings
		 *
		 * @return   mixed
		 */
		private static function get_value( $field, $settings ) {

			if ( isset( $field['id'] ) && array_key_exists( $field['id'], $settings ) )
				return $settings[ $field['id'] ];

			return WPMOLY_Settings::get_field_default( $field );
		}

		/**
		 * Render a field's control.
		 *
		 * @since    2.1.5
		 *
		 * @param    array    $field Field definition
		 * @param    mixed    $value Current value
		 */
		private static function render_control( $field, $value ) {

			$id      = isset( $field['id'] ) ? $field['id'] : '';
			$name    = 'wpmoly_settings[' . $id . ']';
			$options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();

			switch ( $field['type'] ) {

				case 'switch':
					$labels = array(
						'1' => ! empty( $field['on'] ) ? $field['on'] : __( 'On', 'wpmovielibrary' ),
						'0' => ! empty( $field['off'] ) ? $field['off'] : __( 'Off', 'wpmovielibrary' ),
					);
					self::render_buttons( $id, $name, $labels, (string) intval( $value ), 'wpmoly-settings-switch' );
					break;

				case 'button_set':
					self::render_buttons( $id, $name, $options, (string) $value, 'wpmoly-settings-button-set' );
					break;

				case 'text':
					printf( '<input type="text" class="regular-text" id="%s" name="%s" value="%s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( is_scalar( $value ) ? $value : '' ) );
					break;

				case 'slider':
					$min  = isset( $field['min'] ) ? intval( $field['min'] ) : 0;
					$max  = isset( $field['max'] ) ? intval( $field['max'] ) : 100;
					$step = isset( $field['step'] ) ? intval( $field['step'] ) : 1;
					printf(
						'<div class="wpmoly-settings-slider"><input type="range" id="%1$s" name="%2$s" min="%3$s" max="%4$s" step="%5$s" value="%6$s" /> <input type="number" class="small-text" min="%3$s" max="%4$s" step="%5$s" value="%6$s" aria-label="%7$s" /></div>',
						esc_attr( $id ), esc_attr( $name ), esc_attr( $min ), esc_attr( $max ), esc_attr( $step ), esc_attr( intval( $value ) ), esc_attr( isset( $field['title'] ) ? $field['title'] : '' )
					);
					break;

				case 'select':
					self::render_select( $id, $name, $options, $value, ! empty( $field['multi'] ), ! empty( $field['sortable'] ) );
					break;

				case 'sorter':
					self::render_sorter( $field, $value );
					break;

				case 'info':
					$style = ! empty( $field['style'] ) ? $field['style'] : 'normal';
					echo '<div class="wpmoly-settings-info wpmoly-settings-info-' . esc_attr( $style ) . '">';
					if ( ! empty( $field['icon'] ) )
						echo '<span class="wpmoly-settings-info-icon ' . esc_attr( $field['icon'] ) . '"></span>';
					if ( ! empty( $field['title'] ) )
						echo '<strong>' . esc_html( $field['title'] ) . '</strong> ';
					if ( ! empty( $field['desc'] ) )
						echo '<span>' . wp_kses_post( $field['desc'] ) . '</span>';
					echo '</div>';
					break;

				case 'raw':
					if ( ! empty( $field['content'] ) )
						echo wp_kses_post( $field['content'] );
					break;

				case 'import_export':
					// Rendered by the panel template, see views/admin/settings/panel.php
					echo '<div class="wpmoly-settings-import-export-placeholder"></div>';
					break;

				default:
					break;
			}
		}

		/**
		 * Render a set of mutually exclusive buttons (switch, button set).
		 *
		 * @since    2.1.5
		 *
		 * @param    string    $id Field ID
		 * @param    string    $name Input name
		 * @param    array     $options Value => Label
		 * @param    string    $value Current value
		 * @param    string    $class Container class
		 */
		private static function render_buttons( $id, $name, $options, $value, $class ) {

			echo '<fieldset class="' . esc_attr( $class ) . '" id="' . esc_attr( $id ) . '">';
			foreach ( $options as $key => $label ) {
				$input_id = $id . '-' . sanitize_html_class( $key );
				printf(
					'<input type="radio" id="%1$s" name="%2$s" value="%3$s"%4$s /><label for="%1$s">%5$s</label>',
					esc_attr( $input_id ), esc_attr( $name ), esc_attr( $key ), checked( (string) $key, $value, false ), esc_html( $label )
				);
			}
			echo '</fieldset>';
		}

		/**
		 * Render a select field. Multiple selects are enhanced by
		 * wpmoly-multiselect.js.
		 *
		 * @since    2.1.5
		 *
		 * @param    string     $id Field ID
		 * @param    string     $name Input name
		 * @param    array      $options Value => Label
		 * @param    mixed      $value Current value
		 * @param    boolean    $multi Multiple select?
		 * @param    boolean    $sortable Sortable values?
		 */
		public static function render_select( $id, $name, $options, $value, $multi = false, $sortable = false ) {

			if ( empty( $options ) ) {
				echo '<strong>' . esc_html__( 'No items of this type were found.', 'wpmovielibrary' ) . '</strong>';
				return;
			}

			if ( $multi ) {

				$value = array_map( 'strval', array_values( (array) $value ) );

				// Selected options first, in their saved order
				$ordered = array();
				foreach ( $value as $key )
					if ( isset( $options[ $key ] ) )
						$ordered[ $key ] = $options[ $key ];
				$options = $ordered + $options;

				printf(
					'<select id="%s" name="%s[]" multiple="multiple" class="wpmoly-multiselect"%s data-placeholder="%s">',
					esc_attr( $id ), esc_attr( $name ), $sortable ? ' data-sortable="1"' : '', esc_attr__( 'Select an item', 'wpmovielibrary' )
				);
				foreach ( $options as $key => $label )
					printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( in_array( (string) $key, $value, true ), true, false ), esc_html( $label ) );
				echo '</select>';
				return;
			}

			printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
			if ( ! isset( $options[''] ) )
				echo '<option value="">&mdash; ' . esc_html__( 'Select', 'wpmovielibrary' ) . ' &mdash;</option>';
			foreach ( $options as $key => $label ) {
				if ( is_array( $label ) ) {
					echo '<optgroup label="' . esc_attr( $key ) . '">';
					foreach ( $label as $k => $l )
						printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( (string) $k, (string) $value, false ), esc_html( $l ) );
					echo '</optgroup>';
					continue;
				}
				printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( (string) $key, is_scalar( $value ) ? (string) $value : '', false ), esc_html( $label ) );
			}
			echo '</select>';
		}

		/**
		 * Render a sorter field: two connected lists, 'used' and
		 * 'available'. Saved in ReduxFramework format, including the
		 * 'placebo' entries.
		 *
		 * @since    2.1.5
		 *
		 * @param    array    $field Field definition
		 * @param    array    $value Current value
		 */
		private static function render_sorter( $field, $value ) {

			$id     = $field['id'];
			$groups = self::normalize_sorter( $field, $value );
			$titles = array(
				'used'      => __( 'Used', 'wpmovielibrary' ),
				'available' => __( 'Available', 'wpmovielibrary' ),
			);

			echo '<div class="wpmoly-settings-sorter" id="' . esc_attr( $id ) . '">';
			foreach ( $groups as $group => $items ) {
				$list_id = $id . '_' . $group;
				echo '<div class="wpmoly-settings-sorter-column">';
				echo '<h4 id="' . esc_attr( $list_id ) . '-title">' . esc_html( $titles[ $group ] ) . '</h4>';
				printf( '<input type="hidden" name="wpmoly_settings[%s][%s][placebo]" value="placebo" />', esc_attr( $id ), esc_attr( $group ) );
				printf( '<ul id="%s" class="wpmoly-settings-sorter-list" data-group="%s" aria-labelledby="%s-title">', esc_attr( $list_id ), esc_attr( $group ), esc_attr( $list_id ) );
				foreach ( $items as $key => $label ) {
					printf(
						'<li draggable="true" tabindex="0" data-key="%1$s">%2$s<input type="hidden" name="wpmoly_settings[%3$s][%4$s][%1$s]" value="%5$s" /></li>',
						esc_attr( $key ), esc_html( $label ), esc_attr( $id ), esc_attr( $group ), esc_attr( $label )
					);
				}
				echo '</ul></div>';
			}
			echo '</div>';
			echo '<p class="description wpmoly-settings-sorter-help">' . esc_html__( 'Drag items between lists to enable or disable them, and up or down to reorder them. With the keyboard: Enter moves the focused item to the other list, Alt + Up/Down reorders it.', 'wpmovielibrary' ) . '</p>';
		}

		/**
		 * Clean up a sorter value: known keys only, no placebo, every
		 * known key present in one of the groups.
		 *
		 * @since    2.1.5
		 *
		 * @param    array    $field Field definition
		 * @param    mixed    $value Sorter value
		 *
		 * @return   array    'used' and 'available' lists, key => label
		 */
		private static function normalize_sorter( $field, $value ) {

			$labels = array();
			if ( ! empty( $field['options'] ) && is_array( $field['options'] ) )
				foreach ( $field['options'] as $group => $items )
					if ( is_array( $items ) )
						foreach ( $items as $key => $label )
							if ( ! isset( $labels[ $key ] ) )
								$labels[ $key ] = $label;

			$groups = array( 'used' => array(), 'available' => array() );
			$value  = is_array( $value ) ? $value : array();
			$seen   = array();

			foreach ( array_keys( $groups ) as $group ) {
				if ( empty( $value[ $group ] ) || ! is_array( $value[ $group ] ) )
					continue;
				foreach ( array_keys( $value[ $group ] ) as $key ) {
					$key = (string) $key;
					if ( 'placebo' == $key || ! isset( $labels[ $key ] ) || isset( $seen[ $key ] ) )
						continue;
					$groups[ $group ][ $key ] = $labels[ $key ];
					$seen[ $key ] = true;
				}
			}

			// Items added in a later version end up as available
			foreach ( $labels as $key => $label )
				if ( ! isset( $seen[ $key ] ) )
					$groups['available'][ $key ] = $label;

			return $groups;
		}

		/** * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
		 *
		 *                              Saving
		 *
		 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

		/**
		 * Handle the settings form: save, reset section, reset all,
		 * import.
		 *
		 * @since    2.1.5
		 */
		public function save() {

			if ( ! current_user_can( 'manage_options' ) )
				wp_die( esc_html__( 'Sorry, you are not allowed to manage these settings.', 'wpmovielibrary' ), 403 );

			check_admin_referer( self::NONCE );

			$section = isset( $_POST['wpmoly_section'] ) ? absint( $_POST['wpmoly_section'] ) : 0;
			$action  = isset( $_POST['wpmoly_action'] ) ? sanitize_key( $_POST['wpmoly_action'] ) : 'save';

			$current = get_option( 'wpmoly_settings', array() );
			if ( ! is_array( $current ) )
				$current = array();

			$fields = self::get_fields();
			$errors = array();
			$notice = 'saved';

			switch ( $action ) {

				case 'reset_all':
					$settings = WPMOLY_Settings::get_defaults();
					$notice   = 'reset_all';
					break;

				case 'reset_section':
					$settings  = $current;
					$sections  = self::get_sections();
					if ( isset( $sections[ $section ]['fields'] ) )
						foreach ( $sections[ $section ]['fields'] as $field )
							if ( isset( $field['id'], $fields[ $field['id'] ] ) )
								$settings[ $field['id'] ] = WPMOLY_Settings::get_field_default( $fields[ $field['id'] ] );
					$notice = 'reset_section';
					break;

				case 'import':
					// Decoded JSON, then each value goes through sanitize_field()
					$import = isset( $_POST['wpmoly_import'] ) ? json_decode( wp_unslash( $_POST['wpmoly_import'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					if ( ! is_array( $import ) ) {
						$settings = $current;
						$errors[] = __( 'Import failed: the submitted data is not valid settings.', 'wpmovielibrary' );
						$notice   = 'error';
						break;
					}
					$settings = $current;
					foreach ( $import as $id => $value ) {
						if ( ! isset( $fields[ $id ] ) )
							continue;
						$existing = isset( $current[ $id ] ) ? $current[ $id ] : WPMOLY_Settings::get_field_default( $fields[ $id ] );
						$result   = self::sanitize_field( $fields[ $id ], $value, $existing );
						$settings[ $id ] = $result['value'];
						if ( $result['error'] )
							$errors[] = $result['error'];
					}
					$notice = 'imported';
					break;

				case 'save':
				default:
					// Each value goes through sanitize_field() below
					$posted   = isset( $_POST['wpmoly_settings'] ) && is_array( $_POST['wpmoly_settings'] ) ? wp_unslash( $_POST['wpmoly_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					$settings = $current;
					foreach ( $fields as $id => $field ) {

						$existing = isset( $current[ $id ] ) ? $current[ $id ] : WPMOLY_Settings::get_field_default( $field );

						if ( ! array_key_exists( $id, $posted ) ) {
							// An empty multiple select is not submitted at all
							if ( 'select' == $field['type'] && ! empty( $field['multi'] ) )
								$settings[ $id ] = array();
							continue;
						}

						$result = self::sanitize_field( $field, $posted[ $id ], $existing );
						$settings[ $id ] = $result['value'];
						if ( $result['error'] )
							$errors[] = $result['error'];
					}
					break;
			}

			WPMOLY_Settings::update_settings( $settings );

			/**
			 * Fires after the settings were saved.
			 *
			 * @since    2.1.5
			 *
			 * @param    array    $settings New settings
			 * @param    array    $current Previous settings
			 */
			do_action( 'wpmoly_settings_saved', $settings, $current );

			if ( ! empty( $errors ) )
				set_transient( 'wpmoly_settings_errors_' . get_current_user_id(), $errors, 60 );

			$url = add_query_arg(
				array(
					'page'            => self::PAGE,
					'section'         => $section,
					'wpmoly-settings' => $notice,
				),
				admin_url( 'admin.php' )
			);

			wp_safe_redirect( $url );
			exit;
		}

		/**
		 * Download the settings as a JSON file.
		 *
		 * @since    2.1.5
		 */
		public function export() {

			if ( ! current_user_can( 'manage_options' ) )
				wp_die( esc_html__( 'Sorry, you are not allowed to manage these settings.', 'wpmovielibrary' ), 403 );

			check_admin_referer( self::NONCE );

			$settings = get_option( 'wpmoly_settings', array() );

			nocache_headers();
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="wpmovielibrary-settings-' . gmdate( 'Y-m-d' ) . '.json"' );

			echo wp_json_encode( $settings );
			exit;
		}

		/**
		 * Return every value field with resolved options, keyed by ID.
		 *
		 * @since    2.1.5
		 *
		 * @return   array
		 */
		private static function get_fields() {

			$fields = array();
			foreach ( self::get_sections() as $section ) {
				if ( empty( $section['fields'] ) || ! is_array( $section['fields'] ) )
					continue;
				foreach ( $section['fields'] as $field )
					if ( ! empty( $field['id'] ) && ! empty( $field['type'] ) && ! in_array( $field['type'], self::$no_value ) )
						$fields[ $field['id'] ] = $field;
			}

			return $fields;
		}

		/**
		 * Sanitize and validate a submitted field value.
		 *
		 * @since    2.1.5
		 *
		 * @param    array    $field Field definition
		 * @param    mixed    $value Submitted value
		 * @param    mixed    $existing Current value
		 *
		 * @return   array    'value' and 'error' (false or message)
		 */
		private static function sanitize_field( $field, $value, $existing ) {

			$error   = false;
			$options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
			$title   = isset( $field['title'] ) ? $field['title'] : $field['id'];

			switch ( $field['type'] ) {

				case 'switch':
					$value = ( '1' === (string) ( is_scalar( $value ) ? $value : '' ) ) ? '1' : '0';
					break;

				case 'button_set':
					$value = is_scalar( $value ) ? (string) $value : '';
					if ( ! isset( $options[ $value ] ) )
						$value = $existing;
					break;

				case 'slider':
					$min   = isset( $field['min'] ) ? intval( $field['min'] ) : 0;
					$max   = isset( $field['max'] ) ? intval( $field['max'] ) : 100;
					$value = (string) min( $max, max( $min, intval( $value ) ) );
					break;

				case 'select':
					if ( ! empty( $field['multi'] ) ) {
						$clean = array();
						foreach ( (array) $value as $item )
							if ( is_scalar( $item ) && isset( $options[ (string) $item ] ) && ! in_array( (string) $item, $clean, true ) )
								$clean[] = (string) $item;
						$value = $clean;
					} else {
						$value = is_scalar( $value ) ? (string) $value : '';
						if ( '' !== $value && ! self::select_has_option( $options, $value ) )
							$value = $existing;
					}
					break;

				case 'sorter':
					$groups = self::normalize_sorter( $field, $value );
					$value  = array();
					foreach ( $groups as $group => $items )
						$value[ $group ] = array( 'placebo' => 'placebo' ) + $items;
					break;

				case 'text':
				default:
					$value = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
					break;
			}

			// Validation rules inherited from the ReduxFramework config
			if ( ! empty( $field['validate'] ) && '' !== $value ) {
				switch ( $field['validate'] ) {
					case 'numeric':
						if ( ! is_numeric( $value ) ) {
							/* translators: %s: setting field title */
							$error = sprintf( __( '%s: you must provide a numerical value.', 'wpmovielibrary' ), $title );
							$value = $existing;
						}
						break;
					case 'no_special_chars':
						if ( ! preg_match( '/^[a-zA-Z0-9_-]*$/', $value ) ) {
							/* translators: %s: setting field title */
							$error = sprintf( __( '%s: you must not enter special characters.', 'wpmovielibrary' ), $title );
							$value = $existing;
						}
						break;
					case 'no_html':
						$value = wp_strip_all_tags( $value );
						break;
				}
			}

			// Only public callbacks; private ones were never callable by
			// ReduxFramework either.
			if ( ! $error && ! empty( $field['validate_callback'] ) && is_callable( $field['validate_callback'] ) ) {
				$result = call_user_func( $field['validate_callback'], $field, $value, $existing );
				if ( is_array( $result ) ) {
					if ( array_key_exists( 'value', $result ) )
						$value = $result['value'];
					if ( ! empty( $result['error'] ) && is_string( $result['error'] ) )
						$error = $result['error'];
				}
			}

			return array( 'value' => $value, 'error' => $error );
		}

		/**
		 * Check that a value exists in a (possibly grouped) options list.
		 *
		 * @since    2.1.5
		 *
		 * @param    array     $options Options
		 * @param    string    $value Value
		 *
		 * @return   boolean
		 */
		private static function select_has_option( $options, $value ) {

			foreach ( $options as $key => $label ) {
				if ( is_array( $label ) && isset( $label[ $value ] ) )
					return true;
				if ( (string) $key === $value )
					return true;
			}

			return false;
		}

		/**
		 * Get notices to display after a redirection.
		 *
		 * @since    2.1.5
		 *
		 * @return   array    type => message
		 */
		private static function get_notices() {

			$notices = array();
			// Display only: which notice to show after a redirection
			$status  = isset( $_GET['wpmoly-settings'] ) ? sanitize_key( $_GET['wpmoly-settings'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			$messages = array(
				'saved'         => __( 'Settings saved.', 'wpmovielibrary' ),
				'reset_section' => __( 'Section defaults restored.', 'wpmovielibrary' ),
				'reset_all'     => __( 'All default settings restored.', 'wpmovielibrary' ),
				'imported'      => __( 'Settings imported.', 'wpmovielibrary' ),
			);
			if ( isset( $messages[ $status ] ) )
				$notices[] = array( 'type' => 'success', 'message' => $messages[ $status ] );

			$key    = 'wpmoly_settings_errors_' . get_current_user_id();
			$errors = get_transient( $key );
			if ( is_array( $errors ) ) {
				foreach ( $errors as $error )
					$notices[] = array( 'type' => 'error', 'message' => $error );
				delete_transient( $key );
			}

			return $notices;
		}
	}

endif;
