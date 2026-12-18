# VietFoodHub Theme

Classic PHP WordPress theme. Version header: `0.6.14.62`. The current maintainability branch is a candidate, not a newly accepted release.

## Templates

| File | Purpose |
| --- | --- |
| `front-page.php` | Homepage entry |
| `archive-vfh_dish.php` / `archive-vfh_recipe.php` | Dish and Recipe collections |
| `single-vfh_dish.php` / `single-vfh_recipe.php` | Content details |
| `taxonomy-vfh_region.php` / `taxonomy-vfh_dish_category.php` | Dish taxonomy archives |
| `header.php` / `footer.php` | Shared layout |
| `template-parts/` | Homepage, cards and Recipe toolbar |
| `page.php`, `single.php`, `search.php`, `404.php`, `index.php` | Standard and fallback templates |

## Modules

| File under `includes/` | Responsibility |
| --- | --- |
| `setup.php` | Theme supports, menus, image sizes |
| `enqueue.php` | Styles, scripts, fonts and preload behavior |
| `localization.php`, `content-copy.php` | Locale helpers and translated UI copy |
| `template-helpers.php`, `media-resolver.php` | Shared template data and image resolution |
| `collection-ui.php` | Collection module loading and display helpers |
| `collection-search.php` | Search normalization, ranking and cache |
| `collection-query.php` | Query conditions, readiness and routing |
| `collection-admin.php` | Featured Recipe settings |
| `recipe-archive.php` | Recipe archive integration |
| `atlas-home.php`, `dish-editorial.php`, `recipe-editorial.php` | Page-specific presentation |
| `compat/legacy-recipe-ingredients.php` | Compatibility with older ingredient records |

The Theme uses the Core plugin and SCF for content. Polylang provides the bilingual experience. The Recipe archive uses the main query; the Dish archive has a separate query. Do not change their pagination contracts without checking both languages and filtered states.

## Frontend changes

Edit source CSS in `assets/css/` and JavaScript in `assets/js/`. The homepage bundle is generated; rebuild it from the repository root when its source styles change. See the [development guide](../../../docs/development.md). Keep vendor scripts and font notices intact.

See [local setup](../../../docs/local-setup.md) and [testing](../../../docs/testing.md). Earlier component release notes remain available in [Git history](https://github.com/duongnguyen183/vietfoodhub/blob/52276ca452ff168380da1832f70dc04c30b0c01e/wp-content/themes/vietfoodhub/README.md).
