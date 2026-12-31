<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * The settings can belong to a single store view, but an address can name another one or, as rest/all does, none.
 */
final class StoreScopeTest extends ShopTestCase
{
    #[DataProvider('carts')]
    public function test_store_view_of_the_cart_decides_for_guests(string $kind, string $cartStore, string $store, bool $isAllowed): void
    {
        $cartId = (new Shop($cartStore))->rest('POST', 'guest-carts')->text();
        $item = self::item($cartId);
        $response = 'async/bulk/' === $kind
            ? (new Shop($store))->rest('POST', 'guest-carts/byCartId/items', [['cartId' => $cartId] + $item], $kind)
            : (new Shop($store))->rest('POST', 'guest-carts/' . $cartId . '/items', $item, $kind);
        Shop::runConsumer();

        self::assertSame($isAllowed ? ('' === $kind ? 200 : 202) : 400, $response->status, $response->body);
        self::assertSame($isAllowed, [] !== (new Shop($cartStore))->rest('GET', 'guest-carts/' . $cartId . '/items')->json());
    }

    /**
     * @return iterable<string, array{string, string, string, bool}> kind, store view of the cart and of the request
     */
    public static function carts(): iterable
    {
        foreach (['', 'async/', 'async/bulk/'] as $kind) {
            yield $kind . ' all, new cart' => [$kind, 'all', 'all', false];

            yield $kind . ' all, cart of a blocked store view' => [$kind, 'default', 'all', false];

            yield $kind . ' all, cart of an open store view' => [$kind, 'open', 'all', true];
        }

        // Magento moves the cart to the store view of the request, also its prices
        yield 'cart moves to a blocked store view' => ['', 'open', 'default', false];

        yield 'cart moves to an open store view' => ['', 'default', 'open', true];

        // ... but not when the request is worked off later
        yield 'cart stays in a blocked store view' => ['async/', 'default', 'open', false];

        yield 'cart stays in a blocked store view, bulk' => ['async/bulk/', 'default', 'open', false];

        yield 'cart stays in an open store view' => ['async/', 'open', 'default', true];
    }

    public function test_customer_without_a_store_view(): void
    {
        $hidden = self::apiCustomer('hidden@example.com')->in('all');
        $trusted = self::apiCustomer('trusted@example.com')->in('all');

        self::assertNoPrices($hidden->rest('GET', RestTest::RENDER_INFO));
        self::assertPrice('4622.22', $trusted->rest('GET', RestTest::RENDER_INFO));

        // Magento's own rule, on which the README relies
        self::assertSame(401, $trusted->rest('POST', 'carts/mine')->status);
    }

    public function test_integration_and_administrator_are_free_without_a_store_view(): void
    {
        foreach ([Shop::integration('all'), Shop::administrator('all')] as $shop) {
            $cartId = $shop->in('default')->rest('POST', 'carts')->integer();
            self::assertPrice('4411.11', $shop->rest('POST', 'carts/' . $cartId . '/items', self::item($cartId)));

            $cartId = $shop->rest('POST', 'carts')->integer();
            $response = $shop->rest('POST', 'carts/' . $cartId . '/items', self::item($cartId));

            // Magento 2.4.9 lets nobody fill a cart without a store view, with or without this module
            if (!str_contains($response->body, 'ValidateProductWebsiteAssignment->validateWebsiteAssignment')) {
                self::assertPrice('4411.11', $response);
            }

            self::assertPrice('4622.22', $shop->rest('GET', RestTest::RENDER_INFO));
        }
    }

    /**
     * Store 1 is blocked, store 2 is open.
     */
    #[TestWith(['all', 1, false])]
    #[TestWith(['all', 2, false])]
    #[TestWith(['all', 0, false])]
    #[TestWith(['open', 1, false])]
    #[TestWith(['open', 0, false])]
    #[TestWith(['default', 2, false])]
    #[TestWith(['open', 2, true])]
    public function test_render_information_respects_the_request_and_the_parameter(string $store, int $storeId, bool $isVisible): void
    {
        $response = (new Shop($store))->rest('GET', str_replace('storeId=1', 'storeId=' . $storeId, RestTest::RENDER_INFO));

        self::assertSame($isVisible, [] !== self::pricesIn($response));
        self::assertPrice('4622.22', self::apiCustomer('trusted@example.com')->rest('GET', RestTest::RENDER_INFO));
    }

    /**
     * Magento has no search index without a store view, so dev/magento adds one. The integration, whose filter works, finds
     * nothing: this index has no prices for store 0.
     */
    public function test_search_without_a_store_view_reveals_no_price(): void
    {
        $search = 'search?searchCriteria[requestName]=advanced_search_container'
            . '&searchCriteria[filterGroups][0][filters][0][field]=name'
            . '&searchCriteria[filterGroups][0][filters][0][value]=machine';
        $filter = '&searchCriteria[filterGroups][1][filters][0][field]=price.from'
            . '&searchCriteria[filterGroups][1][filters][0][value]=8000';
        $hits = static fn (Shop $shop, string $path): int => $shop->rest('GET', $path)->integer('total_count');
        $guest = new Shop('all');

        self::assertGreaterThan(1, $hits($guest, $search));
        self::assertSame($hits($guest, $search), $hits($guest, $search . $filter));
        self::assertSame(0, $hits(Shop::integration('all'), $search . $filter));
    }

    public function test_store_view_in_the_parameters_does_not_help_the_search(): void
    {
        $response = (new Shop('default'))->rest('GET', RestTest::SEARCH . '&___store=open');

        self::assertGreaterThan(1, $response->integer('total_count'));
        self::assertContainsNoText('price_bucket', $response->body);
    }

    public function test_other_ways_to_name_a_store_view_do_not_help(): void
    {
        self::assertNoPrices((new Shop('admin'))->graphQl(GraphQlTest::PRICE_RANGE));
        self::assertNoPrices((new Shop('all'))->graphQl(GraphQlTest::PRICE_RANGE));

        $guest = new Shop('default');
        $guest->get('?___store=open');
        self::assertNoPrices($guest->rest('GET', RestTest::RENDER_INFO . '&___store=open&store_id=2'));
        self::assertNoPrices($guest->get('simple.html?___store=open'));
        self::assertNoPrices($guest->graphQl(GraphQlTest::PRICE_RANGE));
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(int|string $cartId): array
    {
        return ['cartItem' => ['sku' => 'plain', 'qty' => 1, 'quote_id' => $cartId]];
    }
}
