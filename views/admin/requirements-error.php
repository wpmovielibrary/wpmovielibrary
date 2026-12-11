<?php defined( 'ABSPATH' ) || exit; ?>
<div class="error">
	<p><?php esc_html_e( 'WPMovieLibrary error: your environment does not meet all of the system requirements listed below.', 'wpmovielibrary' ); ?></p>

	<ul class="ul-disc">
		<li>
			<strong>PHP <?php echo esc_html( WPMOLY_REQUIRED_PHP_VERSION ); ?>+</strong>
			<em><?php /* translators: %s: current PHP version */ printf( esc_html__( '(You\'re running version %s)', 'wpmovielibrary' ), esc_html( PHP_VERSION ) ); ?></em>
		</li>
		<li>
			<strong>WordPress <?php echo esc_html( WPMOLY_REQUIRED_WP_VERSION ); ?>+</strong>
			<em><?php /* translators: %s: current WordPress version */ printf( esc_html__( '(You\'re running version %s)', 'wpmovielibrary' ), esc_html( $wp_version ) ); ?></em>
		</li>
	</ul>

	<p><?php echo wp_kses_post( __( 'If you need to upgrade your version of PHP you can ask your hosting company for assistance, and if you need help upgrading WordPress you can refer to <a href="https://codex.wordpress.org/Upgrading_WordPress">the Codex</a>.', 'wpmovielibrary' ) ); ?></p>
</div>