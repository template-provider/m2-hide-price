<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

use PHPUnit\Framework\Attributes\TestWith;

final class PageCacheTest extends ShopTestCase
{
    private const string CACHE = 'x-magento-cache-debug';

    /**
     * The price, or the hiding of it, must not get from one group to the next through the cache.
     */
    #[TestWith(['simple.html'])]
    #[TestWith(['configurable.html'])]
    #[TestWith(['machines.html'])]
    public function test_cached_pages_are_separate_for_every_group(string $path): void
    {
        $path .= '?cache=' . bin2hex(random_bytes(4));
        $visitors = [
            'trusted' => self::browserCustomer('trusted@example.com'),
            'guest' => new Shop('default'),
            'hidden' => self::browserCustomer('hidden@example.com'),
        ];

        foreach (['MISS', 'HIT'] as $expected) {
            foreach ($visitors as $group => $visitor) {
                $response = $visitor->get($path);

                self::assertSame($expected, $response->headers[self::CACHE] ?? null, $group);
                self::assertSame('trusted' !== $group, [] === self::pricesIn($response), $group);
            }
        }
    }

    public function test_customer_who_changes_the_group_gets_the_prices_of_the_new_group(): void
    {
        $administrator = Shop::administrator();
        $account = Shop::apiCustomer('moving@example.com')->rest('GET', 'customers/me');
        $customer = $account->list();

        foreach (['Hidden' => true, 'Trusted' => false] as $group => $isHidden) {
            $customer['group_id'] = Shop::fixtures()->integer('groupIds', $group);
            $response = $administrator->rest('PUT', 'customers/' . $account->integer('id'), ['customer' => $customer]);
            self::assertSame(200, $response->status, $response->body);

            $browser = Shop::browserCustomer('moving@example.com');
            self::assertSame($isHidden, [] === self::pricesIn($browser->get('simple.html')), $group);
            self::assertSame($isHidden, [] === self::pricesIn(Shop::apiCustomer('moving@example.com')->graphQl(GraphQlTest::PRICE_RANGE)), $group);
        }

        self::assertNoPrices((new Shop('default'))->get('simple.html'));
    }
}
