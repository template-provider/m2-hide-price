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

    private function request(string $topicName, bool $canAddToCart): void
    {
        $access = self::createStub(Access::class);
        $access->method('canAddToCart')->willReturn($canAddToCart);

        (new RejectLaterRequest($access))->beforePublishMass(new stdClass(), $topicName);
    }
}
