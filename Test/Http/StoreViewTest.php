<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

use PHPUnit\Framework\Attributes\TestWith;

/**
 * The settings can differ between store views, and prices and cart can be hidden independently.
 */
final class StoreViewTest extends ShopTestCase
{
    private const string COMPARE_BUTTON = '/<button type="submit" class="action tocart primary"/';

    public function test_nothing_is_hidden_where_the_settings_are_off(): void
    {
        $guest = new Shop('open');

        foreach (['simple.html' => '4622.22', 'machines.html' => '4622.22', 'configurable.html' => '5811.11'] as $path => $price) {
            self::assertPrice($price, $guest->get($path));
        }

        self::assertTrue(self::hasCartButton($guest->get('simple.html')));
        self::assertPrice('4622.22', $guest->graphQl(GraphQlTest::PRICE_RANGE));
        self::assertPrice('4622.22', $guest->rest('GET', str_replace('storeId=1', 'storeId=2', RestTest::RENDER_INFO)));
    }

    public function test_price_stays_visible_when_only_the_cart_is_hidden(): void
    {
        $guest = new Shop('no_cart');

        foreach (['simple.html' => '4622.22', 'machines.html' => '4622.22', 'configurable.html' => '5811.11'] as $path => $price) {
            $response = $guest->get($path);
            self::assertPrice($price, $response);
            self::assertFalse(self::hasCartButton($response));
        }
    }

    /**
     * Magento leaves out variants that cannot be bought when it calculates prices.
     */
    #[TestWith(['simple.html'])]
    #[TestWith(['configurable.html'])]
    #[TestWith(['reduced.html'])]
    #[TestWith(['leftover.html'])]
    #[TestWith(['bundle.html'])]
    #[TestWith(['set.html'])]
    #[TestWith(['grouped.html'])]
    #[TestWith(['downloadable.html'])]
    #[TestWith(['machines.html'])]
    public function test_prices_are_the_same_with_and_without_the_cart(string $path): void
    {
        $expected = self::priceBoxesIn((new Shop('open'))->get($path));

        self::assertNotSame([], $expected);
        self::assertSame($expected, self::priceBoxesIn((new Shop('no_cart'))->get($path)));
    }

    public function test_cart_stays_usable_when_only_the_price_is_hidden(): void
    {
        $response = (new Shop('no_price'))->get('simple.html');

        self::assertNoPrices($response);
        self::assertTrue(self::hasCartButton($response));
    }

    public function test_text_may_contain_a_link_but_no_script(): void
    {
        $response = (new Shop('no_price'))->get('simple.html');

        self::assertContainsText('<a href="/customer/account/login">Log in</a>', $response->body);
        self::assertContainsNoText('<script>alert("text")', $response->body);
    }

    public function test_sold_out_variant_does_not_count(): void
    {
        foreach (['open', 'no_cart'] as $storeCode) {
            $response = (new Shop($storeCode))->get('leftover.html');

            self::assertPrice('5633.33', $response);
            self::assertContainsNoText('data-price-amount="5611.11"', $response->body, $storeCode);
            self::assertContainsNoText('sly-old-price', $response->body, $storeCode);
        }
    }

    public function test_button_is_hidden_everywhere_when_only_the_cart_is_hidden(): void
    {
        $customer = self::browserCustomer('hidden@example.com', 'open');
        $productId = Shop::integration()->rest('GET', 'products/plain')->integer('id');
        $customer->post('wishlist/index/add/', ['product' => $productId]);
        $customer->post('wishlist/index/add/', ['product' => Shop::integration()->rest('GET', 'products/configurable')->integer('id')]);
        self::assertContainsText('data-role="all-tocart"', $customer->get('wishlist/')->body);
        self::assertContainsNoText('data-role="all-tocart"', $customer->in('no_cart')->get('wishlist/')->body);
        $customer->post('catalog/product_compare/add/', ['product' => $productId]);

        foreach (['plain.html', 'configurable.html', 'machines.html', 'wishlist/'] as $path) {
            $open = $customer->get($path);
            $blocked = $customer->in('no_cart')->get($path);

            self::assertPrice('configurable.html' === $path ? '5811.11' : '4411.11', $blocked);
            self::assertTrue(self::hasCartButton($open), $path);
            self::assertFalse(self::hasCartButton($blocked), $path);
        }

        // this button has no title; Magento leaves out products that cannot be bought
        self::assertMatchesRegularExpression(self::COMPARE_BUTTON, $customer->get('catalog/product_compare/index/')->body);
        self::assertDoesNotMatchRegularExpression(self::COMPARE_BUTTON, $customer->in('no_cart')->get('catalog/product_compare/index/')->body);
    }

    /**
     * Amount and type of each price, without the form for the options, which only appears with the button. The form of a
     * grouped product stays, because it lists the products.
     *
     * @return list<string>
     */
    private static function priceBoxesIn(Response $response): array
    {
        $html = str_contains($response->body, 'table-wrapper grouped') ? $response->body : preg_replace('/<form[^>]*id="product_addtocart_form".*?<\/form>/s', '', $response->body) ?? '';
        preg_match_all('/data-price-amount="[^"]*"\s+data-price-type="[^"]*"|sly-old-price|prices-tier|price-(?:from|to)\b/', $html, $matches);

        return $matches[0];
    }
}
