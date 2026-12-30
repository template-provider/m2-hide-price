---
name: magento-test
description: Run this module in a real Magento and test it there, for one version or an upgrade. Use to start the test shop, to look at a page or API answer, or when an HTTP or browser test fails.
---

```bash
dev/magento up 2.4.7                                     # install or start; can be repeated
dev/magento test 2.4.7 --filter test_guest_sees_no_price # copies the working copy into the shop, then runs PHPUnit
dev/magento browser 2.4.7
dev/magento compile 2.4.7                                # setup:di:compile
dev/magento run 2.4.7 tail -n 20 var/log/exception.log
dev/magento stop 2.4.7                                   # "destroy" also deletes the data
```

- `test` installs the module from the working copy. No reinstallation is necessary, except after a change of
  `dev/fixtures.php`: `dev/magento run <target> rm .shop-installed`, then `up`.
- Customers `hidden@example.com`, `trusted@example.com` and `moving@example.com`, administrator `admin`, password
  `Password-123`. Guests and the group "Hidden" see no prices.
- Store views: `default` hides both, `open` nothing, `no_cart` only the cart, `no_price` only the price.
- Prices are unique, for example 4622.22 for `simple`. `assertNoPrices()` searches the whole answer for all of them. A new
  product or price goes into `dev/fixtures.php` and into `ShopTestCase::PRICES`.
- A test that something is hidden needs a counterpart that it is visible for `trusted@example.com`. Otherwise an error page
  passes as well.

Upgrade from an old release: replace `vendor/template-provider/m2-hide-price` in the shop with the files of the old tag,
run `bin/magento setup:upgrade`, look at a page, then `dev/magento test` installs the working copy again.
