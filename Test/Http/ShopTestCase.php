<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

use PHPUnit\Framework\TestCase;

abstract class ShopTestCase extends TestCase
{
    /**
     * Every price of the test catalog, see dev/fixtures.php. The last ones are calculated: the bundle with its option
     * and the discount of the tier price.
     */
    private const array PRICES = [
        '4711.11', '4622.22', '4533.33', '455.55', '4411.11', '5811.11', '5922.22', '5888.88', '5533.33', '5511.11', '5544.44', '5522.22', '5633.33', '5644.44', '5611.11', '6711.11', '677.77',
        '7811.11', '7922.22', '8711.11', '877.77', '7388.88', '177.78',
    ];

    /** @var array<string, Shop> */
    private static array $customers = [];

    final protected static function browserCustomer(string $email, string $storeCode = 'default'): Shop
    {
        return self::$customers['browser' . $email . $storeCode] ??= Shop::browserCustomer($email, $storeCode);
    }

    final protected static function apiCustomer(string $email, string $storeCode = 'default'): Shop
    {
        return self::$customers['api' . $email . $storeCode] ??= Shop::apiCustomer($email, $storeCode);
    }

    /**
     * @return list<string>
     */
    final protected static function pricesIn(Response $response): array
    {
        $text = str_replace(',', '', $response->body);

        return array_values(array_filter(
            self::PRICES,
            static fn (string $price): bool => 1 === preg_match('/(?<![\d.])' . preg_quote($price, '/') . '0*(?!\d)/', $text),
        ));
    }

    final protected static function assertNoPrices(Response $response): void
    {
        self::assertSame([], self::pricesIn($response), 'The response contains prices.');
    }

    final protected static function assertPrice(string $price, Response $response): void
    {
        self::assertContains($price, self::pricesIn($response), 'Prices found: ' . implode(' ', self::pricesIn($response)));
    }

    /**
     * The title tells it from the button in the template of the recently viewed products, which every page contains. The
     * box for ordering again is a template as well, for customers with orders.
     */
    final protected static function hasCartButton(Response $response): bool
    {
        $html = preg_replace('/<form[^>]*class="form reorder".*?<\/form>/s', '', $response->body) ?? '';

        return 1 === preg_match('/<button[^>]*title="Add(?: |&#x20;)to(?: |&#x20;)Cart"/', $html);
    }

    /**
     * Unlike assertStringContainsString() this does not print the whole page when it fails.
     */
    final protected static function assertContainsText(string $text, string $body): void
    {
        self::assertTrue(str_contains($body, $text), 'Not found: ' . $text);
    }

    final protected static function assertContainsNoText(string $text, string $body, string $reason = ''): void
    {
        self::assertFalse(str_contains($body, $text), 'Found: ' . $text . ' ' . $reason);
    }
}
