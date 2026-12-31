<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

/**
 * REST hides prices from guests and customers, but never from integrations and administrators.
 */
final class RestTest extends ShopTestCase
{
    public const string RENDER_INFO = 'products-render-info?storeId=1&currencyCode=USD&searchCriteria[pageSize]=50';

    /** With this algorithm the answer also counts the products in every range of prices. */
    public const string SEARCH = 'search?searchCriteria[requestName]=quick_search_container'
        . '&searchCriteria[filterGroups][0][filters][0][field]=search_term'
        . '&searchCriteria[filterGroups][0][filters][0][value]=machine'
        . '&searchCriteria[filterGroups][2][filters][0][field]=price_dynamic_algorithm'
        . '&searchCriteria[filterGroups][2][filters][0][value]=auto';

    public function test_render_information_contains_no_price(): void
    {
        foreach ([new Shop('default'), self::apiCustomer('hidden@example.com')] as $shop) {
            $response = $shop->rest('GET', self::RENDER_INFO);

            self::assertSame(200, $response->status, $response->body);
            self::assertContainsText('Machine simple', $response->body);
            self::assertNoPrices($response);
        }

        self::assertPrice('4622.22', self::apiCustomer('trusted@example.com')->rest('GET', self::RENDER_INFO));
    }

    public function test_search_does_not_reveal_prices(): void
    {
        $aggregations = static fn (Shop $shop): array => array_column($shop->rest('GET', self::SEARCH)->list('aggregations', 'buckets'), 'name');

        self::assertNotContains('price_bucket', $aggregations(new Shop('default')));
        self::assertContains('price_bucket', $aggregations(self::apiCustomer('trusted@example.com')));
        self::assertContains('price_bucket', $aggregations(Shop::integration()));
    }

    public function test_price_does_not_filter_the_search(): void
    {
        $filter = '&searchCriteria[filterGroups][1][filters][0][field]=price.from'
            . '&searchCriteria[filterGroups][1][filters][0][value]=8000';
        $hits = static fn (Shop $shop): int => $shop->rest('GET', self::SEARCH . $filter)->integer('total_count');

        self::assertGreaterThan(1, $hits(new Shop('default')));
        self::assertSame(1, $hits(Shop::integration()));
    }

    public function test_integration_and_administrator_get_prices(): void
    {
        foreach ([Shop::integration(), Shop::administrator()] as $shop) {
            self::assertPrice('4711.11', $shop->rest('GET', 'products/simple'));
            self::assertPrice('5811.11', $shop->rest('GET', 'products?searchCriteria[pageSize]=50'));
            self::assertPrice('4622.22', $shop->rest('GET', self::RENDER_INFO));
        }
    }

    public function test_guest_cannot_add_to_the_cart(): void
    {
        $guest = new Shop('default');
        $cartId = $guest->rest('POST', 'guest-carts')->text();
        $response = $guest->rest('POST', 'guest-carts/' . $cartId . '/items', self::item($cartId));

        self::assertSame(400, $response->status, $response->body);
        self::assertSame([], $guest->rest('GET', 'guest-carts/' . $cartId . '/items')->json());
    }

    public function test_customer_of_a_hidden_group_cannot_add_to_the_cart(): void
    {
        $customer = self::apiCustomer('hidden@example.com');
        $cartId = $customer->rest('POST', 'carts/mine')->integer();
        $response = $customer->rest('POST', 'carts/mine/items', self::item($cartId));

        self::assertSame(400, $response->status, $response->body);
    }

    public function test_customer_of_another_group_can_add_to_the_cart(): void
    {
        $customer = self::apiCustomer('trusted@example.com');
        $cartId = $customer->rest('POST', 'carts/mine')->integer();
        $response = $customer->rest('POST', 'carts/mine/items', self::item($cartId));

        self::assertSame(200, $response->status, $response->body);
        self::assertPrice('4411.11', $response);
    }

    public function test_integration_can_fill_a_cart(): void
    {
        $integration = Shop::integration();
        $cartId = $integration->rest('POST', 'carts')->integer();
        $response = $integration->rest('POST', 'carts/' . $cartId . '/items', self::item($cartId));

        self::assertSame(200, $response->status, $response->body);
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(int|string $cartId): array
    {
        return ['cartItem' => ['sku' => 'plain', 'qty' => 1, 'quote_id' => $cartId]];
    }
}
