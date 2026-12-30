# Hide Price for Magento 2

Hides prices and the "Add to Cart" button from guests or from customer groups you choose. Both can be set separately
and for every store view. A text of your choice, such as "Log in to see prices", takes the place of the price.

![Settings of the module](docs/settings.png)

## Requirements

| Module | Magento Open Source or Adobe Commerce | PHP |
|---|---|---|
| 3.0 | 2.4.7, 2.4.8, 2.4.9 | 8.3, 8.4, 8.5, as far as the Magento version allows it |

Tested with Magento Open Source. The GraphQL modules are optional.

## Installation

```bash
composer require template-provider/m2-hide-price
bin/magento module:enable TemplateProvider_Hideprice
bin/magento setup:upgrade
```

In production mode, `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy` follow as usual.

## Settings

**Stores > Configuration > Catalog > Catalog > Product Hide Price**

| Setting | Path | Default |
|---|---|---|
| Hide Add To Cart | `catalog/available/hide_add_to_cart` | Yes |
| Hide from Groups | `catalog/available/hide_add_to_cart_groups` | NOT LOGGED IN |
| Hide price | `catalog/available/hide_price` | Yes |
| Hide from Groups | `catalog/available/hide_price_groups` | NOT LOGGED IN |
| Hide Price Text | `catalog/available/hide_price_text` | login to see price |

- Right after the installation guests see no prices and cannot buy.
- Only guests see the text. A logged-in customer of a hidden group sees nothing in place of the price, because the text
  usually asks to log in.
- The text may contain `<a>`, `<b>`, `<br>`, `<em>`, `<i>`, `<span>` and `<strong>`; other tags are removed. It can be
  translated like any other text of the shop and stands in `<span class="price-hidden">`.
- After a change, clean the caches "Blocks HTML output" and "Page Cache".

## What is hidden where

| Place | Price hidden | Buying blocked |
|---|---|---|
| Product, category, search result, widgets: all product types, tier prices, options | yes | yes |
| Data in the page source: JSON for the scripts, structured data, meta tags | yes | |
| Wish list, comparison | yes | yes |
| Price filter, sorting by price, price in the advanced search | removed; ignored in the address | |
| RSS feed of special prices | yes | |
| GraphQL as guest or customer | prices are `null`; filter, sorting and aggregation too | yes |
| REST as guest or customer | yes, in `products-render-info` and `search` | yes |
| REST, SOAP and GraphQL as integration or administrator | no | no |
| Backend, cron, command line | no | no |

An ERP system or a feed that uses an integration token therefore keeps getting prices.

The other product routes of the REST API are not open to guests and customers in Magento anyway. Check that "Allow
Anonymous Guest Access" under Stores > Configuration > Services > Magento Web API is off, otherwise `V1/products`
returns prices to everybody.

## Limits

- **Cart, checkout, orders and their e-mails show prices.** If a group may buy but not see prices, or a customer filled
  the cart before the group changed, the price appears there.
- **Magento treats a product that cannot be bought like a sold out one.** So where buying is blocked, the product cannot
  be put on the wish list or into the comparison either, unless Magento is set to show products that are out of stock, and the product page shows no
  options to choose from.
- **Magento 2.4.8 with the built-in page cache** shows customers the pages of guests, with or without this module
  ([issue 40474](https://github.com/magento/magento2/issues/40474)): a customer who may see prices does not get them, but
  nobody sees a hidden one. Use Varnish, the fix from the issue, or Magento 2.4.9.
- **E-mails about price changes** that a customer has subscribed to contain the price.
- **Recently viewed products** are kept in the browser. Prices from the time before logging out can stay there until they
  expire.
- **RSS feeds are cached for up to ten minutes** by Magento, and everybody gets the same feed. It follows the rules for
  the visitor who asks first.
- **Other attributes with a price**, such as your own attribute of the type "Price" or the manufacturer's price, are shown
  if you show them on the product page.
- **Other extensions** are covered as far as they use Magento's price boxes, search and cart. Extensions with their own
  search, feeds or structured data have to be checked.

## Upgrade

The settings and their paths stay the same, nothing has to be entered again.

**From 1.x and 2.x to 3.0:**

1. Magento 2.4.7 and PHP 8.3 are the minimum.
2. Remove patches and copies of the module that made it run with a newer PHP version.
3. All classes are new. If your own code or theme uses `Helper\Data`, one of the observers or
   `Pricing\Render\FinalPriceBox`, use `TemplateProvider\Hideprice\Model\Access` instead.
4. Guests and hidden groups now get no prices through GraphQL and REST either, and cannot buy there. If an app or a
   separate frontend needs prices for everybody, change the settings of its store view.
5. A text with other tags than the ones above loses them. Styles for the text can use the class `price-hidden`.

The [changelog](CHANGELOG.md) lists all changes.

## Development

Needs PHP 8.3 or later with Composer, and Docker. Node is only for the browser tests. Magento comes from the public
[Mage-OS](https://mage-os.org/) mirror, so no Magento keys are necessary.

```bash
composer install
dev/magento up      # start a shop with test products at http://localhost:24750/
composer check      # static checks and unit tests
composer qa         # everything, against all supported versions; takes more than an hour
```

`dev/magento` without arguments shows the other commands and versions. [AGENTS.md](AGENTS.md) explains the structure.

## History and license

The module started as a merge of `vishwassoni/m2-hide-price` and `dsasmita/magento2-hide-price-not-login`. For version 3.0
it was written anew from its behaviour, without code from these two.

[MIT](LICENSE), Copyright Template Provider 24 UG (haftungsbeschränkt)
