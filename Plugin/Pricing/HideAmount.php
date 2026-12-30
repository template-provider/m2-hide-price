<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Pricing;

use Magento\Framework\Pricing\Render;
use TemplateProvider\Hideprice\Model\Access;

/**
 * Amounts without a price box: custom options, bundle selections and downloadable links.
 */
class HideAmount
{
    public function __construct(private readonly Access $access)
    {
    }

    /**
     * @param callable(mixed...): string $proceed
     */
    public function aroundRenderAmount(Render $subject, callable $proceed, mixed ...$arguments): string
    {
        return $this->access->canSeePrices() ? $proceed(...$arguments) : '';
    }
}
