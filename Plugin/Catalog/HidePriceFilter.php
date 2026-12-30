<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Catalog;

use Magento\Catalog\Model\Layer\Filter\AbstractFilter;
use Magento\Catalog\Model\Layer\FilterList;
use TemplateProvider\Hideprice\Model\Access;

/**
 * The price filter of the layered navigation would show the ranges the prices are in.
 */
class HidePriceFilter
{
    public function __construct(private readonly Access $access)
    {
    }

    /**
     * @param array<AbstractFilter> $result
     *
     * @return array<AbstractFilter>
     */
    public function afterGetFilters(FilterList $subject, array $result): array
    {
        if ($this->access->canSeePrices()) {
            return $result;
        }

        return array_filter($result, static fn (AbstractFilter $filter): bool => 'price' !== $filter->getRequestVar());
    }
}
