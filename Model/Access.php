<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model;

use TemplateProvider\Hideprice\Model\Viewer\ViewerInterface;

/**
 * The one place that decides whether the current viewer may see prices and fill the cart.
 */
class Access
{
    public function __construct(
        private readonly ViewerInterface $viewer,
        private readonly Settings $settings,
    ) {
    }

    public function canSeePrices(): bool
    {
        $customerGroupId = $this->viewer->getCustomerGroupId();

        return null === $customerGroupId || !$this->settings->isPriceHiddenFrom($customerGroupId);
    }

    public function canAddToCart(): bool
    {
        $customerGroupId = $this->viewer->getCustomerGroupId();

        return null === $customerGroupId || !$this->settings->isCartHiddenFrom($customerGroupId);
    }

    /**
     * The text in place of a price. Only guests get it: it asks to log in, and a customer has done that already.
     */
    public function getPriceReplacement(): string
    {
        return ViewerInterface::GUEST === $this->viewer->getCustomerGroupId()
            ? $this->settings->getPriceReplacement()
            : '';
    }
}
