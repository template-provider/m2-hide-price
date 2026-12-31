# Hide Price for Magento 2

A small, public Magento 2 module that hides prices and the cart from guests or chosen customer groups. This file is for
humans and agents. The [README](README.md) says what users can expect.

## Rules

- The repository is public. No customer names, internal hosts, addresses or credentials, also not in tests and commits.
- Paths and values of the settings under `catalog/available/*` stay compatible: shops have stored them.
- Never weaken or skip a check to get it green. An exception stands at its one place with a reason.
- Push, tag and release only when the owner asks for it.

## Commands

```bash
composer install
dev/magento up          # start the test shop (Magento 2.4.9, PHP 8.5); the first time takes 10 to 30 minutes
composer check          # static checks and unit tests, before every commit; about a minute
composer qa             # everything on every supported version; more than an hour
composer fix            # repair what the tools can repair
dev/magento test        # HTTP tests against the running shop
dev/magento stop        # stop the shop, keep its data
```

`dev/magento <command> 2.4.7` uses another version; without arguments it lists all. At most 4 threads.

[dev/thresholds.json](dev/thresholds.json) holds the line coverage and the mutation score that the classes with logic have
reached. When a test improves them, raise the numbers; `dev/ratchet.sh` keeps them from going down.

## Structure

| Path | Content |
|---|---|
| `Model/Access.php` | the one place that decides: may this viewer see prices, may he buy |
| `Model/Viewer/` | who is looking: `StorefrontViewer`, `ApiViewer`, and `UnrestrictedViewer` for backend, cron and command line |
| `Model/Settings.php` | reads the settings |
| `Model/AmountEraser.php` | removes amounts from JSON, arrays and objects |
| `Plugin/`, `Observer/` | connect Magento with these classes, one class per place, without decisions of their own |
| `etc/<area>/di.xml` | chooses the viewer and plugins of the area |
| `Test/Unit` | logic, without Magento running |
| `Test/Http` | requests to a real shop; every price of the catalog is unique, so a test finds it anywhere in the answer |
| `Test/Http/CartTest.php` | asynchronous requests, for which it also runs the consumer, and orders |
| `Test/Http/StoreScopeTest.php` | which store view decides, above all at `rest/all`, which has none |
| `Test/Browser` | what only the scripts of the shop show |
| `dev/` | the test shop; `dev/fixtures.php` creates its catalog, customers and store views |

## Code

- Strict types, constructor injection, plugins instead of preferences, no ObjectManager.
- A new place that shows prices asks `Access` and gets a line in the README table and an HTTP test.
- A decision about a customer must be made while the request runs. Cron, consumers and the backend are never restricted.
- A hidden button must not change prices. Magento asks for both with `isSalable()`, see `Model/PriceCalculation`.
- On the storefront the customer group comes from the HTTP context, because the page cache varies by it.
- Classes of optional modules (GraphQL, Bundle, ConfigurableProduct, Downloadable) appear only in XML, never as a type in PHP.
- The module must run on PHP 8.3: no newer syntax.
- Comments say why, not what.

## Commits

Conventional Commits, English, the reason in the body. Changes that users notice go into the [changelog](CHANGELOG.md).
