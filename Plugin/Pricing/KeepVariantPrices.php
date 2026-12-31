<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Pricing;

use TemplateProvider\Hideprice\Model\PriceCalculation;

/**
 * The places where Magento asks whether variants can be bought before it uses their prices.
 */
class KeepVariantPrices
{
    public function __construct(private readonly PriceCalculation $priceCalculation)
    {
    }

    /**
     * Special price and highest price of a configurable product.
     *
     * @param callable(object, array<mixed>): array<mixed> $proceed
     * @param array<mixed> $childProducts
     *
     * @return array<mixed>
     */
    public function aroundFilter(object $subject, callable $proceed, object $parentProduct, array $childProducts): array
    {
        return $this->priceCalculation->run(static fn (): array => $proceed($parentProduct, $childProducts));
    }

    /**
     * Tier prices of a configurable product.
     *
     * @param callable(): string $proceed
     */
    public function aroundToHtml(object $subject, callable $proceed): string
    {
        return $this->priceCalculation->run(static fn (): string => $proceed());
    }
}
