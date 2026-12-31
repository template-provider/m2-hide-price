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

    /**
     * @param null|int $storeId when prices of a certain store view are asked for; the current one counts as well
     */
    public function canSeePrices(?int $storeId = null): bool
    {
        $customerGroupId = $this->viewer->getCustomerGroupId();

        return null === $customerGroupId || (
            !$this->settings->isPriceHiddenFrom($customerGroupId)
            && (null === $storeId || !$this->settings->isPriceHiddenFrom($customerGroupId, $storeId))
        );
    }

    /**
     * @param null|int $storeId of the cart; without a cart the current one
     */
    public function canAddToCart(?int $storeId = null): bool
    {
        $customerGroupId = $this->viewer->getCustomerGroupId();

        return null === $customerGroupId || !$this->settings->isCartHiddenFrom($customerGroupId, $storeId);
    }

    /**
     * The group and the store view of the cart count here, not those of the current request: payment providers report
     * back without a customer. Integrations, administrators and the backend may order for everybody.
     */
    public function canOrder(int $customerGroupId, int $storeId): bool
    {
        return null === $this->viewer->getCustomerGroupId()
            || !$this->settings->isCartHiddenFrom($customerGroupId, $storeId);
    }

    /**
     * Feeds come out of a cache for everybody, and the address can name any customer group and
     * store view.
     */
    public function canFeedsContainPrices(): bool
    {
        return !$this->settings->isPriceHiddenFromAnybody();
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
