<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

/**
 * The settings can differ between store views, and prices and cart can be hidden independently.
 */
final class StoreViewTest extends ShopTestCase
{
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
}
