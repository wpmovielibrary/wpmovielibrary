<?php defined( 'ABSPATH' ) || exit; ?>
@props( [ 'select_id' => '', 'select_name' => '', 'select_options' => [], 'select_value' => '', 'placeholder' => '' ] )
{{-- Searchable select (Alpine component wpmovielibrarySearchableSelect, settings.js). The native select is the submitted field; the toggle and dropdown stay hidden until Alpine runs. --}}
<div class="wpmovielibrary-searchable-select" x-data="wpmovielibrarySearchableSelect" x-bind:class="{ 'is-enhanced': true, 'is-open': open }" x-on:click.outside="close()">
	<select id="{{ $select_id }}" name="{{ $select_name }}" x-ref="select">
		@foreach ( $select_options as $code => $option )
			<option value="{{ $code }}" data-flag="{{ $option['flag'] }}" data-name="{{ $option['name'] }}"{!! selected( $select_value, $code, false ) !!}>{{ $option['flag'] }} {{ $option['name'] }} ({{ $code }})</option>
		@endforeach
	</select>
	<button type="button" class="wpmovielibrary-searchable-select-toggle" aria-haspopup="listbox" x-ref="toggle" x-bind:aria-expanded="open" x-on:click="toggle()" x-cloak>
		<span class="option-flag" x-text="current.flag"></span>
		<span class="option-name" x-text="current.name"></span>
		<span class="option-code" x-text="current.value"></span>
	</button>
	<div class="wpmovielibrary-searchable-select-dropdown" x-cloak>
		<input type="text" class="wpmovielibrary-searchable-select-search" placeholder="{{ $placeholder }}" autocomplete="off" x-ref="search" x-model="query" x-on:input="search()" x-on:keydown.arrow-down.prevent="move( 1 )" x-on:keydown.arrow-up.prevent="move( -1 )" x-on:keydown.enter.prevent="pick( filtered[ active ] )" x-on:keydown.escape.stop="close( true )">
		<ul class="wpmovielibrary-searchable-select-options" role="listbox" x-ref="list">
			<template x-for="( option, index ) in filtered" x-bind:key="option.value">
				<li role="option" x-bind:aria-selected="option.value === value ? 'true' : 'false'" x-bind:class="{ 'is-active': index === active }" x-on:click="pick( option )">
					<span class="option-flag" x-text="option.flag"></span>
					<span class="option-name" x-text="option.name"></span>
					<span class="option-code" x-text="option.value"></span>
				</li>
			</template>
		</ul>
	</div>
</div>
