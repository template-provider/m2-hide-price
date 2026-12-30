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

    public function isCartHiddenFrom(int $customerGroupId): bool
    {
        return $this->isActiveFor('hide_add_to_cart', $customerGroupId);
    }

    public function getPriceReplacement(): string
    {
        return trim($this->getValue('hide_price_text'));
    }

    private function isActiveFor(string $setting, int $customerGroupId): bool
    {
        if (!$this->scopeConfig->isSetFlag(self::PATH . $setting, ScopeInterface::SCOPE_STORE)) {
            return false;
        }

        $groupIds = array_map(trim(...), explode(',', $this->getValue($setting . '_groups')));

        return \in_array((string) $customerGroupId, $groupIds, true);
    }

    private function getValue(string $setting): string
    {
        $value = $this->scopeConfig->getValue(self::PATH . $setting, ScopeInterface::SCOPE_STORE);

        return \is_scalar($value) ? (string) $value : '';
    }
}
