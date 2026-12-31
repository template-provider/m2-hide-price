<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * The ways around the check when a product is added: requests that Magento works off later, when nobody knows any more
 * who has sent them, and carts that somebody else has filled.
 */
final class CartTest extends ShopTestCase
{
    private const array ADDRESS = [
        'firstname' => 'Ada',
        'lastname' => 'Guest',
        'street' => ['Main Street 1'],
        'city' => 'Austin',
        'region_id' => 57,
        'postcode' => '78701',
        'country_id' => 'US',
        'telephone' => '555',
        'email' => 'guest@example.com',
    ];

    private const array PAYMENT = ['email' => 'guest@example.com', 'paymentMethod' => ['method' => 'checkmo']];

    #[DataProvider('kinds')]
    public function test_guest_cannot_add_to_the_cart_later(string $kind): void
    {
        $guest = new Shop('default');
        $cartId = $guest->rest('POST', 'guest-carts')->text();
        $response = 'async/' === $kind
            ? $guest->rest('POST', 'guest-carts/' . $cartId . '/items', self::item($cartId), $kind)
            : $guest->rest('POST', 'guest-carts/byCartId/items', [['cartId' => $cartId] + self::item($cartId)], $kind);
        Shop::runConsumer();

        self::assertSame([], $guest->rest('GET', 'guest-carts/' . $cartId . '/items')->json());
        self::assertSame(400, $response->status, $response->body);
    }

    #[DataProvider('kinds')]
    public function test_customer_of_a_hidden_group_cannot_add_to_the_cart_later(string $kind): void
    {
        $customer = self::apiCustomer('hidden@example.com');
        $cartId = $customer->rest('POST', 'carts/mine')->integer();
        $before = $customer->rest('GET', 'carts/mine/items')->json();
        $response = $customer->rest('POST', 'carts/mine/items', 'async/' === $kind ? self::item($cartId) : [self::item($cartId)], $kind);
        Shop::runConsumer();

        self::assertSame($before, $customer->rest('GET', 'carts/mine/items')->json());
        self::assertSame(400, $response->status, $response->body);
    }

