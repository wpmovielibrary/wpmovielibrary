<?php

/**
 * Default terms of the details taxonomies: taxonomy key → term slug → name.
 *
 * Slugs are 2.1's detail values, so migrated details map to these terms.
 * Seeded on install and on migration. The personal rating is a meta, not a
 * taxonomy (`docs/data-model-3.0.md`, 3.3).
 *
 * `subtitles` has no `none` term: a movie without subtitles has no term.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'format' => [
		'3d' => __( '3D', 'wpmovielibrary' ),
		'sd' => __( 'SD', 'wpmovielibrary' ),
		'hd' => __( 'HD', 'wpmovielibrary' ),
	],
	'language' => [
		'ar' => __( 'Arabic', 'wpmovielibrary' ),
		'bg' => __( 'Bulgarian', 'wpmovielibrary' ),
		'cs' => __( 'Czech', 'wpmovielibrary' ),
		'cn' => __( 'Cantonese', 'wpmovielibrary' ),
		'da' => __( 'Danish', 'wpmovielibrary' ),
		'de' => __( 'German', 'wpmovielibrary' ),
		'el' => __( 'Greek', 'wpmovielibrary' ),
		'en' => __( 'English', 'wpmovielibrary' ),
		'es' => __( 'Spanish', 'wpmovielibrary' ),
		'fa' => __( 'Farsi', 'wpmovielibrary' ),
		'fi' => __( 'Finnish', 'wpmovielibrary' ),
		'fr' => __( 'French', 'wpmovielibrary' ),
		'he' => __( 'Hebrew', 'wpmovielibrary' ),
		'hi' => __( 'Hindi', 'wpmovielibrary' ),
		'hu' => __( 'Hungarian', 'wpmovielibrary' ),
		'it' => __( 'Italian', 'wpmovielibrary' ),
		'ja' => __( 'Japanese', 'wpmovielibrary' ),
		'ko' => __( 'Korean', 'wpmovielibrary' ),
		'nl' => __( 'Dutch', 'wpmovielibrary' ),
		'no' => __( 'Norwegian', 'wpmovielibrary' ),
		'pl' => __( 'Polish', 'wpmovielibrary' ),
		'pt' => __( 'Portuguese', 'wpmovielibrary' ),
		'ru' => __( 'Russian', 'wpmovielibrary' ),
		'sv' => __( 'Swedish', 'wpmovielibrary' ),
		'tr' => __( 'Turkish', 'wpmovielibrary' ),
		'uk' => __( 'Ukrainian', 'wpmovielibrary' ),
		'zh' => __( 'Mandarin', 'wpmovielibrary' ),
	],
	'media' => [
		'dvd'     => __( 'DVD', 'wpmovielibrary' ),
		'bluray'  => __( 'Blu-ray', 'wpmovielibrary' ),
		'vod'     => __( 'VoD', 'wpmovielibrary' ),
		'divx'    => __( 'DivX', 'wpmovielibrary' ),
		'vhs'     => __( 'VHS', 'wpmovielibrary' ),
		'cinema'  => __( 'Cinema', 'wpmovielibrary' ),
		'other'   => __( 'Other', 'wpmovielibrary' ),
	],
	'status' => [
		'available'   => __( 'Available', 'wpmovielibrary' ),
		'loaned'      => __( 'Loaned', 'wpmovielibrary' ),
		'scheduled'   => __( 'Scheduled', 'wpmovielibrary' ),
		'unavailable' => __( 'Unavailable', 'wpmovielibrary' ),
	],
	'subtitles' => [
		'ar' => __( 'Arabic', 'wpmovielibrary' ),
		'bg' => __( 'Bulgarian', 'wpmovielibrary' ),
		'cs' => __( 'Czech', 'wpmovielibrary' ),
		'cn' => __( 'Cantonese', 'wpmovielibrary' ),
		'da' => __( 'Danish', 'wpmovielibrary' ),
		'de' => __( 'German', 'wpmovielibrary' ),
		'el' => __( 'Greek', 'wpmovielibrary' ),
		'en' => __( 'English', 'wpmovielibrary' ),
		'es' => __( 'Spanish', 'wpmovielibrary' ),
		'fa' => __( 'Farsi', 'wpmovielibrary' ),
		'fi' => __( 'Finnish', 'wpmovielibrary' ),
		'fr' => __( 'French', 'wpmovielibrary' ),
		'he' => __( 'Hebrew', 'wpmovielibrary' ),
		'hi' => __( 'Hindi', 'wpmovielibrary' ),
		'hu' => __( 'Hungarian', 'wpmovielibrary' ),
		'it' => __( 'Italian', 'wpmovielibrary' ),
		'ja' => __( 'Japanese', 'wpmovielibrary' ),
		'ko' => __( 'Korean', 'wpmovielibrary' ),
		'nl' => __( 'Dutch', 'wpmovielibrary' ),
		'no' => __( 'Norwegian', 'wpmovielibrary' ),
		'pl' => __( 'Polish', 'wpmovielibrary' ),
		'pt' => __( 'Portuguese', 'wpmovielibrary' ),
		'ru' => __( 'Russian', 'wpmovielibrary' ),
		'sv' => __( 'Swedish', 'wpmovielibrary' ),
		'tr' => __( 'Turkish', 'wpmovielibrary' ),
		'uk' => __( 'Ukrainian', 'wpmovielibrary' ),
		'zh' => __( 'Mandarin', 'wpmovielibrary' ),
	],
];