<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Plugin\Webapi;

use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use stdClass;
use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Model\CartStore;
use TemplateProvider\Hideprice\Plugin\Webapi\RejectLaterRequest;

#[CoversClass(RejectLaterRequest::class)]
final class RejectLaterRequestTest extends TestCase
{
    #[TestWith(['async.magento.quote.api.guestcartitemrepositoryinterface.save.post'])]
    #[TestWith(['async.magento.checkout.api.guestpaymentinformationmanagementinterface.savepaymentinformationandplaceorder.post'])]
    #[TestWith(['async.magento.paymentservicespaypal.api.completeorderinterface.execute.post'])]
    #[TestWith(['async.paypal.braintree.api.paypaloneclickinterface.execute.post'])]
    #[TestWith(['async.vendor.module.api.QuoteInterface.save.post'])]
    #[TestWith(['async.vendor.module.api.addtocartinterface.execute.post'])]
    public function test_carts_and_orders_are_refused(string $topicName): void
    {
        $this->expectException(LocalizedException::class);

        $this->request($topicName, canAddToCart: false);
    }

    #[DoesNotPerformAssertions]
    public function test_everything_else_passes(): void
    {
        $this->request('async.magento.customer.api.accountmanagementinterface.createaccount.post', canAddToCart: false);
        $this->request('async.magento.customer.api.customerrepositoryinterface.save.put', canAddToCart: false);
        $this->request('async.magento.integration.api.customertokenserviceinterface.revokecustomeraccesstoken.post', canAddToCart: false);
        $this->request('async.magento.quote.api.cartitemrepositoryinterface.save.post', canAddToCart: true);
    }

    /**
     * @param list<int> $storeIds of the carts in the request
     */
    #[TestWith([[], false])]
    #[TestWith([[2], true])]
    #[TestWith([[1], false])]
    #[TestWith([[2, 1], false])]
    public function test_every_cart_must_belong_to_an_open_store_view(array $storeIds, bool $isAllowed): void
    {
        $access = self::createStub(Access::class);
        $access->method('canAddToCart')->willReturnMap([[null, false], [1, false], [2, true]]);
        $cartStore = self::createStub(CartStore::class);
        $cartStore->method('getStoreIds')->willReturn($storeIds);
        $plugin = new RejectLaterRequest($access, $cartStore);

        if (!$isAllowed) {
            $this->expectException(LocalizedException::class);
        }

        $plugin->beforePublishMass(new stdClass(), 'async.magento.quote.api.cartitemrepositoryinterface.save.post', []);
        self::assertTrue($isAllowed);
    }

    public function test_number_of_a_customer_is_not_taken_for_a_cart(): void
    {
        $access = self::createStub(Access::class);
        $access->method('canAddToCart')->willReturnMap([[null, true], [1, false]]);
        $cartStore = $this->createMock(CartStore::class);
        $cartStore->expects(self::never())->method('getStoreIds');

        (new RejectLaterRequest($access, $cartStore))->beforePublishMass(
            new stdClass(),
            'async.magento.quote.api.cartmanagementinterface.createemptycartforcustomer.post',
            [[5]],
        );
    }

    private function request(string $topicName, bool $canAddToCart): void
    {
        $access = self::createStub(Access::class);
        $access->method('canAddToCart')->willReturn($canAddToCart);
        $cartStore = self::createStub(CartStore::class);
        $cartStore->method('getStoreIds')->willReturn([]);

        (new RejectLaterRequest($access, $cartStore))->beforePublishMass(new stdClass(), $topicName, []);
    }
}
