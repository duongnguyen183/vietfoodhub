# Architecture

VietFoodHub uses native WordPress content APIs with a custom Classic Theme and a custom Core plugin. SCF supplies structured field groups; Polylang manages the language relationships.

```mermaid
flowchart TD
    WP[WordPress] --> Core[VietFoodHub Core plugin]
    WP --> Theme[VietFoodHub Classic Theme]
    Core --> Content[Post types, taxonomies, SCF and editorial workflows]
    Content --> API[Read APIs and related content]
    API --> Theme
    Theme --> UI[Templates, template parts, CSS and JavaScript]
```

## Content relationships

| Content | Storage |
| --- | --- |
| Dish | `vfh_dish` post type, region and category taxonomies |
| Recipe | `vfh_recipe` post type, structured SCF fields |
| Dish to Recipe | Recipe field `vfh_related_dish` |
| VI/EN pairs | Polylang post and term translation relationships |
| Curated Atlas | Core-managed WordPress options |
| Featured Recipe | Theme-managed WordPress option |

Recipe region is derived from its linked Dish. Do not rename field keys, taxonomy slugs, options or public functions without a compatibility review.

## Request flow

WordPress selects a template using Template Hierarchy. Recipe archives use the main query with archive filters; Dish archives currently use a separate query. The Theme renders content using The Loop where applicable and reusable template parts. Page-specific JS enhances the rendered markup. The Core plugin owns content registration and editorial workflows, while some collection queries and featured settings remain in the Theme.

## Modules

- [Theme module map](../wp-content/themes/vietfoodhub/README.md)
- [Core module map](../wp-content/plugins/vietfoodhub-core/README.md)

The maintainability changes split the Theme bootstrap, collection helpers, Atlas, translation workflow and SCF validation by responsibility without intending to change stored content. Runtime checks are required after subsequent changes.
