<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

use PHPUnit\Framework\Attributes\DataProvider;

final class StorefrontTest extends ShopTestCase
{
    private const string TEXT = 'Log in to see prices';

    #[DataProvider('pages')]
    public function test_guest_sees_no_price(string $path, string $price): void
    {
        $response = (new Shop('default'))->get($path);

        self::assertSame(200, $response->status);
        self::assertNoPrices($response);
        self::assertContainsText(self::TEXT, $response->body);
    }

    #[DataProvider('pages')]
    public function test_customer_of_a_hidden_group_sees_no_price(string $path, string $price): void
    {
        $response = self::browserCustomer('hidden@example.com')->get($path);

        self::assertSame(200, $response->status);
        self::assertNoPrices($response);
        self::assertContainsNoText(self::TEXT, $response->body, 'This customer is logged in already.');
    }

    #[DataProvider('pages')]
    public function test_customer_of_another_group_sees_the_price(string $path, string $price): void
    {
        $response = self::browserCustomer('trusted@example.com')->get($path);

        self::assertPrice($price, $response);
        self::assertContainsNoText(self::TEXT, $response->body);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function pages(): iterable
    {
        yield 'category' => ['machines.html', '4622.22'];

        yield 'search' => ['catalogsearch/result/?q=machine', '4622.22'];

        yield 'simple product' => ['simple.html', '4622.22'];

        yield 'configurable product' => ['configurable.html', '5922.22'];

        yield 'bundle product' => ['bundle.html', '7388.88'];

        yield 'grouped product' => ['grouped.html', '7811.11'];

        yield 'downloadable product' => ['downloadable.html', '877.77'];
    }

    /**
     * With the price box of simple products the old price is missing when only a more expensive variant is reduced.
     */
    public function test_configurable_product_keeps_its_own_price_box(): void
    {
        $response = self::browserCustomer('trusted@example.com')->get('configurable.html');

        self::assertContainsText('sly-old-price', $response->body);
    }

    public function test_compare_page_shows_no_price(): void
    {
        // Like the wish list, Magento compares only products that can be bought, so the cart must not be hidden here
        $guest = new Shop('no_price');
        $customer = self::browserCustomer('trusted@example.com', 'no_price');

        foreach ([$guest, $customer] as $shop) {
            $shop->post('catalog/product_compare/add/', ['product' => self::product('simple')->integer('id')]);
        }

        $response = $guest->get('catalog/product_compare/index/');

        self::assertContainsText('Machine simple', $response->body);
        self::assertNoPrices($response);
        self::assertPrice('4622.22', $customer->get('catalog/product_compare/index/'));
    }

    /**
     * @param list<string> $prices visible for a customer of another group
     */
    #[DataProvider('choices')]
    public function test_wishlist_shows_no_price(string $sku, array $prices): void
    {
        $product = self::product($sku);
        $choice = match ($sku) {
            'simple' => ['options' => [$product->integer('options', 0, 'option_id') => $product->integer('options', 0, 'values', 0, 'option_type_id')]],
            'configurable' => ['super_attribute' => [
                $product->integer('extension_attributes', 'configurable_product_options', 0, 'attribute_id') => $product->integer('extension_attributes', 'configurable_product_options', 0, 'values', 1, 'value_index'),
            ]],
            'bundle' => ['bundle_option' => [
                $product->integer('extension_attributes', 'bundle_product_options', 0, 'option_id') => $product->integer('extension_attributes', 'bundle_product_options', 0, 'product_links', 0, 'id'),
            ]],
            default => ['links' => [$product->integer('extension_attributes', 'downloadable_product_links', 0, 'id')]],
        };
        $pages = [];

        foreach (['hidden@example.com', 'trusted@example.com'] as $email) {
            $customer = self::browserCustomer($email, 'no_price');
            $customer->post('wishlist/index/add/', ['product' => $product->integer('id')] + $choice);
            $pages[$email] = $customer->get('wishlist/');
            self::assertContainsText('Machine ' . $sku, $pages[$email]->body);
        }

        self::assertNoPrices($pages['hidden@example.com']);
        self::assertNoPrices(self::browserCustomer('hidden@example.com', 'no_price')->get('customer/section/load/?sections=wishlist,cart'));

        foreach ($prices as $price) {
            self::assertPrice($price, $pages['trusted@example.com']);
        }
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function choices(): iterable
    {
        yield 'simple product with an option' => ['simple', []];

        yield 'configurable product' => ['configurable', ['5888.88']];

        yield 'bundle product' => ['bundle', ['677.77', '7388.88']];

        yield 'downloadable product' => ['downloadable', []];
    }

    #[DataProvider('feeds')]
    public function test_rss_feed_contains_no_price_while_it_is_hidden_from_anybody(string $path): void
    {
        // Magento puts feeds into a cache for everybody, and the address chooses the customer group and the store view
        foreach (['', '?cid=' . Shop::fixtures()->integer('groupIds', 'Trusted')] as $query) {
            foreach (['1', '2'] as $storeId) {
                foreach ([new Shop('open'), self::browserCustomer('trusted@example.com'), new Shop('default')] as $shop) {
                    $response = $shop->get($path . 'store_id/' . $storeId . '/' . $query);

                    self::assertContainsText('Machine simple', $response->body);
                    self::assertNoPrices($response);
                }
            }
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function feeds(): iterable
    {
        yield 'special products' => ['rss/feed/index/type/special_products/'];

        yield 'new products' => ['rss/feed/index/type/new_products/'];
    }

    public function test_rss_feed_contains_prices_when_they_are_hidden_nowhere(): void
    {
        try {
            Shop::hidePrices(false);

            foreach (self::feeds() as [$path]) {
                self::assertPrice('4622.22', (new Shop('default'))->get($path . 'store_id/1/'));
            }
        } finally {
            Shop::hidePrices(true);
        }
    }

    public function test_price_is_no_filter_and_no_sort_order(): void
    {
        $category = (new Shop('default'))->get('machines.html');

        self::assertContainsNoText('price=', $category->body);
        self::assertContainsNoText('<option value="price"', $category->body);
        self::assertContainsText('price=', self::browserCustomer('trusted@example.com')->get('machines.html')->body);
    }

    public function test_price_in_the_address_does_not_filter(): void
    {
        $response = (new Shop('default'))->get('machines.html?price=7000-9000');

        self::assertContainsText('Machine simple', $response->body);
    }

    public function test_price_in_the_address_does_not_sort(): void
    {
        $guest = new Shop('default');

        self::assertSame(
            self::productNames($guest->get('machines.html?product_list_order=price&product_list_dir=asc')),
            self::productNames($guest->get('machines.html?product_list_order=price&product_list_dir=desc')),
        );
    }

    public function test_advanced_search_has_no_price_field(): void
    {
        $guest = new Shop('default');

        $customer = self::browserCustomer('trusted@example.com');

        self::assertContainsNoText('name="price', $guest->get('catalogsearch/advanced/')->body);
        self::assertContainsText('name="price', $customer->get('catalogsearch/advanced/')->body);
        self::assertContainsNoText(
            'Machine downloadable',
            $guest->get('catalogsearch/advanced/result/?price%5Bfrom%5D=8000&price%5Bto%5D=9999')->body,
        );
        self::assertContainsText(
            'Machine downloadable',
            $customer->get('catalogsearch/advanced/result/?price%5Bfrom%5D=8000&price%5Bto%5D=9999')->body,
        );
    }

    public function test_guest_has_no_add_to_cart_button(): void
    {
        self::assertFalse(self::hasCartButton((new Shop('default'))->get('simple.html')));
        self::assertFalse(self::hasCartButton((new Shop('default'))->get('machines.html')));
        self::assertTrue(self::hasCartButton(self::browserCustomer('trusted@example.com')->get('simple.html')));
        self::assertTrue(self::hasCartButton(self::browserCustomer('trusted@example.com')->get('machines.html')));
    }

    public function test_guest_cannot_add_to_the_cart_with_a_form_of_his_own(): void
    {
        $guest = new Shop('default');
        $guest->post('checkout/cart/add/', ['product' => self::product('simple')->integer('id'), 'qty' => 1]);

        self::assertContainsNoText('Machine simple', $guest->get('customer/section/load/?sections=cart')->body);
    }

    public function test_customer_of_another_group_can_add_to_the_cart(): void
    {
        $customer = self::browserCustomer('trusted@example.com');
        $customer->post('checkout/cart/add/', ['product' => self::product('plain')->integer('id'), 'qty' => 1]);

        self::assertContainsText('Machine plain', $customer->get('customer/section/load/?sections=cart')->body);
    }

    private static function product(string $sku): Response
    {
        return Shop::integration()->rest('GET', 'products/' . $sku);
    }

    /**
     * @return list<string>
     */
    private static function productNames(Response $response): array
    {
        preg_match_all('/product-item-link"[^>]*>\s*([^<]+?)\s*</', $response->body, $matches);
        self::assertGreaterThan(1, \count($matches[1]));

        return $matches[1];
    }
}
