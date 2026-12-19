<?php defined( 'ABSPATH' ) || exit; ?>
@extends('layout')

@section('content')
	<div class="wpmovielibrary-panels">
		@include( 'partials.migration' )
		@include( 'partials.enrichment' )
		@if ( 0 === $totals['movies'] )
			@include( 'partials.welcome' )
		@else
			@include( 'partials.recently-added-movies' )
			@include( 'partials.most-rated-movies' )
			@include( 'partials.most-hated-movies' )
			@foreach ( $leaderboards as $leaderboard )
				@include( 'partials.leaderboard', [ 'leaderboard' => $leaderboard ] )
			@endforeach
		@endif
	</div>
	<div class="wpmovielibrary-sidebar is-wide">
		@include( 'partials.library-widget' )
		@include( 'partials.shortcuts-widget' )
		@include( 'partials.support-widget' )
		@include( 'partials.rating-widget' )
	</div>
@endsection
