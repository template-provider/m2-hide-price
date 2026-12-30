<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\GraphQl;

use Magento\Framework\GraphQl\Query\ResolverInterface;
use TemplateProvider\Hideprice\Model\Access;

/**
 * Price fields that can be null.
 */
class HidePrice
{
    public function __construct(private readonly Access $access)
    {
    }

    /**
     * @param callable(mixed...): mixed $proceed
     */
    public function aroundResolve(ResolverInterface $subject, callable $proceed, mixed ...$arguments): mixed
    {
        return $this->access->canSeePrices() ? $proceed(...$arguments) : null;
    }
}
