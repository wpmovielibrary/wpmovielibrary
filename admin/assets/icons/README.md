# Admin icons

The dashboard widgets draw their icons as inline SVG in the templates (`admin/templates/partials/`); nothing in this folder is loaded. It holds their provenance and licences.

## Material Symbols, Sharp, filled

Google's [Material Symbols](https://github.com/google/material-design-icons), style Sharp, filled, weight 400, from the npm package `@material-symbols/svg-400@0.51.0` (`sharp/{name}-fill.svg`). Apache License 2.0, see `LICENSE-material-symbols.txt`.

Copied as they are, `width`/`height` dropped and `aria-hidden="true" focusable="false"` added. Colour comes from the CSS `fill`.

| Template | Use | Icon |
|---|---|---|
| `library-widget.php` | movies, drafts, import drafts, queued imports | `movie`, `edit_square`, `cloud_download`, `list_alt` |
| `movie-card.php` | poster placeholder | `movie` |
| `rating-widget.php` | "Leave a Review" | `star` |
| `support-widget.php` | documentation, contribute, report a bug, request a feature, donate, official website | `help`, `code`, `bug_report`, `wand_stars`, `volunteer_activism`, `arrow_selector_tool` |

Use this set only, so that icons keep one style: find a name on https://fonts.google.com/icons (Sharp, Fill on), take the file from the same package.

## Font Awesome Free brands

Material Symbols has no brand icons: the Facebook and X links of `rating-widget.php` use Font Awesome Free 6.5.2 `brands/facebook` and `brands/x-twitter`, licensed CC BY 4.0 (https://fontawesome.com/license/free). The attribution comment Font Awesome puts in each SVG is kept there, as its licence asks.
