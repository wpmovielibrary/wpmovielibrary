<?php
/**
 * Lists the translatable strings of the admin templates in a PHP file that
 * `wp i18n make-pot` (and translate.wordpress.org) can read.
 *
 * The templates' `{{ }}`, `{!! !!}` and `@php` code is inline HTML to the PHP
 * tokenizer, so make-pot does not see their strings. This script compiles each
 * template with the plugin's engine, finds the gettext calls with literal
 * arguments and writes them to `admin/includes/template-strings.php`, with
 * their translators comments. Run it after changing a template string:
 *
 *     php bin/template-strings.php
 *
 * Development tool, not part of the release package.
 *
 * @package WPMovieLibrary
 * @since 3.0.0
 */

if ( ! defined( 'ABSPATH' ) && 'cli' !== PHP_SAPI ) {
	exit;
}

defined( 'ABSPATH' ) || define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/includes/support/class-template.php';

$wpmovielibrary_root      = dirname( __DIR__ );
$wpmovielibrary_functions = [
	// Function => [ literal argument positions, number argument position ].
	'__'         => [ [ 0, 1 ], null ],
	'_e'         => [ [ 0, 1 ], null ],
	'esc_html__' => [ [ 0, 1 ], null ],
	'esc_html_e' => [ [ 0, 1 ], null ],
	'esc_attr__' => [ [ 0, 1 ], null ],
	'esc_attr_e' => [ [ 0, 1 ], null ],
	'_x'         => [ [ 0, 1, 2 ], null ],
	'_ex'        => [ [ 0, 1, 2 ], null ],
	'esc_html_x' => [ [ 0, 1, 2 ], null ],
	'esc_attr_x' => [ [ 0, 1, 2 ], null ],
	'_n'         => [ [ 0, 1, 3 ], 2 ],
	'_nx'        => [ [ 0, 1, 3, 4 ], 2 ],
	'_n_noop'    => [ [ 0, 1, 2 ], null ],
	'_nx_noop'   => [ [ 0, 1, 2, 3 ], null ],
];

$wpmovielibrary_engine = ( new ReflectionClass( WPMovieLibrary\Support\Template::class ) )->newInstanceWithoutConstructor();
$wpmovielibrary_apply  = new ReflectionMethod( $wpmovielibrary_engine, 'apply_directives' );
$wpmovielibrary_apply->setAccessible( true );

$wpmovielibrary_files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $wpmovielibrary_root . '/admin/templates', FilesystemIterator::SKIP_DOTS ) );
$wpmovielibrary_paths = [];
foreach ( $wpmovielibrary_files as $wpmovielibrary_file ) {
	if ( 'php' === $wpmovielibrary_file->getExtension() && 'index.php' !== $wpmovielibrary_file->getFilename() ) {
		$wpmovielibrary_paths[] = $wpmovielibrary_file->getPathname();
	}
}
sort( $wpmovielibrary_paths );

