<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Model;

use JsonException;
use LogicException;
use Magento\Framework\Api\ExtensionAttributesInterface;
use Magento\Framework\DataObject;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TemplateProvider\Hideprice\Model\AmountEraser;

#[CoversClass(AmountEraser::class)]
final class AmountEraserTest extends TestCase
{
    public function test_required_fields_become_zero(): void
    {
        $options = [['label' => 'Extra', 'values' => [
            ['label' => 'Engraving', 'price' => ['type' => 'FIXED', 'units' => '$', 'value' => '455.55']],
            ['label' => 'Plain', 'quantity' => 1.0, 'price' => 677.77],
        ]]];

        self::assertSame(
            [['label' => 'Extra', 'values' => [
                ['label' => 'Engraving', 'price' => ['type' => 'FIXED', 'units' => '$', 'value' => 0]],
                ['label' => 'Plain', 'quantity' => 1.0, 'price' => 0],
            ]]],
            (new AmountEraser())->eraseFromRequiredFields($options),
        );
    }

    public function test_json_keeps_everything_but_the_amounts(): void
    {
        $json = <<<'JSON'
            {
                "productId": 7,
                "optionPrices": {"12": {
                    "finalPrice": {"amount": 99.5, "adjustments": {"tax": 3}},
                    "tierPrices": [{"qty": 5, "price": 80, "percentage": 20}]
                }},
                "links": {"3": {"finalPrice": 9.5, "basePrice": 8}},
                "options": [{"name": "Red", "price": "5", "oldPrice": 6, "baseOldPrice": 6, "msrpPrice": 7, "tierPrice": [1]}],
                "index": {},
                "images": [],
                "chooseText": null
            }
            JSON;

        $expected = <<<'JSON'
            {
                "productId": 7,
                "optionPrices": {"12": {"finalPrice": {"amount": 0, "adjustments": []}, "tierPrices": []}},
                "links": {"3": {"finalPrice": 0, "basePrice": 0}},
                "options": [{"name": "Red", "price": 0, "oldPrice": 0, "baseOldPrice": 0, "msrpPrice": 0, "tierPrice": []}],
                "index": {},
                "images": [],
                "chooseText": null
            }
            JSON;

        // compared as text: {} must not become []
        self::assertSame(
            json_encode(json_decode($expected), JSON_THROW_ON_ERROR),
            (new AmountEraser())->eraseFromJson($json),
        );
    }

    public function test_json_stays_safe_inside_html(): void
    {
        self::assertSame(
            '{"label":"\u003C\/script\u003E\u0026\u0027\u0022"}',
            (new AmountEraser())->eraseFromJson('{"label": "</script>&\'\""}'),
        );
    }

    public function test_unreadable_json_is_not_passed_on(): void
    {
        $this->expectException(JsonException::class);

        (new AmountEraser())->eraseFromJson('{"amount": 5');
    }

    public function test_fields_lose_only_their_price(): void
    {
        self::assertSame(
            [['title' => 'Extra', 'price' => null, 'value' => [4 => ['price' => null, 'price_type' => 'FIXED']]], 'text'],
            (new AmountEraser())->eraseFromFields(
                [['title' => 'Extra', 'price' => 5.5, 'value' => [4 => ['price' => 6, 'price_type' => 'FIXED']]], 'text'],
            ),
        );
    }

    public function test_objects_are_emptied_down_to_their_extension_attributes(): void
    {
        $tax = new DataObject(['final_price' => 11]);
        $fee = new DataObject(['amount' => 3]);
        $text = new DataObject(['html' => '$11.00']);
        $extensionAttributes = new readonly class($tax, $fee, $text) implements ExtensionAttributesInterface {
            public function __construct(private DataObject $tax, private DataObject $fee, private DataObject $text)
            {
            }

            public function getTaxAdjustments(): DataObject
            {
                return $this->tax;
            }

            /**
             * @return list<DataObject>
             */
            public function getWeeeAttributes(): array
            {
                return [$this->fee];
            }

            public function setTaxAdjustments(): never
            {
                throw new LogicException('Objects are emptied, not replaced.');
            }

            public function setWeeeAttributes(): never
            {
                throw new LogicException('Lists are emptied, not replaced.');
            }

            public function getWeeeAdjustment(): mixed
            {
                return $this->text->getData('html');
            }

            public function setWeeeAdjustment(?string $html): void
            {
                $this->text->setData('html', $html);
            }
        };
        $formatted = new DataObject(['final_price' => '$10.00']);
        $priceInfo = new DataObject([
            'final_price' => 10,
            'formatted_prices' => $formatted,
            'extension_attributes' => $extensionAttributes,
        ]);

        (new AmountEraser())->eraseFromObject($priceInfo);

        self::assertSame(
            ['final_price' => null, 'formatted_prices' => $formatted, 'extension_attributes' => $extensionAttributes],
            $priceInfo->getData(),
        );
        self::assertSame(['final_price' => null], $formatted->getData());
        self::assertSame(['final_price' => null], $tax->getData());
        self::assertSame(['amount' => null], $fee->getData());
        self::assertNull($extensionAttributes->getWeeeAdjustment());
    }
}
