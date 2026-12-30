<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Catalog;

use Magento\Catalog\Model\Config;
use TemplateProvider\Hideprice\Model\Access;

class HidePriceSorting
{
    public function __construct(private readonly Access $access)
    {
    }

    /**
     * @param array<string, mixed> $result
     *
     * @return array<string, mixed>
     */
    public function afterGetAttributeUsedForSortByArray(Config $subject, array $result): array
    {
        return $this->access->canSeePrices() ? $result : array_diff_key($result, ['price' => true]);
    }
}
