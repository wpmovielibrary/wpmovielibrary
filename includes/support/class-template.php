<?php
/**
 * Define the template engine class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Support;

/**
 * Template engine class inspired by Blade.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Template {

	/**
	 * Template directory.
	 *
	 * @since 3.0.0
	 * 
	 * @access private
	 *
	 * @var string
	 */
	private string $template_dir;

	/**
	 * Cache directory for compiled templates.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var string
	 */
	private string $cache_dir;

	/**
	 * Whether to enable caching of compiled templates.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var bool
	 */
	private bool $cache;

	/**
	 * Collected Sections during the execution of a child template.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var array
	 */
	private array $sections = [];

	/**
	 * Section currently being captured.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var string|null
	 */
	private ?string $current_section = null;

	/**
	 * Layout declared via @extends.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var string|null
	 */
	private ?string $layout = null;

	/**
	 * Memoized mtime of the most recently modified `*.php` in the
	 * template directory tree, used to invalidate cached templates
	 * when any partial or layout changes. Computed on first use and
	 * reused for the lifetime of this Template instance.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var int|null
	 */
	private ?int $latest_template_mtime = null;

	/**
	 * Constructor.
	 *
	 * Compiled templates are always written to disk and included, never
	 * evaluated. With `$cache` off (development) they are compiled again on
	 * every render; on, only when a template is newer than its compiled
	 * file. `$cache_dir` should be versioned (a plugin update must not reuse
	 * files compiled from older templates): its sibling folders are removed
	 * when it is created. When it cannot be written, the system temporary
	 * directory is used.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $template_dir Directory where templates are located.
	 * @param string $cache_dir    Directory where compiled templates are stored.
	 * @param bool   $cache        Reuse compiled templates while they are fresh.
	 *
	 * @throws \RuntimeException When no directory can hold compiled templates.
	 */
	public function __construct( string $template_dir, string $cache_dir, bool $cache = true ) {

		$this->template_dir = rtrim( $template_dir, '/' );
		$this->cache        = $cache;

		$cache_dir = rtrim( $cache_dir, '/' );
		if ( ! $this->prepare_cache_dir( $cache_dir ) ) {
			$cache_dir = untrailingslashit( get_temp_dir() ) . '/wpmovielibrary-' . md5( $cache_dir );
			if ( ! $this->prepare_cache_dir( $cache_dir ) ) {
				throw new \RuntimeException( 'Template: no writable directory for compiled templates.' );
			}
		}

		$this->cache_dir = $cache_dir;
	}

	/**
	 * Create the compiled templates directory if needed, closed to the web.
	 *
	 * A new directory replaces its siblings: compiled files of previous
	 * plugin versions.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $dir Directory.
	 *
	 * @return bool Whether the directory can be written.
	 */
	private function prepare_cache_dir( string $dir ) : bool {

		if ( is_dir( $dir ) ) {
			return wp_is_writable( $dir );
		}

		if ( ! wp_mkdir_p( $dir ) || ! wp_is_writable( $dir ) ) {
			return false;
		}

		$parent = dirname( $dir );
		foreach ( [ $dir, $parent ] as $folder ) {
			// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- own cache files
			file_put_contents( $folder . '/index.php', "<?php\n// Silence is golden.\n" );
			file_put_contents( $folder . '/.htaccess', "Require all denied\nDeny from all\n" );
			// phpcs:enable
		}

		foreach ( (array) glob( $parent . '/*', GLOB_ONLYDIR ) as $sibling ) {
			if ( $sibling && $sibling !== $dir ) {
				$this->remove_dir( $sibling );
			}
		}

		return true;
	}

	/**
	 * Remove a directory of compiled templates.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $dir Directory.
	 */
	private function remove_dir( string $dir ) : void {

		foreach ( array_merge( (array) glob( $dir . '/*' ), [ $dir . '/.htaccess' ] ) as $file ) {
			if ( $file && is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- own cache directory
		@rmdir( $dir );
	}

	/**
	 * Compile and execute a template, returning the produced HTML.
	 * 
	 * Note: $data is passed to the template as local variables.
	 * For example, ['foo' => 'bar'] will make $foo available in the
	 * template with the value 'bar'.
	 * 
	 * @since 3.0.0
	 * 
	 * @access public
	 *
	 * @param string $name  Relative path without extension, e.g., 'admin/dashboard'
	 * @param array  $data  Variables injected into the template
	 * 
	 * @return string Rendered HTML output
	 */
	public function render( string $name, array $data = [] ) {

		// Reset state for each root render
		$this->sections        = [];
		$this->current_section = null;
		$this->layout          = null;

		$compiled = $this->compile( $name );
		$output   = $this->execute( $compiled, $data );

		// If the template declares @extends, render the layout
		if ( null !== $this->layout ) {
			$layout          = $this->layout;
			$this->layout    = null; // avoid infinite loop if layout also has @extends
			$layout_compiled = $this->compile( $layout );
			$output          = $this->execute( $layout_compiled, $data );
		}

		return $output;
	}

	/**
	 * Returns the path to the compiled file (from cache or recompiled if necessary).
	 * 
	 * @since 3.0.0
	 * 
	 * @access private
	 * 
	 * @param string $name Relative path of the template to compile, e.g., 'admin/dashboard'
	 * 
	 * @return array Path to the compiled PHP file ready for execution
	 */
	private function compile( string $name ) {

		$source_path = $this->resolve_path( $name );
		$cache_path  = $this->cache_path( $name );

		// Compare the compiled file against the latest mtime of any
		// template rather than just the source, so editing a partial or
		// layout also invalidates parent templates.
		if ( $this->cache && file_exists( $cache_path ) && $this->latest_template_mtime() <= filemtime( $cache_path ) ) {
			return [ 'path' => $cache_path ];
		}

		$compiled = "<?php defined( 'ABSPATH' ) || exit; ?>" . $this->apply_directives( (string) file_get_contents( $source_path ) );

		// Write then rename, so a concurrent request never includes a
		// half-written file.
		$temp = $cache_path . '.' . wp_generate_password( 8, false ) . '.tmp';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- own cache files
		if ( false === file_put_contents( $temp, $compiled ) || ! rename( $temp, $cache_path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
			throw new \RuntimeException( esc_html( "Template: cannot write the compiled template — {$name}" ) );
		}

		if ( function_exists( 'opcache_invalidate' ) ) {
			opcache_invalidate( $cache_path, true );
		}

		return [ 'path' => $cache_path ];
	}


	/**
	 * Return the mtime of the most recently modified `*.php` in the
	 * template directory tree. Memoized for the lifetime of this
	 * Template instance.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return int Unix timestamp, or 0 if no templates were found.
	 */
	private function latest_template_mtime() {

		if ( null !== $this->latest_template_mtime ) {
			return $this->latest_template_mtime;
		}

		$latest = 0;
		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $this->template_dir, \FilesystemIterator::SKIP_DOTS )
		);
		foreach ( $iterator as $file ) {
			if ( $file->isFile() && 'php' === $file->getExtension() ) {
				$mtime = $file->getMTime();
				if ( $mtime > $latest ) {
					$latest = $mtime;
				}
			}
		}

		return $this->latest_template_mtime = $latest;
	}

	/**
	 * Apply Blade-like directives to the template source code, transforming it into pure PHP.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $source The source code of the template to compile.
	 *
	 * @return string Compiled code ready for execution.
	 */
	private function apply_directives( string $source ) {

		// IMPORTANT — directive ordering invariants:
		// - Comments (1) must run first so they aren't searched for directive markers.
		// - `@elseif` (in 4) must be replaced before `@else`, otherwise the unanchored
		//   `/@else/` would also match the `@else` substring inside `@elseif`.
		// - `{!! !!}` (6) must run before `{{ }}`, otherwise the inner `{...}` of the
		//   raw form would be picked up by the escaped form first.
		// - Display rules (6) are deliberately last so directive replacements above
		//   can rely on raw template text being intact in their captures.
		// When adding a new directive, place it in the appropriate numbered block and
		// re-check these invariants.

		// 1. Remove Blade comments {{-- ... --}}
		$source = preg_replace('/\{\{--.*?--\}\}/s', '', $source );

		// 2. Layout directives
		$source = preg_replace(
			'/@extends\s*\(\s*[\'"](.+?)[\'"]\s*\)/',
			'<?php $this->set_layout("$1" ); ?>',
			$source
		);
		$source = preg_replace(
			'/@section\s*\(\s*[\'"](.+?)[\'"]\s*\)/',
			'<?php $this->start_section("$1" ); ?>',
			$source
		);
		$source = preg_replace(
			'/@endsection/',
			'<?php $this->end_section(); ?>',
			$source
		);

		// @yield with default value : @yield('title', 'Default Title')
		$source = preg_replace(
			'/@yield\s*\(\s*[\'"](.+?)[\'"]\s*,\s*(.+?)\s*\)/',
			'<?php echo $this->yield_section("$1", $2); ?>',
			$source
		);
		// @yield without default value : @yield('title')
		$source = preg_replace(
			'/@yield\s*\(\s*[\'"](.+?)[\'"]\s*\)/',
			'<?php echo $this->yield_section("$1"); ?>',
			$source
		);

		// 3. @include — pass all local variables via get_defined_vars()
		// @include with additional data : @include('partial', ['foo' => 'bar'])
		$source = preg_replace(
			'/@include\s*\(\s*[\'"](.+?)[\'"]\s*,\s*(\[.+?\])\s*\)/',
			'<?php echo $this->render_include("$1", array_merge(get_defined_vars(), $2)); ?>',
			$source
		);
		// @include simple : @include('partial')
		$source = preg_replace(
			'/@include\s*\(\s*[\'"](.+?)[\'"]\s*\)/',
			'<?php echo $this->render_include("$1", get_defined_vars()); ?>',
			$source
		);
		// @props for defining variables with defaults in included templates
		$source = preg_replace_callback(
			'/@props\s*\(\s*(\[.+?\])\s*\)/s',
			fn(array $m): string => '<?php extract(array_merge(' . $m[1] . ', get_defined_vars()), EXTR_SKIP); ?>',
			$source
		);

		// 4. Conditions
		$source = preg_replace( '/@if\s*\((.+?)\)/s',     '<?php if ( $1): ?>',     $source );
		$source = preg_replace( '/@elseif\s*\((.+?)\)/s', '<?php elseif ( $1): ?>', $source );
		$source = preg_replace( '/@else/',                '<?php else: ?>',         $source );
		$source = preg_replace( '/@endif/',               '<?php endif; ?>',        $source );

		// 5. Loops
		$source = preg_replace( '/@foreach\s*\((.+?)\)/s', '<?php foreach ( $1): ?>', $source );
		$source = preg_replace( '/@endforeach/',           '<?php endforeach; ?> ',   $source );
		$source = preg_replace( '/@for\s*\((.+?)\)/s',     '<?php for ( $1): ?>',     $source );
		$source = preg_replace( '/@endfor/',               '<?php endfor; ?>',        $source );
		$source = preg_replace( '/@while\s*\((.+?)\)/s',   '<?php while ( $1): ?>',   $source );
		$source = preg_replace( '/@endwhile/',             '<?php endwhile; ?>',      $source );

		// 6. Display — order is important: {!! before {{ to avoid conflicts.
		// {{ }} does not encode existing entities, as esc_html(): escaped
		// values ({{ esc_html__( … ) }}) are not escaped twice.
		$source = preg_replace(
			'/\{!!\s*(.+?)\s*!!\}/s',
			'<?php echo $1; ?>',
			$source
		);
		$source = preg_replace(
			'/\{\{\s*(.+?)\s*\}\}/s',
			'<?php echo htmlspecialchars((string)( $1), ENT_QUOTES, \'UTF-8\', false ); ?>',
			$source
		);

		// 7. PHP code blocks
		$source = preg_replace( '/@php\s*(.+?)\s*@endphp/s', '<?php $1 ?>', $source );

		return $source;
	}

	/**
	 * Executes a compiled template and returns the output.
	 * The compiled file is included.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $__compiled Compiled template: ['path' => …].
	 * @param array $__data	 Variables to extract into the template's scope.
	 *
	 * @return string The output generated by the template.
	 */
	private function execute( array $__compiled, array $__data ) {

		extract( $__data, EXTR_SKIP );

		ob_start();
		include $__compiled['path'];

		return ob_get_clean();
	}

	/**
	 * Variant of execute() for @include: minimal scope to prevent
	 * internal variables of execute() from leaking into the included template.
	 * 
	 * @since 3.0.0
	 * 
	 * @access private
	 * 
	 * @param string $__name Template name to include, e.g., 'admin/partial'
	 * @param array $__data Variables to extract into the included template's scope.
	 * 
	 * @return string The content generated by the included template.
	 */
	private function render_include( string $__name, array $__data ) {

		// Filter out any variables that could interfere with the template execution
		$blacklist = [ '__compiled', '__data', '__name' ];
		foreach ( $blacklist as $key ) {
			unset( $__data[ $key ] );
		}

		$compiled = $this->compile( $__name );

		return $this->execute( $compiled, $__data );
	}

	/**
	 * Called by @extends in the compiled template
	 * 
	 * @since 3.0.0
	 * 
	 * @access public
	 * 
	 * @param string $name Layout template name, e.g., 'admin/layout'
	 */
	public function set_layout( string $name ) {

		$this->layout = $name;
	}

	/**
	 * Called by @section — starts capturing content
	 * 
	 * @since 3.0.0
	 * 
	 * @access public
	 * 
	 * @param string $name Section name, e.g., 'content'
	 */
	public function start_section( string $name ) {

		$this->current_section = $name;
		ob_start();
	}

	/**
	 * Called by @endsection — stops capturing and stores the section
	 * 
	 * @since 3.0.0
	 * 
	 * @access public
	 */
	public function end_section() {

		if ( null === $this->current_section ) {
			throw new \RuntimeException( 'Template: @endsection without matching @section.' );
		}

		$this->sections[ $this->current_section ] = ob_get_clean();
		$this->current_section = null;
	}

	/**
	 * Called by @yield in the layout — returns the section or the default value
	 * 
	 * @since 3.0.0
	 * 
	 * @access public
	 * 
	 * @param string $name Section name, e.g., 'content'
	 * @param string|null $default Default value if the section is not defined
	 * 
	 * @return string The content of the section or the default value
	 */
	public function yield_section( string $name, ?string $default = null ) {

		return $this->sections[ $name ] ?? $default ?? '';
	}

	/**
	 * Resolves the full path to a template file.
	 * 
	 * @since 3.0.0
	 * 
	 * @access private
	 * 
	 * @param string $name Template name, e.g., 'admin.dashboard'
	 * 
	 * @return string The full path to the template file
	 */
	private function resolve_path( string $name ) {

		// Convert dot notation to directory separators, e.g., 'admin.dashboard' => 'admin/dashboard'
		$name = str_replace( '.', '/', $name );
		$path = realpath( $this->template_dir . '/' . $name . '.php' );

		if ( false === $path || ! str_starts_with( $path, $this->template_dir ) ) {
			throw new \RuntimeException( esc_html( "Template: invalid path — {$name}" ) );
		}

		return $path;
	}

	/**
	 * Returns the path to the compiled file in the cache directory.
	 * 
	 * @since 3.0.0
	 * 
	 * @access private
	 * 
	 * @param string $name Template name, e.g., 'admin.dashboard'
	 * 
	 * @return string The full path to the compiled template file in the cache
	 */
	private function cache_path( string $name ) {

		// Convert dot and slash notation to underscores, e.g., 'admin.dashboard' => 'admin_dashboard'
		$name = str_replace( [ '.', '/' ], '_', $name );

		return $this->cache_dir . '/' . $name . '.php';
	}
}