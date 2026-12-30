<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\GraphQl;

use Magento\Framework\GraphQl\Query\ResolverInterface;
use TemplateProvider\Hideprice\Model\Access;

/**
 * "custom_attributesV2" lists all attributes of a product, and for Magento the price is one of them.
 */
class HidePriceAttributes
{
    private const array PRICES = ['cost', 'minimal_price', 'msrp', 'price', 'special_price', 'tier_price'];

    public function __construct(private readonly Access $access)
    {
    }

    public function afterResolve(ResolverInterface $subject, mixed $result): mixed
    {
        if (!\is_array($result) || !\is_array($result['items'] ?? null) || $this->access->canSeePrices()) {
            return $result;
        }

        $result['items'] = array_values(array_filter(
            $result['items'],
            static fn (mixed $item): bool => !\is_array($item) || !\in_array($item['code'] ?? null, self::PRICES, true),
        ));

        return $result;
    }
}
