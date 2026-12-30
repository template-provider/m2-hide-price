<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Model\Viewer;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Http\Context;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use TemplateProvider\Hideprice\Model\Viewer\ApiViewer;
use TemplateProvider\Hideprice\Model\Viewer\StorefrontViewer;
use TemplateProvider\Hideprice\Model\Viewer\UnrestrictedViewer;

#[CoversClass(ApiViewer::class)]
#[CoversClass(StorefrontViewer::class)]
#[CoversClass(UnrestrictedViewer::class)]
final class ViewerTest extends TestCase
{
    public function test_nobody_is_restricted_by_default(): void
    {
        self::assertNull((new UnrestrictedViewer())->getCustomerGroupId());
    }

    #[TestWith(['4', 4])]
    #[TestWith(['0', 0])]
    #[TestWith([null, 0])]
    public function test_storefront_uses_the_group_of_the_page_cache(?string $value, int $groupId): void
    {
        $context = self::createStub(Context::class);
        $context->method('getValue')->willReturnMap([['customer_group', $value]]);

        self::assertSame($groupId, (new StorefrontViewer($context))->getCustomerGroupId());
    }

    #[TestWith([UserContextInterface::USER_TYPE_INTEGRATION, null])]
    #[TestWith([UserContextInterface::USER_TYPE_ADMIN, null])]
    #[TestWith([UserContextInterface::USER_TYPE_CUSTOMER, 4])]
    #[TestWith([UserContextInterface::USER_TYPE_GUEST, 0])]
    #[TestWith([null, 0])]
    #[TestWith([99, 0])]
    #[TestWith(['1', null], 'the type comes from the database as a string')]
    public function test_api_restricts_only_customers_and_guests(null|int|string $userType, ?int $groupId): void
    {
        $customer = self::createStub(CustomerInterface::class);
        $customer->method('getGroupId')->willReturn('4');
        $repository = self::createStub(CustomerRepositoryInterface::class);
        $repository->method('getById')->willReturnMap([[7, $customer]]);

        self::assertSame($groupId, (new ApiViewer($this->userContext($userType), $repository))->getCustomerGroupId());
    }

    public function test_deleted_customer_counts_as_guest(): void
    {
        $repository = self::createStub(CustomerRepositoryInterface::class);
        $repository->method('getById')->willThrowException(new NoSuchEntityException());

        $viewer = new ApiViewer($this->userContext(UserContextInterface::USER_TYPE_CUSTOMER), $repository);

        self::assertSame(0, $viewer->getCustomerGroupId());
    }

    private function userContext(null|int|string $userType): UserContextInterface
    {
        $userContext = self::createStub(UserContextInterface::class);
        $userContext->method('getUserType')->willReturn($userType);
        $userContext->method('getUserId')->willReturn(7);

        return $userContext;
    }
}
