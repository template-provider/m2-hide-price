<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model\Viewer;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * REST, SOAP and GraphQL: integrations and administrators, such as an ERP, get all prices.
 */
class ApiViewer implements ViewerInterface
{
    public function __construct(
        private readonly UserContextInterface $userContext,
        private readonly CustomerRepositoryInterface $customerRepository,
    ) {
    }

    public function getCustomerGroupId(): ?int
    {
        return match ((int) $this->userContext->getUserType()) {
            UserContextInterface::USER_TYPE_INTEGRATION, UserContextInterface::USER_TYPE_ADMIN => null,
            UserContextInterface::USER_TYPE_CUSTOMER => $this->getGroupIdOfCustomer(),
            default => self::GUEST,
        };
    }

    private function getGroupIdOfCustomer(): int
    {
        try {
            $customer = $this->customerRepository->getById((int) $this->userContext->getUserId());

            return (int) $customer->getGroupId();
        } catch (NoSuchEntityException) {
            return self::GUEST;
        }
    }
}
