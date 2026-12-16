<?php
/**
 * WPMovieLibrary Import Class extension.
 * 
 * Import Movies
 *
 * @package   WPMovieLibrary
 * @author    Charlie MERLAND <charlie@caercam.org>
 * @license   GPL-3.0
 * @link      https://www.caercam.org/
 * @copyright 2016 CaerCam.org
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPMOLY_Import' ) ) :

	class WPMOLY_Import extends WPMOLY_Module {

		/**
		 * Constructor
		 *
		 * @since    1.0
		 */
		public function __construct() {

			if ( ! is_admin() )
				return false;

			$this->register_hook_callbacks();
		}

		/**
		 * Register callbacks for actions and filters
		 * 
		 * @since    1.0
		 */
		public function register_hook_callbacks() {

			add_action( 'admin_init', array( $this, 'init' ) );

			add_filter( 'set-screen-option', __CLASS__ . '::import_movie_list_set_option', 10, 3 );

			add_action( 'wp_ajax_wpmoly_delete_movies', __CLASS__ . '::delete_movies_callback' );
			add_action( 'wp_ajax_wpmoly_import_movies', __CLASS__ . '::import_movies_callback' );
			add_action( 'wp_ajax_wpmoly_imported_movies', __CLASS__ . '::imported_movies_callback' );
		}

		/** * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
		 *
		 *                          Callbacks
		 * 
		 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

		/**
		 * Delete movie
		 * 
		 * Remove imported movies draft and attachment from database
		 *
		 * @since    1.0
		 */
		public static function delete_movies_callback() {

			wpmoly_check_ajax_referer( 'delete-movies' );
			wpmoly_ajax_check_capability( 'publish_posts' );

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked above; delete_movie() casts each ID
			$movies = ( isset( $_GET['movies'] ) && is_array( $_GET['movies'] ) ? wp_unslash( $_GET['movies'] ) : null );

			$response = self::delete_movies( $movies );
			wpmoly_ajax_response( $response, array(), wpmoly_create_nonce( 'delete-movies' ) );
		}

		/**
		 * Callback for Imported Movies WPMOLY_Import_Table AJAX navigation.
		 * 
		 * Checks the AJAX nonce, create a new instance of WPMOLY_Import_Table
		 * and calls the AJAX handling method to echo the requested rows.
		 *
		 * @since    1.0
		 */
		public static function imported_movies_callback() {

			wpmoly_check_ajax_referer( 'imported-movies' );
			wpmoly_ajax_check_capability( 'publish_posts' );

			$wp_list_table = new WPMOLY_Import_Table();
			$wp_list_table->ajax_response();
		}

		/**
		 * Callback for WPMOLY_Import movie import method.
		 * 
		 * Checks the AJAX nonce and calls import_movies() to
		 * create import drafts of all movies passed through the list.
		 *
		 * @since    1.0
		 */
		public static function import_movies_callback() {

			wpmoly_check_ajax_referer( 'import-movies-list' );
			wpmoly_ajax_check_capability( 'publish_posts' );

			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked above; escaped as text, slashed on purpose, wp_insert_post() unslashes titles
			$movies = ( isset( $_POST['movies'] ) && is_string( $_POST['movies'] ) && '' != $_POST['movies'] ? esc_textarea( $_POST['movies'] ) : null );

			$response = self::import_movies( $movies );
			wpmoly_ajax_response( $response, array(), wpmoly_create_nonce( 'import-movies-list' ) );
		}

		/** * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
		 *
		 *                     List Table display
		 * 
		 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

		/**
		 * Display a custom WP_List_Table of imported movies
		 *
		 * @since    1.0
		 */
		public static function display_import_movie_list() {

			$list = new WPMOLY_Import_Table();
			$list->prepare_items();
	?>
				<form method="post">
					<input type="hidden" name="page" value="import" />

<?php
			$list->search_box('search', 'search_id'); 
			$list->display();

?>
				</form>
<?php
		}

		/**
		 * Delete movies
		 * 
		 * @since    1.0
		 * 
		 * @param    array    $movies Array of movies Post IDs to delete
		 * 
		 * @return   array|WP_Error    Array of delete movie IDs if successfull, WP_Error instance if anything failed
		 */
		public static function delete_movies( $movies ) {

			$errors = new WP_Error();
			$response = array();

			if ( is_null( $movies ) || ! is_array( $movies ) ) {
				$errors->add( 'invalid', __( 'Invalid movie list submitted.', 'wpmovielibrary' ) );
				return $errors;
			}

			$response = wpmoly_ajax_filter( array( __CLASS__, 'delete_movie' ), array( $movies ), $loop = true );

			WPMOLY_Cache::clean_transient( 'clean', $force = true );

			return $response;
		}

		/**
		 * Delete imported movie
		 * 
		 * Delete the specified movie from the list of movie set for further
		 * import. Automatically delete attached images such as featured
		 * image if any is found.
		 *
		 * @since    1.0
		 * 
		 * @param    int    $post_id Movie's post ID.
		 * 
		 * @return   int|WP_Error    Movie Post ID if deleted, WP_Error if Post or Attachment delete failed
		 */
		public static function delete_movie( $post_id ) {

			$post_id = absint( $post_id );
			if ( ! wpmoly_current_user_can_movie( $post_id, 'delete_post' ) )
				/* translators: %s: post ID */
				return new WP_Error( 'forbidden', sprintf( __( 'You are not allowed to delete Post #%s', 'wpmovielibrary' ), $post_id ) );

			if ( false === wp_delete_post( $post_id, $force_delete = true ) )
				/* translators: %s: post ID */
				return new WP_Error( 'error', sprintf( __( 'An error occured trying to delete Post #%s', 'wpmovielibrary' ), $post_id ) );

			$thumb_id = get_post_thumbnail_id( $post_id );
			if ( '' != $thumb_id )
				if ( false === wp_delete_attachment( $thumb_id ) )
					/* translators: %s: attachment ID */
					return new WP_Error( 'error', sprintf( __( 'An error occured trying to delete Attachment #%s', 'wpmovielibrary' ), $thumb_id ) );

			return $post_id;
		}

		/**
		 * Process the submitted movie list
		 * 
		 * This method can be used through an AJAX callback; in this case
		 * the nonce check is already done in callback so we only check
		 * for nonce we're not doing AJAX. List is exploded by comma and
		 * fed to import_movie() to create import drafts.
		 * 
		 * If AJAX, the function echo a status message and simply dies.
		 * If no AJAX, ir returns false on failure, and a status message
		 * on success.
		 *
		 * @since    1.0
		 * 
		 * @param    string    $movies Array of movie titles to import
		 * 
		 * @return   mixed
		 */
		private static function import_movies( $movies ) {

			$errors = new WP_Error();
			$response = array();

			$movies = explode( ',', $movies );
			$movies = array_map( __CLASS__ . '::prepare_movie_import', $movies );

			if ( is_null( $movies ) || ! is_array( $movies ) ) {
				$errors->add( 'invalid', __( 'Invalid movie list submitted.', 'wpmovielibrary' ) );
				return $errors;
			}

			$response = wpmoly_ajax_filter( array( __CLASS__, 'import_movie' ), array( $movies ), $loop = true );

			WPMOLY_Cache::clean_transient( 'clean', $force = true );

			return $response;
		}

		/**
		 * Save a temporary movie for submitted title.
		 * 
		 * This is used to save movies submitted from a list before any
		 * alteration is made by user. Posts will be kept as 'import-draft'
		 * for 24 hours and then destroyed on the next plugin init.
		 *
		 * @since    1.0
		 * 
		 * @param    string    $title Movie title.
		 * 
		 * @return   int       Newly created post ID if everything worked, 0 if no post created.
		 */
		public static function import_movie( $movie ) {

			$post_author   = get_current_user_id();
			$post_content  = '';
			$post_excerpt  = '';
			$post_title    = $movie['movietitle'];

			// Same lookup as the deprecated get_page_by_title( $post_title, OBJECT, 'movie' ).
			$page_query = new WP_Query( array(
				'title'                  => $post_title,
				'post_type'              => 'movie',
				'post_status'            => get_post_stati(),
				'posts_per_page'         => 1,
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
				'orderby'                => 'post_date ID',
				'order'                  => 'ASC',
			) );
			$page = empty( $page_query->posts ) ? null : get_post( $page_query->posts[0] );

			if ( ! is_null( $page ) ) {
				$message = sprintf( '%s − <span class="edit"><a href="%s">%s</a> |</span> <span class="view"><a href="%s">%s</a></span>',
					/* translators: %s: movie title */
					sprintf( esc_html__( 'Movie "%s" already imported.', 'wpmovielibrary' ), "<em>" . esc_html( get_the_title( $page->ID ) ) . "</em>" ),
					esc_url( get_edit_post_link( $page->ID ) ),
					esc_html__( 'Edit', 'wpmovielibrary' ),
					esc_url( get_permalink( $page->ID ) ),
					esc_html__( 'View', 'wpmovielibrary' )
				);
				return new WP_Error( 'existing_movie', $message );
			}

			$posts = array(
				'ID'             => '',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'post_author'    => $post_author,
				'post_content'   => $post_content,
				'post_excerpt'   => $post_excerpt,
				'post_name'      => sanitize_title( $post_title ),
				'post_status'    => 'import-draft',
				'post_title'     => $post_title,
				'post_type'      => 'movie'
			);

			$import = wp_insert_post( $posts );

			return $import;
		}

		/**
		 * Set the default values for imported movies list
		 *
		 * @since    1.0
		 * 
		 * @param    string    $title    Movie title
		 * 
		 * @return   array     Default movie values
		 */
		private static function prepare_movie_import( $title ) {

			$title = str_replace( "\&#039;", "'", $title );

			$movie = array(
				'ID'         => 0,
				'poster'     => '--',
				'movietitle' => trim( $title ),
				'director'   => '--',
				'tmdb_id'    => '--'
			);

			return $movie;
		}

		/**
		 * Get previously imported movies.
		 * 
		 * Fetch all posts with 'import-draft' status and 'movie' post type
		 *
		 * @since    1.0
		 * 
		 * @return   array    Default movie values
		 */
		public static function get_imported_movies() {

			$columns = array();

			$args = array(
				'posts_per_page' => -1,
				'post_type'   => 'movie',
				'post_status' => 'import-draft'
			);

			$query = new WP_Query( $args );

			if ( $query->have_posts() ) {
				while ( $query->have_posts() ) {
					$query->the_post();
					if ( 'import-draft' == get_post_status() ) {
						$columns[ get_the_ID() ] = array(
							'ID'         => get_the_ID(),
							'poster'     => get_post_meta( get_the_ID(), '_wp_attached_file', true ),
							'movietitle' => get_the_title(),
							'director'   => get_post_meta( get_the_ID(), '_wpmoly_tmdb_director', true ),
							'tmdb_id'    => get_post_meta( get_the_ID(), '_wpmoly_tmdb_id', true )
						);
					}
				}
				wp_reset_postdata();
			}

			return $columns;
		}

		/**
		 * Add a Screen Option panel on Movie Import Page.
		 *
		 * @since    1.0
		 */
		public static function import_movie_list_add_options() {

			$option = 'per_page';
			$args = array(
				'label'   => __( 'Import Drafts', 'wpmovielibrary' ),
				'default' => 30,
				'option'  => 'drafts_per_page'
			);

			add_screen_option( $option, $args );
		}

		/**
		 * Save newly set Movie Drafts number in Movie Import Page.
		 *
		 * @since    1.0
		 */
		public static function import_movie_list_set_option( $status, $option, $value ) {

			if ( 'drafts_per_page' != $option )
				return $status;

			return absint( $value );
		}

		/**
		 * Render movie import page
		 *
		 * @since    1.0
		 */
		public static function import_page() {

			$errors = new WP_Error();
			$imported = array();

			$_section = '';

			$movies = (array) wp_count_posts( 'movie' );
			$_imported = $movies['import-draft'];
			$_queued = $movies['import-queued'];

			// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked below; metadata is filtered by save_movie()
			if ( isset( $_POST['wpmoly_save_imported'] ) && '' != $_POST['wpmoly_save_imported'] && isset( $_POST['wpmoly_imported_ids'] ) && '' != $_POST['wpmoly_imported_ids'] && isset( $_POST['movies'] ) && is_array( $_POST['movies'] ) ) {

				wpmoly_check_admin_referer( 'save-imported-movies' );

				$post_ids = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['wpmoly_imported_ids'] ) ) ) );
				$movies   = wp_unslash( $_POST['movies'] );
				// phpcs:enable

				foreach ( $movies as $movie ) {
					if ( ! is_array( $movie ) || ! isset( $movie['tmdb_id'], $movie['post_id'] ) )
						continue;
					if ( 0 != $movie['tmdb_id'] && in_array( absint( $movie['post_id'] ), $post_ids, true ) ) {
						$update = WPMOLY_Edit_Movies::save_movie( absint( $movie['post_id'] ), $post = null, $queue = false, $movie );
						if ( is_wp_error( $update ) )
							$errors->add( $update->get_error_code(), $update->get_error_message() );
						else
							$imported[] = $update;
					}
				}

				if ( ! empty( $errors->errors ) ) {
					$_errors = array();
					foreach ( $errors->errors as $error ) {
						if ( is_array( $error ) ) {
							foreach ( $error as $e ) {
								$_errors[] = '<li>' . $e . '</li>';
							}
						}
						else {
							$_errors[] = '<li>' . $error . '</li>';
						}
					}
					/* translators: %s: list of errors (<li> items) */
					WPMOLY_Utils::admin_notice( sprintf( __( 'The following errors occured: <ul>%s</ul>', 'wpmovielibrary' ), implode( '', $_errors ) ), 'error' );
				}

				if ( ! empty( $imported ) )
					/* translators: %d: number of imported movies */
					WPMOLY_Utils::admin_notice( sprintf( _n( '%d movie imported successfully!', '%d movies imported successfully!', count( $imported ), 'wpmovielibrary' ), count( $imported ) ), 'updated' );
			}

			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only
			if ( isset( $_GET['wpmoly_section'] ) && in_array( $_GET['wpmoly_section'], array( 'wpmoly_import', 'wpmoly_import_queue', 'wpmoly_imported' ), true ) )
				$_section = sanitize_key( $_GET['wpmoly_section'] );
			// phpcs:enable

			$attributes = array(
				'_section' => $_section,
				'_queued' => $_queued,
				'_imported' => $_imported
			);

			echo self::render_admin_template( '/import/import.php', $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the template escapes its output
		}

		/**
		 * Prepares sites to use the plugin during single or network-wide activation
		 *
		 * @since    1.0
		 *
		 * @param    bool    $network_wide
		 */
		public function activate( $network_wide ) {}

		/**
		 * Rolls back activation procedures when de-activating the plugin
		 *
		 * @since    1.0
		 */
		public function deactivate() {}

		/**
		 * Initializes variables
		 *
		 * @since    1.0
		 */
		public function init() {}

	}

endif;