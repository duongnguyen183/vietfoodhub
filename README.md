# VietFoodHub

A bilingual Vietnamese food and recipe website built with WordPress. This personal learning project uses a custom Classic Theme and a companion Core plugin.

## Features

- Regional culinary atlas and curated homepage content.
- Dish and Recipe collections with search, filters and pagination.
- Structured ingredients, serving controls and cooking mode.
- Vietnamese and English content managed through Polylang and Secure Custom Fields (SCF).

## Source structure

| Component | Responsibility |
| --- | --- |
| [Theme](wp-content/themes/vietfoodhub/README.md) | Templates, frontend queries, presentation and assets |
| [Core plugin](wp-content/plugins/vietfoodhub-core/README.md) | Content types, fields, validation and editorial workflows |
| [Architecture](docs/architecture.md) | Data model and module responsibilities |
| [Local setup](docs/local-setup.md) | Installation and cross-machine development |
| [Testing](docs/testing.md) | Source checks and acceptance baseline |

Theme version: `0.6.14.62`. Core plugin version: `0.1.11.35`.

## Getting started

Install WordPress using LocalWP, install SCF and Polylang, and copy the two custom components into the corresponding `wp-content` directories. Activate the Core plugin and Theme. For the populated demo, import a private LocalWP site export containing the database and media. See the local setup guide for details.

## Development checks

Install Composer development dependencies with `composer install`, then run `vendor/bin/phpcs --standard=phpcs.xml.dist -s`. Run `bash tools/check-source.sh` for PHP, JavaScript and generated CSS checks. GitHub Actions runs these checks on pushes and pull requests.

This repository contains project source, not a complete WordPress installation. Database exports, credentials and media are managed separately. Third-party asset notices are retained. Review redistribution rights before publishing or reusing assets.

This repository is a handoff snapshot of an existing project; earlier development history is retained separately in the private archive repository.
