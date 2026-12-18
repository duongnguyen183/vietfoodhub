# VietFoodHub Core

Custom plugin for VietFoodHub content and editorial workflows. This is not WordPress Core. Version header: `0.1.11.35`. The maintainability branch is awaiting runtime acceptance.

## Content model

- Post types: `vfh_dish` and `vfh_recipe`.
- Dish taxonomies: `vfh_region` and `vfh_dish_category`.
- Secure Custom Fields (SCF) provides field groups and structured ingredients.
- `vfh_related_dish` links a Recipe to its Dish in the same language; Recipe region is derived from that relation.
- Polylang manages Vietnamese and English translations.

## Modules

| File under `includes/` | Responsibility |
| --- | --- |
| `scf-fields.php`, `scf-field-validation.php` | Field definitions, validation and update filters |
| `v2-schema.php`, `v2-validation.php` | Additional field schema and validation; legacy filenames retained |
| `multilingual.php`, `editorial-validation.php` | Language integration and publication safeguards |
| `recipe-link-workflow.php`, `recipe-read-model.php` | Recipe relationships and read models |
| `home-atlas-selection.php`, `atlas-media.php`, `atlas-search.php`, `atlas-admin.php` | Curated selection, image checks, search and admin |
| `translation-drafts.php`, `translation-draft-plan.php`, `translation-draft-admin.php` | Draft creation, preflight and preview |
| `editorial-readiness*.php`, `editorial-media*.php` | Editorial status and media overview |
| `dish-editor-ux.php`, `recipe-editor-ux.php`, `dish-geographic-origin.php` | Content editor and region/location support |
| `public-read-api.php`, `query-routing.php` | Frontend data access and archive policy |
| `seo-foundation.php`, `seo-structured-data.php` | SEO and structured data |

## Editorial workflow

For a new manual Recipe, assign the Polylang language and save a Draft before choosing the related published Dish. Save the relation before publishing. The linked Recipe Draft action on a Dish is an alternative workflow.

Translation creation uses a preview and a confirmed POST request; it does not automatically publish or continuously synchronize translations. Do not clear a partial-failure lock without inspecting the recorded Draft and its language relationship.

Atlas changes require editor confirmation. Existing field keys, options, public API functions and post type slugs are compatibility contracts.

See [local setup](../../../docs/local-setup.md), [architecture](../../../docs/architecture.md) and [testing](../../../docs/testing.md). Earlier component notes are retained in [Git history](https://github.com/duongnguyen183/vietfoodhub/blob/52276ca452ff168380da1832f70dc04c30b0c01e/wp-content/plugins/vietfoodhub-core/README.md).
