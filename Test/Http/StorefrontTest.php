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
        $response = (new Shop())->get($path);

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

    public function test_configurable_product_keeps_its_own_price_box(): void
    {
        $response = self::browserCustomer('trusted@example.com')->get('machines.html');

        // only the price template of configurable products has this label
        self::assertContainsText('As low as', $response->body);
    }

    public function test_compare_page_shows_no_price(): void
    {
        // Like the wish list, Magento compares only products that can be bought, so the cart must not be hidden here
        $guest = new Shop('no_price');
        $guest->post('catalog/product_compare/add/', ['product' => self::productId('simple')]);

        $response = $guest->get('catalog/product_compare/index/');

        self::assertContainsText('Machine simple', $response->body);
        self::assertNoPrices($response);
    }

    public function test_wishlist_shows_no_price(): void
    {
        $customer = self::browserCustomer('hidden@example.com', 'no_price');
        $customer->post('wishlist/index/add/', ['product' => self::productId('simple')]);

        $response = $customer->get('wishlist/');

        self::assertContainsText('Machine simple', $response->body);
        self::assertNoPrices($response);
        self::assertNoPrices($customer->get('customer/section/load/?sections=wishlist,cart'));
    }

    public function test_rss_feed_of_special_products_contains_no_price(): void
    {
        $response = (new Shop())->get('rss/feed/index/type/special_products/store_id/1/');

        self::assertContainsText('Machine simple', $response->body);
        self::assertNoPrices($response);
    }

    public function test_price_is_no_filter_and_no_sort_order(): void
    {
        $category = (new Shop())->get('machines.html');

        self::assertContainsNoText('price=', $category->body);
        self::assertContainsNoText('<option value="price"', $category->body);
        self::assertContainsText('price=', self::browserCustomer('trusted@example.com')->get('machines.html')->body);
    }

    public function test_price_in_the_address_does_not_filter(): void
    {
        $response = (new Shop())->get('machines.html?price=7000-9000');

        self::assertContainsText('Machine simple', $response->body);
    }

    public function test_price_in_the_address_does_not_sort(): void
    {
        $guest = new Shop();

        self::assertSame(
            self::productNames($guest->get('machines.html?product_list_order=price&product_list_dir=asc')),
            self::productNames($guest->get('machines.html?product_list_order=price&product_list_dir=desc')),
        );
    }

    public function test_advanced_search_has_no_price_field(): void
    {
        $guest = new Shop();

        self::assertContainsNoText('name="price', $guest->get('catalogsearch/advanced/')->body);
        self::assertContainsNoText(
            'Machine downloadable',
            $guest->get('catalogsearch/advanced/result/?price%5Bfrom%5D=8000&price%5Bto%5D=9000')->body,
        );
    }

    public function test_guest_has_no_add_to_cart_button(): void
    {
        self::assertFalse(self::hasCartButton((new Shop())->get('simple.html')));
        self::assertFalse(self::hasCartButton((new Shop())->get('machines.html')));
        self::assertTrue(self::hasCartButton(self::browserCustomer('trusted@example.com')->get('simple.html')));
        self::assertTrue(self::hasCartButton(self::browserCustomer('trusted@example.com')->get('machines.html')));
    }

    public function test_guest_cannot_add_to_the_cart_with_a_form_of_his_own(): void
    {
        $guest = new Shop();
        $guest->post('checkout/cart/add/', ['product' => self::productId('simple'), 'qty' => 1]);

        self::assertContainsNoText('Machine simple', $guest->get('customer/section/load/?sections=cart')->body);
    }

    public function test_customer_of_another_group_can_add_to_the_cart(): void
    {
        $customer = self::browserCustomer('trusted@example.com');
        $customer->post('checkout/cart/add/', ['product' => self::productId('plain'), 'qty' => 1]);

        self::assertContainsText('Machine plain', $customer->get('customer/section/load/?sections=cart')->body);
    }

    private static function productId(string $sku): int
    {
        return Shop::integration()->rest('GET', 'products/' . $sku)->integer('id');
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
