#!/usr/bin/env bash
# Builds the release package: dist/wpmovielibrary-{version}.zip, holding a
# wpmovielibrary/ folder. Builds the block first (a package without build/
# would silently lose the movie block), copies everything but what
# .distignore lists, checks the result, then zips it.
#
# Development tool, not part of the release package. Needs Node (the
# version that builds the block), rsync, zip and PHP.
set -euo pipefail

cd "$(dirname "$0")/.."
ROOT=$(pwd)

VERSION=$(sed -n "s/^define( 'WPMOLY_VERSION', *'\([^']*\)' );/\1/p" wpmovielibrary.php)
HEADER=$(sed -n 's/^ \* Version: *//p' wpmovielibrary.php)
STABLE=$(sed -n 's/^Stable tag: *//p' readme.txt)
if [[ -z "$VERSION" || "$VERSION" != "$HEADER" || "$VERSION" != "$STABLE" ]]; then
	echo "Versions differ: WPMOLY_VERSION '$VERSION', header '$HEADER', readme Stable tag '$STABLE'." >&2
	exit 1
fi

npm run build

STAGE=$(mktemp -d)
trap 'rm -rf "$STAGE"' EXIT
rsync -a --exclude-from=.distignore ./ "$STAGE/wpmovielibrary/"

# What the plugin cannot run without.
for file in wpmovielibrary.php uninstall.php readme.txt build/movie/block.json build/movie/index.js build/movie/index.asset.php build/movie/render.php build/movie/metabox.js build/movie/metabox.asset.php build/movie/metabox.css build/movies/block.json build/movies/index.js build/movies/index.asset.php build/movies/render.php build/movie-field/block.json build/movie-field/index.js build/movie-field/index.asset.php build/movie-field/render.php languages/wpmovielibrary.pot; do
	if [[ ! -s "$STAGE/wpmovielibrary/$file" ]]; then
		echo "Missing from the package: $file" >&2
		exit 1
	fi
done

# Every PHP file parses.
find "$STAGE/wpmovielibrary" -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null

mkdir -p dist
ZIP="$ROOT/dist/wpmovielibrary-$VERSION.zip"
rm -f "$ZIP"
(cd "$STAGE" && zip -qr -X "$ZIP" wpmovielibrary)

echo "$ZIP ($(du -h "$ZIP" | cut -f1), $(unzip -Z1 "$ZIP" | grep -vc '/$') files)"
