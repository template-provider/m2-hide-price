<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Plugin\Catalog;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Plugin\Catalog\HideSelectionPrices;

#[CoversClass(HideSelectionPrices::class)]
final class HideSelectionPricesTest extends TestCase
{
    private const array OPTIONS = [
        ['label' => 'Motor', 'value' => [
            '1 x Small <span class="price">$10.00</span>',
            '2 x Large <span class="price">$12.00</span> Excl. tax: <span class="price">$10.00</span>',
        ], 'has_html' => true],
        ['label' => 'Without a list', 'value' => 'text'],
    ];

    public function test_only_names_and_quantities_stay(): void
    {
        self::assertSame(
            [
                ['label' => 'Motor', 'value' => ['1 x Small', '2 x Large'], 'has_html' => true],
                ['label' => 'Without a list', 'value' => 'text'],
            ],
            $this->options(canSeePrices: false),
        );
    }

    public function test_nothing_changes_for_those_who_may_see_prices(): void
    {
        self::assertSame(self::OPTIONS, $this->options(canSeePrices: true));
    }

    /**
     * @return array<array<mixed>>
     */
    private function options(bool $canSeePrices): array
    {
        $access = self::createStub(Access::class);
        $access->method('canSeePrices')->willReturn($canSeePrices);

        return (new HideSelectionPrices($access))->afterGetBundleOptions(new stdClass(), self::OPTIONS);
    }
}
