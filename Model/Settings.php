<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The settings under Stores > Configuration > Catalog > Catalog > Product Hide Price.
 */
class Settings
{
    private const string PATH = 'catalog/available/';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    public function isPriceHiddenFrom(int $customerGroupId, ?int $storeId = null): bool
    {
        return $this->isActiveFor('hide_price', $customerGroupId, $storeId);
    }

    /**
     * In any store view, from any group.
     */
    public function isPriceHiddenFromAnybody(): bool
    {
        return [] !== $this->getHiddenGroupIds('hide_price', Store::DEFAULT_STORE_ID);
    }

    public function isCartHiddenFrom(int $customerGroupId, ?int $storeId = null): bool
    {
        return $this->isActiveFor('hide_add_to_cart', $customerGroupId, $storeId);
    }

    public function getPriceReplacement(): string
    {
        return trim($this->getValue('hide_price_text'));
    }

    private function isActiveFor(string $setting, int $customerGroupId, ?int $storeId): bool
    {
        $storeId ??= (int) $this->storeManager->getStore()->getId();

        return \in_array((string) $customerGroupId, $this->getHiddenGroupIds($setting, $storeId), true);
    }

    /**
     * Store 0 is no store view: rest/all works there. What is hidden in any store view is hidden there as well.
     *
     * @return array<string>
     */
    private function getHiddenGroupIds(string $setting, int $storeId): array
    {
        if (Store::DEFAULT_STORE_ID === $storeId) {
            $storeIds = array_map(
                static fn (StoreInterface $store): int => (int) $store->getId(),
                $this->storeManager->getStores(),
            );

            return array_merge(...array_map(
                fn (int $id): array => $this->getHiddenGroupIds($setting, $id),
                array_values(array_diff($storeIds, [Store::DEFAULT_STORE_ID])),
            ));
        }

        if (!$this->scopeConfig->isSetFlag(self::PATH . $setting, ScopeInterface::SCOPE_STORE, $storeId)) {
            return [];
        }

        $groupIds = array_map(trim(...), explode(',', $this->getValue($setting . '_groups', $storeId)));

        return array_filter($groupIds, static fn (string $groupId): bool => '' !== $groupId);
    }

    private function getValue(string $setting, ?int $storeId = null): string
    {
        $value = $this->scopeConfig->getValue(self::PATH . $setting, ScopeInterface::SCOPE_STORE, $storeId);

        return \is_scalar($value) ? (string) $value : '';
    }
}