    #[DataProvider('kinds')]
    public function test_guest_of_an_open_store_view_can_add_to_the_cart_later(string $kind): void
    {
        $guest = new Shop('open');
        $cartId = $guest->rest('POST', 'guest-carts')->text();
        $response = 'async/' === $kind
            ? $guest->rest('POST', 'guest-carts/' . $cartId . '/items', self::item($cartId), $kind)
            : $guest->rest('POST', 'guest-carts/byCartId/items', [['cartId' => $cartId] + self::item($cartId)], $kind);
        Shop::runConsumer();

        self::assertSame(202, $response->status, $response->body);
        self::assertPrice('4411.11', $guest->rest('GET', 'guest-carts/' . $cartId . '/items'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function kinds(): iterable
    {
        yield 'asynchronous' => ['async/'];

        yield 'bulk' => ['async/bulk/'];
    }

    public function test_integration_and_administrator_can_fill_a_cart_later(): void
    {
        foreach ([Shop::integration(), Shop::administrator()] as $shop) {
            $cartId = $shop->rest('POST', 'carts')->integer();
            $response = $shop->rest('POST', 'carts/' . $cartId . '/items', self::item($cartId), 'async/');
            Shop::runConsumer();

            self::assertSame(202, $response->status, $response->body);
            self::assertPrice('4411.11', $shop->rest('GET', 'carts/' . $cartId . '/items'));
        }
    }

    public function test_guest_can_still_do_other_things_later(): void
    {
        $response = (new Shop('default'))->rest('POST', 'customers/isEmailAvailable', ['customerEmail' => 'new@example.com'], 'async/');

        self::assertSame(202, $response->status, $response->body);
    }

    public function test_guest_cannot_order_what_an_integration_has_put_into_the_cart(): void
    {
        $guest = new Shop('default');
        [$cartId, $quoteId] = self::filledCart($guest);

        foreach (['', 'async/'] as $kind) {
            foreach ([['POST', 'payment-information'], ['PUT', 'order']] as [$method, $step]) {
                $response = $guest->rest($method, 'guest-carts/' . $cartId . '/' . $step, self::PAYMENT, $kind);

                self::assertSame(400, $response->status, $kind . $step . ' ' . $response->body);
            }
        }

        Shop::runConsumer();
        self::assertTrue(Shop::integration()->rest('GET', 'carts/' . $quoteId)->json('is_active'));
    }

    public function test_integration_can_order_for_a_guest_who_cannot(): void
    {
        [, $quoteId] = self::filledCart(new Shop('default'));
        $integration = Shop::integration();
        $order = $integration->rest('PUT', 'carts/' . $quoteId . '/order', ['paymentMethod' => ['method' => 'checkmo']]);

        self::assertSame(200, $order->status, $order->body);
        self::assertPrice('4411.11', $integration->rest('GET', 'orders/' . $order->integer()));
    }

    public function test_guest_of_an_open_store_view_can_order(): void
    {
        $guest = new Shop('open');
        [$cartId] = self::filledCart($guest);
        $response = $guest->rest('POST', 'guest-carts/' . $cartId . '/payment-information', self::PAYMENT);

        self::assertSame(200, $response->status, $response->body);
    }

    #[TestWith([''])]
    #[TestWith(['async/'])]
    public function test_integration_can_order_for_a_blocked_customer(string $kind): void
    {
        $cartId = self::customerCart('hidden@example.com');
        $before = self::countOrders('hidden@example.com');
        // Magento 2.4.8 loses the id in the path of an asynchronous request, with or without this module
        $body = ['cartId' => $cartId, 'paymentMethod' => ['method' => 'checkmo']];
        $response = Shop::integration()->rest('PUT', 'carts/' . $cartId . '/order', $body, $kind);
        Shop::runConsumer();

        self::assertSame('' === $kind ? 200 : 202, $response->status, $response->body);
        self::assertSame(1, self::countOrders('hidden@example.com') - $before);
        self::assertSame(4416.11, self::lastOrder('hidden@example.com'));
    }

    #[TestWith(['crontab'])]
    #[TestWith(['global'])]
    public function test_cron_and_command_line_can_order_for_a_blocked_customer(string $area): void
    {
        [$exitCode, $message] = Shop::placeOrder($area, self::customerCart('hidden@example.com'));

        self::assertSame(0, $exitCode, $message);
        self::assertSame(4416.11, self::lastOrder('hidden@example.com'));
    }

    #[TestWith(['hidden@example.com', false])]
    #[TestWith(['trusted@example.com', true])]
    public function test_ordering_again_follows_the_same_rule(string $email, bool $isAllowed): void
    {
        [$exitCode, $orderId] = Shop::placeOrder('crontab', self::customerCart($email));
        self::assertSame(0, $exitCode, $orderId);

        $browser = self::browserCustomer($email);
        $browser->post('sales/order/reorder/order_id/' . $orderId . '/', []);
        $customer = self::apiCustomer($email);
        $items = $customer->rest('GET', 'carts/mine/items')->list();

        self::assertSame($isAllowed, isset($items[0]));

        if ($isAllowed) {
            $customer->rest('DELETE', 'carts/mine/items/' . $customer->rest('GET', 'carts/mine/items')->integer(0, 'item_id'));
        }
    }

    /**
     * Guests are blocked in this store view, but the customer of the cart counts.
     */
    public function test_payment_provider_can_complete_the_cart_of_an_allowed_customer(): void
    {
        [$exitCode, $message] = Shop::placeOrder('frontend', self::customerCart('trusted@example.com'));
        self::assertSame(0, $exitCode, $message);

        $cartId = self::customerCart('hidden@example.com');
        [$exitCode, $message] = Shop::placeOrder('frontend', $cartId);
        self::assertSame(1, $exitCode);
        self::assertSame('You can not order these products.', $message);

        // the cart is not lost, the shop can still make an order of it
        [$exitCode, $message] = Shop::placeOrder('crontab', $cartId);
        self::assertSame(0, $exitCode, $message);
    }

    public function test_customer_who_was_unblocked_can_order_the_cart_from_before(): void
    {
        $email = 'moving@example.com';
        self::moveTo('Hidden');
        self::customerCart($email);
        self::moveTo('Trusted');
        $order = self::apiCustomer($email)->rest('PUT', 'carts/mine/order', ['paymentMethod' => ['method' => 'checkmo']]);
        self::assertSame(200, $order->status, $order->body);

        self::moveTo('Hidden');
        $cartId = self::customerCart($email);
        self::moveTo('Trusted');
        [$exitCode, $message] = Shop::placeOrder('frontend', $cartId);
        self::assertSame(0, $exitCode, $message);
    }

    public function test_administrator_can_order_for_a_blocked_customer_in_the_backend(): void
    {
        $email = 'hidden@example.com';
        $customerId = self::apiCustomer($email)->rest('GET', 'customers/me')->integer('id');
        $productId = Shop::integration()->rest('GET', 'products/plain')->integer('id');
        $before = self::countOrders($email);
        $address = array_diff_key(self::ADDRESS, ['email' => null]);
        $order = ['currency' => 'USD', 'account' => ['email' => $email, 'group_id' => Shop::fixtures()->integer('groupIds', 'Hidden')]];
        $backend = Shop::backendUser();
        $backend->backend('sales/order_create/index?customer_id=' . $customerId . '&store_id=1');
        $common = ['customer_id' => $customerId, 'store_id' => 1, 'json' => 1];
        $items = $backend->backend('sales/order_create/loadBlock/block/items', $common + ['item' => [$productId => ['qty' => 1]]]);
        self::assertPrice('4411.11', $items);
        $backend->backend('sales/order_create/loadBlock/block/shipping_method', $common + [
            'order' => $order + ['billing_address' => $address, 'shipping_address' => $address],
            'collect_shipping_rates' => 1,
        ]);
        $backend->backend('sales/order_create/loadBlock/block/totals', $common + ['order' => ['shipping_method' => 'flatrate_flatrate']]);
        $saved = $backend->backend('sales/order_create/save', $common + ['order' => $order, 'payment' => ['method' => 'checkmo']]);

        self::assertContainsText('You created the order.', $saved->body);
        self::assertSame(1, self::countOrders($email) - $before);
        self::assertSame(4416.11, self::lastOrder($email));
    }

    /**
     * Orders for several addresses have a checkout of their own in Magento.
     */
    #[TestWith(['hidden@example.com', 0])]
    #[TestWith(['trusted@example.com', 1])]
    public function test_checkout_with_several_addresses_follows_the_same_rule(string $email, int $newOrders): void
    {
        $customer = self::apiCustomer($email);
        $addressId = self::saveAddress($customer);
        $cartId = $customer->rest('POST', 'carts/mine')->integer();
        $itemId = Shop::integration()->rest('POST', 'carts/' . $cartId . '/items', self::item($cartId))->integer('item_id');
        $before = self::countOrders($email);

        $browser = self::browserCustomer($email);
        $browser->get('multishipping/checkout/addresses/');
        $shipping = $browser->post('multishipping/checkout/addressesPost/', [
            'continue' => '1',
            'ship' => [[$itemId => ['qty' => 1, 'address' => $addressId]]],
        ]);
        self::assertSame(1, preg_match('/name="shipping_method\[(\d+)\]"/', $shipping->body, $match), 'No shipping method to choose');
        $browser->post('multishipping/checkout/shippingPost/', ['shipping_method' => [$match[1] => 'flatrate_flatrate']]);
        $overview = $browser->post('multishipping/checkout/overview/', ['payment' => ['method' => 'checkmo']]);
        self::assertContainsText('overviewPost', $overview->body);
        $browser->post('multishipping/checkout/overviewPost/', []);

        self::assertSame($newOrders, self::countOrders($email) - $before);

        if (0 === $newOrders) {
            $customer->rest('DELETE', 'carts/mine/items/' . $itemId);
        }
    }

    private static function moveTo(string $group): void
    {
        $account = self::apiCustomer('moving@example.com')->rest('GET', 'customers/me');
        $customerId = $account->integer('id');
        $customer = $account->list();
        $customer['group_id'] = Shop::fixtures()->integer('groupIds', $group);
        $response = Shop::integration()->rest('PUT', 'customers/' . $customerId, ['customer' => $customer]);
        self::assertSame(200, $response->status, $response->body);
    }

    /**
     * An integration fills the cart of a customer until it needs only the order.
     */
    private static function customerCart(string $email): int
    {
        $integration = Shop::integration();
        $customerId = self::apiCustomer($email)->rest('GET', 'customers/me')->integer('id');
        $cartId = $integration->rest('POST', 'customers/' . $customerId . '/carts')->integer();

        self::assertPrice('4411.11', $integration->rest('POST', 'carts/' . $cartId . '/items', self::item($cartId)));
        $address = ['email' => $email] + self::ADDRESS;
        $shipping = $integration->rest('POST', 'carts/' . $cartId . '/shipping-information', ['addressInformation' => [
            'shipping_address' => $address,
            'billing_address' => $address,
            'shipping_method_code' => 'flatrate',
            'shipping_carrier_code' => 'flatrate',
        ]]);
        self::assertSame(200, $shipping->status, $shipping->body);
        $payment = $integration->rest('PUT', 'carts/' . $cartId . '/selected-payment-method', ['method' => ['method' => 'checkmo']]);
        self::assertSame(200, $payment->status, $payment->body);

        return $cartId;
    }

    private static function lastOrder(string $email): mixed
    {
        return Shop::integration()->rest('GET', 'orders?' . http_build_query(['searchCriteria' => [
            'pageSize' => 1,
            'filterGroups' => [['filters' => [['field' => 'customer_email', 'value' => $email]]]],
            'sortOrders' => [['field' => 'entity_id', 'direction' => 'DESC']],
        ]]))->json('items', 0, 'grand_total');
    }

    private static function saveAddress(Shop $customer): int
    {
        $data = $customer->rest('GET', 'customers/me')->list();
        $address = array_diff_key(self::ADDRESS, ['email' => null, 'region_id' => null]);
        $data['addresses'] = [$address + ['region' => ['region_id' => 57], 'default_shipping' => true, 'default_billing' => true]];

        return $customer->rest('PUT', 'customers/me', ['customer' => $data])->integer('addresses', 0, 'id');
    }

    private static function countOrders(string $email): int
    {
        return Shop::integration()->rest('GET', 'orders?' . http_build_query([
            'searchCriteria' => ['pageSize' => 1, 'filterGroups' => [['filters' => [['field' => 'customer_email', 'value' => $email]]]]],
        ]))->integer('total_count');
    }

    /**
     * A cart that needs only an order.
     *
     * @return array{string, int}
     */
    private static function filledCart(Shop $guest): array
    {
        $integration = Shop::integration();
        $cartId = $guest->rest('POST', 'guest-carts')->text();
        $quoteId = $guest->rest('GET', 'guest-carts/' . $cartId)->integer('id');
        $added = $integration->rest('POST', 'carts/' . $quoteId . '/items', self::item($quoteId));
        self::assertSame(200, $added->status, $added->body);

        $shipping = $guest->rest('POST', 'guest-carts/' . $cartId . '/shipping-information', ['addressInformation' => [
            'shipping_address' => self::ADDRESS,
            'billing_address' => self::ADDRESS,
            'shipping_method_code' => 'flatrate',
            'shipping_carrier_code' => 'flatrate',
        ]]);
        self::assertSame(200, $shipping->status, $shipping->body);

        return [$cartId, $quoteId];
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(int|string $cartId): array
    {
        return ['cartItem' => ['sku' => 'plain', 'qty' => 1, 'quote_id' => $cartId]];
    }
}
