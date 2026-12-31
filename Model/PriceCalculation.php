<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model;

/**
 * Knows whether Magento is calculating a price. It then leaves out variants that cannot be bought, but a variant whose
 * button is only hidden still counts.
 */
class PriceCalculation
{
    /** @var int calculations can contain others */
    private int $depth = 0;

    public function isRunning(): bool
    {
        return $this->depth > 0;
    }

    /**
     * @template T
     *
     * @param callable(): T $calculate
     *
     * @return T
     */
    public function run(callable $calculate): mixed
    {
        ++$this->depth;

        try {
            return $calculate();
        } finally {
            --$this->depth;
        }
    }
}
