<?php
/**
 * Define the permalink settings class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Admin;

use WPMovieLibrary\Settings as SettingsManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add the plugin's URL bases to Settings → Permalinks.
 *
 * Single-action class: invoked by Backstage when the core Permalinks screen
 * loads. Saves the submitted bases before core handles the form (core then
 * redirects, and flushes the rewrite rules on the next load, with the new
 * bases registered), and adds a section with one field per base.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Permalinks {

	/**
	 * Form field name.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var string
	 */
	private const FIELD = 'wpmovielibrary_permalinks';

	/**
	 * Save the submitted bases and add the settings section.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function __invoke() {

		$settings = SettingsManager::get_instance();

		if ( isset( $_POST[ self::FIELD ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- save() checks the core nonce.
			$this->save( $settings );
		} else {
			$this->notice();
		}

		add_settings_section(
			'wpmovielibrary-permalinks',
			__( 'Movie library', 'wpmovielibrary' ),
			static function () {
				echo '<p>' . esc_html__( 'Bases of the movie, actor, genre, collection, director, production company, production country and spoken language URLs. Movie details (media, format, language, subtitles) are served under the movie base.', 'wpmovielibrary' ) . '</p>';
			},
			'permalink'
		);

		foreach ( $this->labels() as $name => $label ) {
			$id    = 'wpmovielibrary-permalink-' . $name;
			$value = (string) $settings->get( "permalinks.{$name}" );

			add_settings_field(
				$id,
				$label,
				static function () use ( $id, $name, $value, $settings ) {
					printf(
						'<input type="text" id="%1$s" name="%2$s[%3$s]" value="%4$s" placeholder="%5$s" class="regular-text code">',
						esc_attr( $id ),
						esc_attr( self::FIELD ),
						esc_attr( $name ),
						esc_attr( $value ),
						esc_attr( (string) $settings->default( "permalinks.{$name}" ) )
					);
				},
				'permalink',
				'wpmovielibrary-permalinks',
				[ 'label_for' => $id ]
			);
		}
	}

	/**
	 * Labels of the permalink settings, by setting name.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return array
	 */
	private function labels() : array {

		return [
			'movie'              => __( 'Movie base', 'wpmovielibrary' ),
			'actor'              => __( 'Actor base', 'wpmovielibrary' ),
			'genre'              => __( 'Genre base', 'wpmovielibrary' ),
			'collection'         => __( 'Collection base', 'wpmovielibrary' ),
			'director'           => __( 'Director base', 'wpmovielibrary' ),
			'production_company' => __( 'Production company base', 'wpmovielibrary' ),
			'production_country' => __( 'Production country base', 'wpmovielibrary' ),
			'spoken_language'    => __( 'Spoken language base', 'wpmovielibrary' ),
		];
	}

	/**
	 * Store the submitted bases.
	 *
	 * Runs on the core form submission, with the core nonce and capability.
	 * An empty base falls back to its default.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param SettingsManager $settings Settings instance.
	 */
	private function save( SettingsManager $settings ) {

		if ( ! isset( $_POST[ self::FIELD ] ) || ! is_array( $_POST[ self::FIELD ] ) ) {
			return;
		}

		check_admin_referer( 'update-permalink' );

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$raw    = wp_unslash( $_POST[ self::FIELD ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per setting by Settings::update().
		$values = [];
		foreach ( array_keys( $this->labels() ) as $name ) {
			if ( isset( $raw[ $name ] ) && is_scalar( $raw[ $name ] ) ) {
				$values[ "permalinks.{$name}" ] = $raw[ $name ];
			}
		}

		$before = [];
		foreach ( array_keys( $values ) as $key ) {
			$before[ $key ] = (string) $settings->get( $key );
		}

		$settings->update( $values );

		// Two bases alike: one of the archives would never be reached.
		// Nothing is changed then, and the next page load says why.
		$bases = [];
		foreach ( array_keys( $this->labels() ) as $name ) {
			$bases[ $name ] = (string) $settings->get( "permalinks.{$name}" );
		}
		if ( count( array_unique( $bases ) ) < count( $bases ) ) {
			$settings->update( $before );
			set_transient( self::FIELD . '_duplicate_' . get_current_user_id(), array_keys( array_diff_key( $bases, array_unique( $bases ) ) ), MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Say why the bases were not changed, after a submission holding the
	 * same base twice.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function notice() {

		$key        = self::FIELD . '_duplicate_' . get_current_user_id();
		$duplicates = get_transient( $key );
		if ( ! is_array( $duplicates ) ) {
			return;
		}
		delete_transient( $key );

		add_action( 'admin_notices', static function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'The movie library bases were not changed: each base must be different from the others.', 'wpmovielibrary' )
			);
		} );
	}
}
