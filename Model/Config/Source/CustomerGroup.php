<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model\Config\Source;

use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * All customer groups, guests included.
 */
class CustomerGroup implements OptionSourceInterface
{
    public function __construct(private readonly GroupManagementInterface $groupManagement)
    {
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    public function toOptionArray(): array
    {
        $groups = [$this->groupManagement->getNotLoggedInGroup(), ...$this->groupManagement->getLoggedInGroups()];

        return array_map(
            static fn (GroupInterface $group): array => [
                'value' => (int) $group->getId(),
                'label' => $group->getCode(),
            ],
            array_values($groups),
        );
    }
}
