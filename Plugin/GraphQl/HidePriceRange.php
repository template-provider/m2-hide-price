<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\GraphQl;

use Magento\Framework\GraphQl\Query\ResolverInterface;
use TemplateProvider\Hideprice\Model\Access;

/**
 * "price_range" must not be null, only the values in it. This is also what Magento answers when a price is not shown.
 */
class HidePriceRange
{
    private const array NOTHING = [
        'regular_price' => ['value' => null, 'currency' => null],
        'final_price' => ['value' => null, 'currency' => null],
        'discount' => ['amount_off' => null, 'percent_off' => null],
    ];

    public function __construct(private readonly Access $access)
    {
    }

    /**
     * @param callable(mixed...): mixed $proceed
     */
    public function aroundResolve(ResolverInterface $subject, callable $proceed, mixed ...$arguments): mixed
    {
        return $this->access->canSeePrices()
            ? $proceed(...$arguments)
            : ['minimum_price' => self::NOTHING, 'maximum_price' => self::NOTHING];
    }
}
