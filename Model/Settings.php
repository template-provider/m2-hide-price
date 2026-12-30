<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings under Stores > Configuration > Catalog > Catalog > Product Hide Price.
 */
class Settings
{
    private const string PATH = 'catalog/available/';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isPriceHiddenFrom(int $customerGroupId): bool
    {
        return $this->isActiveFor('hide_price', $customerGroupId);
    }

    public function isPriceHiddenFromAnybody(): bool
    {
        return [] !== $this->getHiddenGroupIds('hide_price');
    }

    public function isCartHiddenFrom(int $customerGroupId, ?int $storeId = null): bool
    {
        return $this->isActiveFor('hide_add_to_cart', $customerGroupId, $storeId);
    }

    public function getPriceReplacement(): string
    {
        return trim($this->getValue('hide_price_text'));
    }

    private function isActiveFor(string $setting, int $customerGroupId, ?int $storeId = null): bool
    {
        return \in_array((string) $customerGroupId, $this->getHiddenGroupIds($setting, $storeId), true);
    }

    /**
     * @return array<string>
     */
    private function getHiddenGroupIds(string $setting, ?int $storeId = null): array
    {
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
