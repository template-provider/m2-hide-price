# Changelog

This project follows [Semantic Versioning](https://semver.org/).

## Unreleased (3.0.0)

Read the [notes on the upgrade](README.md#upgrade). Settings of earlier versions keep working.

### Added

- Magento 2.4.9 and PHP 8.4 and 8.5.
- GraphQL and REST, also asynchronous and bulk requests, hide prices from guests and customers of hidden groups and refuse
  their carts and orders. Integrations and administrators are not restricted.
- Prices are hidden in tier prices, custom options, bundles, downloads, the JSON and meta tags of the page, the wish list
  and the comparison. RSS feeds contain no prices while they are hidden from any group, because everybody gets the same feed.
- The price filter, sorting by price and the price field of the advanced search are gone for those who may not see prices.
- The text in place of the price can be translated.

### Changed

- The whole module is written anew. Only settings, their labels and the name of the module stay. All classes of earlier
  versions are gone.
- A blocked product is refused before it gets into the cart, also through GraphQL and REST. If it is there already, the
  order is refused.
- The text stands in `<span class="price-hidden">`.

### Fixed

- Scripts in the text for hidden prices were executed. Only links and simple formatting are allowed now.
- The page of a configurable product did not contain the old price when only a more expensive variant had a special price.
- The tier prices of a configurable product disappeared when only the cart was hidden.
- An empty selection of groups caused a deprecation warning.

### Removed

- PHP 8.2 and older, Magento 2.4.6 and older.

## 2.0.0

### Changed

- Magento 2.4.6 and PHP 8.1 or later.

## 1.0.3

### Fixed

- Fix multi store

## 1.0.2

### Fixed

- Fix showing login text, after already logged in
