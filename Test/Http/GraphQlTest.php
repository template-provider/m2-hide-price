<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

use PHPUnit\Framework\Attributes\DataProvider;

final class GraphQlTest extends ShopTestCase
{
    public const string PRICE_RANGE = '{ products(filter: {sku: {eq: "simple"}}) { items { sku price_range {
        minimum_price { regular_price { value } final_price { value } discount { amount_off percent_off } }
        maximum_price { regular_price { value } final_price { value } } } } } }';

    private const string MONEY = '{ amount { value } }';

    #[DataProvider('queries')]
    public function test_guest_gets_no_price(string $query, string $price): void
    {
        $response = (new Shop('default'))->graphQl($query);

        self::assertAnswered($response);
        self::assertNoPrices($response);
    }

    #[DataProvider('queries')]
    public function test_customer_of_a_hidden_group_gets_no_price(string $query, string $price): void
    {
        $response = self::apiCustomer('hidden@example.com')->graphQl($query);

        self::assertAnswered($response);
        self::assertNoPrices($response);
    }

    #[DataProvider('queries')]
    public function test_customer_of_another_group_gets_the_price(string $query, string $price): void
    {
        $response = self::apiCustomer('trusted@example.com')->graphQl($query);

        self::assertAnswered($response);
        self::assertPrice($price, $response);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function queries(): iterable
    {
        $product = static fn (string $sku, string $fields): string => '{ products(filter: {sku: {eq: "' . $sku . '"}}) { items { sku ' . $fields . ' } } }';
        $range = 'price_range { minimum_price { final_price { value } } maximum_price { final_price { value } } }';

        yield 'price range' => [self::PRICE_RANGE, '4622.22'];

        yield 'special price' => [$product('simple', 'special_price'), '4622.22'];

        yield 'tiers' => [$product('simple', 'price_tiers { final_price { value } discount { amount_off } }'), '177.78'];

        yield 'old tiers' => [$product('simple', 'tier_prices { value }'), '4533.33'];

        yield 'old price' => [
            $product('simple', 'price { minimalPrice ' . self::MONEY . ' regularPrice ' . self::MONEY . ' maximalPrice ' . self::MONEY . ' }'),
            '4711.11',
        ];

        yield 'custom option' => [
            $product('simple', '... on CustomizableProductInterface { options { title ... on CustomizableDropDownOption { value { title price } } } }'),
            '455.55',
        ];

        yield 'custom attributes' => [
            $product('plain', 'custom_attributesV2 { items { code ... on AttributeValue { value } } }'),
            '4411.11',
        ];

        yield 'variants' => [
            $product('configurable', '... on ConfigurableProduct { variants { product { sku ' . $range . ' } } } ' . $range),
            '5888.88',
        ];

        yield 'bundle' => [
            $product('bundle', $range . ' ... on BundleProduct { price_details { main_price main_final_price }
                items { options { label price product { sku ' . $range . ' } } } }'),
            '677.77',
        ];

        yield 'fixed product taxes' => [
            $product('simple', 'price_range { minimum_price { final_price { value } fixed_product_taxes { label amount { value } } } }'),
            '4622.22',
        ];

        yield 'grouped' => [
            $product('grouped', '... on GroupedProduct { items { product { sku ' . $range . ' } } } ' . $range),
            '7811.11',
        ];

        yield 'downloadable' => [
            $product('downloadable', $range . ' ... on DownloadableProduct { downloadable_product_links { title price } }'),
            '877.77',
        ];
    }

    /**
     * The prices of these options cannot be null in the schema of Magento.
     */
    public function test_wishlist_contains_no_price_of_an_option(): void
    {
        $product = Shop::integration()->rest('GET', 'products/simple');
        $custom = base64_encode('custom-option/' . $product->integer('options', 0, 'option_id') . '/' . $product->integer('options', 0, 'values', 0, 'option_type_id'));
        $bundle = Shop::integration()->rest('GET', 'products/bundle');
        $selection = base64_encode('bundle/' . $bundle->integer('extension_attributes', 'bundle_product_options', 0, 'option_id') . '/' . $bundle->integer('extension_attributes', 'bundle_product_options', 0, 'product_links', 0, 'id') . '/1');
        $answers = [];

        foreach (['hidden@example.com', 'trusted@example.com'] as $email) {
            $customer = self::apiCustomer($email, 'no_price');
            $wishlist = $customer->graphQl('{ customer { wishlists { id } } }')->integer('data', 'customer', 'wishlists', 0, 'id');
            $answers[$email] = $customer->graphQl('mutation { addProductsToWishlist(wishlistId: ' . $wishlist . ', wishlistItems: [
                {sku: "simple", quantity: 1, selected_options: ["' . $custom . '"]}, {sku: "bundle", quantity: 1, selected_options: ["' . $selection . '"]}
            ]) { user_errors { message } wishlist { items_v2 { items { product { sku }
                customizable_options { label values { label price { value } } }
                ... on BundleWishlistItem { bundle_options { label values { label price } } } } } } } }');
            self::assertAnswered($answers[$email]);
            self::assertContainsText('Engraving', $answers[$email]->body);
            self::assertContainsText('Machine plain', $answers[$email]->body);
        }

        self::assertNoPrices($answers['hidden@example.com']);
        self::assertPrice('455.55', $answers['trusted@example.com']);
        self::assertPrice('677.77', $answers['trusted@example.com']);
    }

    public function test_price_is_no_aggregation(): void
    {
        $query = '{ products(search: "machine") { aggregations { attribute_code } } }';

        self::assertContainsNoText('"price"', (new Shop('default'))->graphQl($query)->body);
        self::assertContainsText('"price"', self::apiCustomer('trusted@example.com')->graphQl($query)->body);
    }

    public function test_price_does_not_filter(): void
    {
        $query = '{ products(search: "machine", filter: {price: {from: "9000", to: "9999"}}) { total_count } }';

        self::assertGreaterThan(1, (new Shop('default'))->graphQl($query)->integer('data', 'products', 'total_count'));
        self::assertSame(1, self::apiCustomer('trusted@example.com')->graphQl($query)->integer('data', 'products', 'total_count'));
    }

    public function test_price_does_not_sort(): void
    {
        // "plain" is the cheapest product, "simple" the oldest one
        $first = static fn (Shop $shop): string => $shop
            ->graphQl('{ products(search: "machine", sort: {price: ASC}) { items { sku } } }')
            ->text('data', 'products', 'items', 0, 'sku');

        self::assertSame('simple', $first(new Shop('default')));
        self::assertSame('plain', $first(self::apiCustomer('trusted@example.com')));
    }

    public function test_guest_cannot_add_to_the_cart(): void
    {
        [$body, $cart] = self::addToCart(new Shop('default'));

        self::assertSame([], $cart, $body);
    }

    public function test_guest_can_add_to_the_cart_of_an_open_store_view(): void
    {
        [$body, $cart] = self::addToCart(new Shop('open'));

        self::assertCount(1, $cart, $body);
    }

    /**
     * @return array{string, array<mixed>}
     */
    private static function addToCart(Shop $shop): array
    {
        $cartId = $shop->graphQl('mutation { createEmptyCart }')->text('data', 'createEmptyCart');
        $response = $shop->graphQl('mutation { addProductsToCart(cartId: "' . $cartId . '", cartItems: [
            {sku: "plain", quantity: 1}]) { cart { items { quantity } } user_errors { code message } } }');
        $cart = $shop->graphQl('{ cart(cart_id: "' . $cartId . '") { items { quantity } } }');

        return [$response->body, $cart->list('data', 'cart', 'items')];
    }

    private static function assertAnswered(Response $response): void
    {
        self::assertContainsNoText('"errors"', $response->body);
        self::assertContainsText('"sku"', $response->body);
    }
}
