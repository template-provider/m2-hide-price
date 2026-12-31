<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Plugin\Pricing;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use TemplateProvider\Hideprice\Model\PriceCalculation;
use TemplateProvider\Hideprice\Plugin\Pricing\KeepVariantPrices;

#[CoversClass(KeepVariantPrices::class)]
final class KeepVariantPricesTest extends TestCase
{
    public function test_magento_answers_while_a_price_is_calculated(): void
    {
        $calculation = new PriceCalculation();
        $plugin = new KeepVariantPrices($calculation);

        self::assertSame(
            ['variant', true],
            $plugin->aroundFilter(
                new stdClass(),
                static fn (object $parent, array $children): array => [...$children, $calculation->isRunning()],
                new stdClass(),
                ['variant'],
            ),
        );
        self::assertSame(
            'running',
            $plugin->aroundToHtml(new stdClass(), static fn (): string => $calculation->isRunning() ? 'running' : 'not running'),
        );
        self::assertFalse($calculation->isRunning());
    }
}