$wpmovielibrary_calls = [];
$wpmovielibrary_seen  = [];
foreach ( $wpmovielibrary_paths as $wpmovielibrary_path ) {
	$wpmovielibrary_relative = substr( $wpmovielibrary_path, strlen( $wpmovielibrary_root ) + 1 );
	$wpmovielibrary_tokens   = token_get_all( $wpmovielibrary_apply->invoke( $wpmovielibrary_engine, file_get_contents( $wpmovielibrary_path ) ) );
	$wpmovielibrary_comment  = null;
	$wpmovielibrary_count    = count( $wpmovielibrary_tokens );

	for ( $i = 0; $i < $wpmovielibrary_count; $i++ ) {
		$wpmovielibrary_token = $wpmovielibrary_tokens[ $i ];
		if ( is_array( $wpmovielibrary_token ) && in_array( $wpmovielibrary_token[0], [ T_COMMENT, T_DOC_COMMENT ], true ) ) {
			if ( false !== stripos( $wpmovielibrary_token[1], 'translators:' ) ) {
				$wpmovielibrary_comment = trim( $wpmovielibrary_token[1] );
			}
			continue;
		}
		if ( ! is_array( $wpmovielibrary_token ) || T_STRING !== $wpmovielibrary_token[0] || ! isset( $wpmovielibrary_functions[ $wpmovielibrary_token[1] ] ) ) {
			// A translators comment applies to the next gettext call of the same statement.
			if ( ';' === $wpmovielibrary_token ) {
				$wpmovielibrary_comment = null;
			}
			continue;
		}

		// Collect the arguments: each one is a single literal or anything else.
		$wpmovielibrary_name  = $wpmovielibrary_token[1];
		$wpmovielibrary_args  = [];
		$wpmovielibrary_depth = 0;
		$wpmovielibrary_arg   = [];
		for ( $j = $i + 1; $j < $wpmovielibrary_count; $j++ ) {
			$t = $wpmovielibrary_tokens[ $j ];
			if ( is_array( $t ) && in_array( $t[0], [ T_WHITESPACE, T_COMMENT ], true ) ) {
				continue;
			}
			$v = is_array( $t ) ? $t[1] : $t;
			if ( 0 === $wpmovielibrary_depth && '(' !== $v ) {
				break;
			}
			if ( in_array( $v, [ '(', '[', '{' ], true ) ) {
				if ( 1 <= $wpmovielibrary_depth++ ) {
					$wpmovielibrary_arg[] = $t;
				}
				continue;
			}
			if ( in_array( $v, [ ')', ']', '}' ], true ) ) {
				if ( 0 === --$wpmovielibrary_depth ) {
					$wpmovielibrary_args[] = $wpmovielibrary_arg;
					break;
				}
				$wpmovielibrary_arg[] = $t;
				continue;
			}
			if ( ',' === $v && 1 === $wpmovielibrary_depth ) {
				$wpmovielibrary_args[] = $wpmovielibrary_arg;
				$wpmovielibrary_arg    = [];
				continue;
			}
			$wpmovielibrary_arg[] = $t;
		}

		[ $wpmovielibrary_literals, $wpmovielibrary_number ] = $wpmovielibrary_functions[ $wpmovielibrary_name ];
		$wpmovielibrary_out = [];
		foreach ( $wpmovielibrary_args as $k => $wpmovielibrary_arg ) {
			if ( $k === $wpmovielibrary_number ) {
				$wpmovielibrary_out[] = '0';
				continue;
			}
			$literal = 1 === count( $wpmovielibrary_arg ) && is_array( $wpmovielibrary_arg[0] ) && T_CONSTANT_ENCAPSED_STRING === $wpmovielibrary_arg[0][0];
			if ( ! in_array( $k, $wpmovielibrary_literals, true ) || ! $literal ) {
				$wpmovielibrary_out = null;
				break;
			}
			$wpmovielibrary_out[] = $wpmovielibrary_arg[0][1];
		}
		if ( ! $wpmovielibrary_out || "'wpmovielibrary'" !== end( $wpmovielibrary_out ) ) {
			fwrite( STDERR, "Skipped a {$wpmovielibrary_name}() call without literal arguments in {$wpmovielibrary_relative}\n" );
			continue;
		}

		$wpmovielibrary_call = $wpmovielibrary_name . '( ' . implode( ', ', $wpmovielibrary_out ) . ' );';
		$wpmovielibrary_key  = $wpmovielibrary_call . $wpmovielibrary_comment;
		if ( ! isset( $wpmovielibrary_seen[ $wpmovielibrary_key ] ) ) {
			$wpmovielibrary_seen[ $wpmovielibrary_key ] = true;
			$wpmovielibrary_calls[ $wpmovielibrary_relative ][] = ( $wpmovielibrary_comment ? $wpmovielibrary_comment . "\n" : '' ) . $wpmovielibrary_call;
		}
		$wpmovielibrary_comment = null;
	}
}

$wpmovielibrary_output = "<?php\n/**\n * Translatable strings of the admin templates, for `wp i18n make-pot`.\n *\n * Generated by `php bin/template-strings.php`: do not edit. Never loaded.\n *\n * @package WPMovieLibrary\n * @since 3.0.0\n */\n\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n\nreturn;\n";
foreach ( $wpmovielibrary_calls as $wpmovielibrary_relative => $wpmovielibrary_list ) {
	$wpmovielibrary_output .= "\n// " . $wpmovielibrary_relative . "\n" . implode( "\n", $wpmovielibrary_list ) . "\n";
}
file_put_contents( $wpmovielibrary_root . '/admin/includes/template-strings.php', $wpmovielibrary_output );
echo count( $wpmovielibrary_seen ), " strings from ", count( $wpmovielibrary_calls ), " templates\n";
