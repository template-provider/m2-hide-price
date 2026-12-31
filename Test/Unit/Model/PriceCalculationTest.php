<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Model;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TemplateProvider\Hideprice\Model\PriceCalculation;

#[CoversClass(PriceCalculation::class)]
final class PriceCalculationTest extends TestCase
{
    public function test_it_runs_until_the_outer_calculation_ends(): void
    {
        $calculation = new PriceCalculation();
        self::assertFalse($calculation->isRunning());

        $states = $calculation->run(static fn (): array => [
            $calculation->run($calculation->isRunning(...)),
            $calculation->isRunning(),
        ]);

        self::assertSame([true, true], $states);
        self::assertFalse($calculation->isRunning());
    }

    public function test_it_ends_after_an_error(): void
    {
        $calculation = new PriceCalculation();

        try {
            $calculation->run(static fn (): never => throw new RuntimeException('No price'));
        } catch (RuntimeException) {
        }

        self::assertFalse($calculation->isRunning());
    }
}
