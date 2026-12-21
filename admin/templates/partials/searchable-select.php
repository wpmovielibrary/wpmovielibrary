<?php
/**
 * Searchable select (Alpine component wpmovielibrarySearchableSelect, settings.js).
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var string  $select_id      Field ID.
 * @var string  $select_name    Field name.
 * @var array[] $select_options `flag` and `name`, by code.
 * @var string  $select_value   Selected code.
 * @var string  $placeholder    Search field placeholder.
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$select_id ??= '';
$select_name ??= '';
$select_options ??= [];
$select_value ??= '';
$placeholder ??= '';
?>
<?php /* Searchable select (Alpine component wpmovielibrarySearchableSelect, settings.js). The native select is the submitted field; the toggle and dropdown stay hidden until Alpine runs. */ ?>
<div class="wpmovielibrary-searchable-select" x-data="wpmovielibrarySearchableSelect" x-bind:class="{ 'is-enhanced': true, 'is-open': open }" x-on:click.outside="close()">
	<select id="<?php echo esc_attr( $select_id ); ?>" name="<?php echo esc_attr( $select_name ); ?>" x-ref="select">
		<?php foreach ( $select_options as $code => $option ) : ?>
			<option value="<?php echo esc_attr( $code ); ?>" data-flag="<?php echo esc_attr( $option['flag'] ); ?>" data-name="<?php echo esc_attr( $option['name'] ); ?>"<?php selected( $select_value, $code ); ?>><?php echo esc_html( $option['flag'] ); ?> <?php echo esc_html( $option['name'] ); ?> (<?php echo esc_html( $code ); ?>)</option>
		<?php endforeach; ?>
	</select>
	<button type="button" class="wpmovielibrary-searchable-select-toggle" aria-haspopup="listbox" x-ref="toggle" x-bind:aria-expanded="open" x-bind:aria-label="label ? label + ': ' + current.name : null" x-on:click="toggle()" x-cloak>
		<span class="option-flag" x-text="current.flag" aria-hidden="true"></span>
		<span class="option-name" x-text="current.name"></span>
		<span class="option-code" x-text="current.value"></span>
	</button>
	<div class="wpmovielibrary-searchable-select-dropdown" x-cloak>
		<input type="text" class="wpmovielibrary-searchable-select-search" placeholder="<?php echo esc_attr( $placeholder ); ?>" aria-label="<?php echo esc_attr( $placeholder ); ?>" role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="<?php echo esc_attr( $select_id ); ?>-options" x-bind:aria-activedescendant="filtered[ active ] ? '<?php echo esc_attr( $select_id ); ?>-option-' + filtered[ active ].value : null" autocomplete="off" x-ref="search" x-model="query" x-on:input="search()" x-on:keydown.arrow-down.prevent="move( 1 )" x-on:keydown.arrow-up.prevent="move( -1 )" x-on:keydown.enter.prevent="pick( filtered[ active ] )" x-on:keydown.escape.stop="close( true )">
		<ul class="wpmovielibrary-searchable-select-options" id="<?php echo esc_attr( $select_id ); ?>-options" role="listbox" x-bind:aria-label="label || null" x-ref="list">
			<template x-for="( option, index ) in filtered" x-bind:key="option.value">
				<li role="option" x-bind:id="'<?php echo esc_attr( $select_id ); ?>-option-' + option.value" x-bind:aria-selected="option.value === value ? 'true' : 'false'" x-bind:class="{ 'is-active': index === active }" x-on:click="pick( option )">
					<span class="option-flag" x-text="option.flag" aria-hidden="true"></span>
					<span class="option-name" x-text="option.name"></span>
					<span class="option-code" x-text="option.value"></span>
				</li>
			</template>
		</ul>
	</div>
</div>

