# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.2.0] - 2026-11-29

### Added
- `SearchForm` and `SearchPhoto` view models expose each value they configure (search URL, maximum file size and image side, photo storage key), so other frontends such as the [Hyvä compatibility module](https://github.com/angelvilaplana/magento2-visual-search-hyva) reuse them.

## [1.1.0] - 2026-11-29

### Added
- Optional, encrypted **Embedding Server > API Key** setting, sent as an `Authorization: Bearer` header so the embedding server can run on a separate server behind an authenticating HTTPS proxy. The setting is marked as sensitive.
- README section on securing the embedding server, with an nginx reverse proxy example.

### Fixed
- Commands to run the unit tests from an installed package in the README.

## [1.0.0] - 2026-11-29

First release.

### Added
- Search by image from a camera button inside the search field: the camera on touch devices, the file picker or drag and drop on desktop.
- Results on Magento's catalog search result page, with layered navigation, sorting and pagination, and the shopper photo in the heading.
- Category recognition: only products of the product type recognized in the photo are shown.
- No results for photos of product types the store does not sell.
- `angelvilaplana_visual_search` indexer with full and scheduled (mview) reindex into one OpenSearch k-NN index per store view.
- Weaviate multi2vec-clip embedding provider, replaceable through `EmbeddingProviderInterface`.
- Upload validation, form key protection and per-client rate limiting; shopper photos are never stored.
- Admin configuration under Stores > Configuration > Catalog > Visual Search.

[Unreleased]: https://github.com/angelvilaplana/magento2-visual-search/compare/1.2.0...HEAD
[1.2.0]: https://github.com/angelvilaplana/magento2-visual-search/compare/1.1.0...1.2.0
[1.1.0]: https://github.com/angelvilaplana/magento2-visual-search/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/angelvilaplana/magento2-visual-search/releases/tag/1.0.0
