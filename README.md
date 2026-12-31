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
| RSS feeds | for everybody, as soon as any store view hides prices from any group | |
| GraphQL as guest or customer | prices are `null`, options on the wish list have the price `0`; filter, sorting and aggregation too | yes |
| REST as guest or customer, also asynchronous and bulk | yes, in `products-render-info` and `search` | yes |
| REST, SOAP and GraphQL as integration or administrator | no | no |
| Backend, cron, command line | no | no |

Where buying is blocked, the order is refused as well, even if somebody else has filled the cart. This includes the
checkout for several addresses. The customer group and the store view of the cart decide. Integrations, administrators
and the backend can still order for these customers.

When a payment provider calls the shop to complete a cart, the group of its customer counts, not that of a guest. A
refused order throws an error before Magento hands over the payment, and the cart stays as it is. With a provider that
has authorised or taken the money before it calls the shop, the payment is then left without an order. This can only
happen when somebody else has filled the cart, or when the customer group or the settings changed during the payment.

Magento's GraphQL schema does not allow `null` for the prices of options that were chosen for a wish list
(`customizable_options.values.price.value` and `bundle_options.values.price`). For those who may not see prices they are
`0`, which does not mean that the option is free.

### Which store view counts

Usually the one in the address. It gets difficult where a request names another one or none:

| Request of a guest or customer | What decides |
|---|---|
| Adds to a cart or orders | the store view of the cart. In the shop, in GraphQL and at `rest/<code>/V1` Magento first moves the cart to the store view of the request |
| The same, asynchronous or bulk | the store view that the cart has in the database; a new cart gets the one of the request |
| `products-render-info?storeId=` | the store view of the request and the one in `storeId`: if either hides prices, there are none |
| `rest/all/...` without a cart, such as `search` or a new cart | all store views: what any of them hides from the group is hidden |

**Apps and separate frontends that act for guests or customers** should therefore use the code of the store view in the
address, such as `rest/en/V1/...`. At `rest/all` a guest's cart that was created in an open store view keeps working. A
cart created through `rest/all` belongs to no store view, so nothing can be added to it if any store view blocks buying
for guests. Magento itself does not let customers use their cart (`carts/mine`) at `rest/all`, and Magento 2.4.9 lets
nobody add to a cart created there.

An ERP system or a feed that uses an integration token gets prices at every address.

The other product routes of the REST API are not open to guests and customers in Magento anyway. Check that "Allow
Anonymous Guest Access" under Stores > Configuration > Services > Magento Web API is off, otherwise `V1/products`
returns prices to everybody.

## Limits

- **Cart, checkout, orders and their e-mails show prices.** If a group may buy but not see prices, or a customer filled
  the cart in another store view or before the group changed, the price appears there. An asynchronous request about
  carts and orders is checked when it arrives, not when it is worked off.
- **Magento treats a product that cannot be bought like a sold out one.** So where buying is blocked, the product cannot
  be put on the wish list or into the comparison either, unless Magento is set to show products that are out of stock, and
  the product page shows no options to choose from. The prices in the price boxes do not change.
- **Magento 2.4.8 with the built-in page cache** shows customers the pages of guests, with or without this module
  ([issue 40474](https://github.com/magento/magento2/issues/40474)): a customer who may see prices does not get them, but
  nobody sees a hidden one. Use Varnish, the fix from the issue, or Magento 2.4.9.
- **Links for ordering again**, in the list of orders and in the box "Recently Ordered", stay visible where buying is
  blocked. The shop refuses the products.
- **E-mails about price changes** that a customer has subscribed to contain the price.
- **Recently viewed products** are kept in the browser. Prices from the time before logging out can stay there until they
  expire.
- **GraphQL queries sent by GET with the built-in page cache:** Magento does not separate the answers by customer group
  there, so a customer who may see prices can get the answer for guests, without prices. Nobody sees a hidden price. Send
  queries by POST, or use Varnish with the header `X-Magento-Cache-Id`, as Adobe recommends.
- **Other attributes with a price**, such as your own attribute of the type "Price" or the manufacturer's price, are shown
  if you show them on the product page.
- **Other extensions** are covered as far as they use Magento's price boxes, search and cart. Extensions with their own
  search, feeds, structured data (JSON-LD) or ways to sort have to be checked: they can still print prices or sort by
  them.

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
it was written anew from its behaviour. Only what existing shops rely on was kept: the paths, labels and order of the
settings and the name of the module.

[MIT](LICENSE), Copyright Template Provider 24 UG (haftungsbeschränkt)
