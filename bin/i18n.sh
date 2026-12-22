#!/usr/bin/env bash
# Regenerates the translation files: the POT, then the shipped
# translations (msgmerge onto the new POT), their .mo and the JSON files of
# the scripts. Run from anywhere; needs WP-CLI and gettext. Build the block
# first (`npm run build`): the JSON files are made for the scripts in build/.
#
# Development tool, not part of the release package.
set -euo pipefail

cd "$(dirname "$0")/.."

wp i18n make-pot . languages/wpmovielibrary.pot \
	--exclude=node_modules,docs,vendor,bin \
	--headers='{"Report-Msgid-Bugs-To":"https://wordpress.org/support/plugin/wpmovielibrary"}'

# Strings of the block sources go to the built script that WordPress loads.
MAP=$(mktemp)
trap 'rm -f "$MAP"' EXIT
{
	echo '{'
	for f in $(find blocks -name '*.js' | sort); do
		case "$f" in
			# The movie editor is in both scripts.
			blocks/movie/editor/*) echo "\"$f\": [\"build/movie/index.js\", \"build/movie/metabox.js\"]," ;;
			blocks/movie/metabox.js) echo "\"$f\": [\"build/movie/metabox.js\"]," ;;
			blocks/movie-field/*) echo "\"$f\": [\"build/movie-field/index.js\"]," ;;
			blocks/movies/*) echo "\"$f\": [\"build/movies/index.js\"]," ;;
			*) echo "\"$f\": [\"build/movie/index.js\"]," ;;
		esac
	done
	echo '"build/movie/metabox.js": ["build/movie/metabox.js"],'
	echo '"build/movie/index.js": ["build/movie/index.js"],'
	echo '"build/movies/index.js": ["build/movies/index.js"],'
	echo '"build/movie-field/index.js": ["build/movie-field/index.js"],'
	echo '"admin/assets/js/importer.js": ["admin/assets/js/importer.js"],'
	echo '"admin/assets/js/movies.js": ["admin/assets/js/movies.js"]'
	echo '}'
} > "$MAP"

rm -f languages/*.json
for po in languages/wpmovielibrary-*.po; do
	msgmerge --quiet --update --backup=none --no-fuzzy-matching "$po" languages/wpmovielibrary.pot
	msgattrib --no-obsolete "$po" -o "$po"
	msgfmt --check -o "${po%.po}.mo" "$po"
	wp i18n make-json "$po" languages --no-purge --use-map="$MAP" > /dev/null
	echo "$(basename "$po"): $(msgfmt --statistics -o /dev/null "$po" 2>&1)"
done
