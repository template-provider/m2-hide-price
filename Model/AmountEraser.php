<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Model;

use Magento\Framework\Api\ExtensionAttributesInterface;
use Magento\Framework\DataObject;
use stdClass;

/**
 * Takes the amounts out of data that has to keep its structure, because scripts or API clients rely on it.
 */
class AmountEraser
{
    private const array AMOUNTS = [
        'amount',
        'baseOldPrice',
        'basePrice',
        'finalPrice',
        'msrpPrice',
        'oldPrice',
        'price',
    ];

    private const array LISTS = ['adjustments', 'tierPrice', 'tierPrices'];

    /**
     * The configuration of Magento's price scripts: they calculate with the amounts, so these become 0.
     */
    public function eraseFromJson(string $json): string
    {
        $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        $this->eraseFromNode($data);

        return json_encode($data, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /**
     * Options in GraphQL: "price" can be null there.
     *
     * @param array<mixed> $fields
     *
     * @return array<mixed>
     */
    public function eraseFromFields(array $fields): array
    {
        foreach ($fields as $name => $value) {
            if ('price' === $name) {
                $fields[$name] = null;
            } elseif (\is_array($value)) {
                $fields[$name] = $this->eraseFromFields($value);
            }
        }

        return $fields;
    }

    /**
     * Chosen options in GraphQL: their prices cannot be null, so they become 0.
     *
     * @param array<mixed> $fields
     *
     * @return array<mixed>
     */
    public function eraseFromRequiredFields(array $fields): array
    {
        foreach ($fields as $name => $value) {
            if ('price' === $name) {
                $fields[$name] = \is_array($value) ? array_replace($value, ['value' => 0]) : 0;
            } elseif (\is_array($value)) {
                $fields[$name] = $this->eraseFromRequiredFields($value);
            }
        }

        return $fields;
    }

    /**
     * Price information as objects: empties them and everything in them.
     */
    public function eraseFromObject(object $object): void
    {
        if ($object instanceof ExtensionAttributesInterface) {
            foreach (get_class_methods($object) as $method) {
                $getter = [$object, $method];
                $setter = [$object, 'set' . substr($method, 3)];

                if (!str_starts_with($method, 'get') || !\is_callable($getter) || !\is_callable($setter)) {
                    continue;
                }

                $value = $getter();

                if (\is_scalar($value)) {
                    $setter(null);
                } else {
                    $this->eraseFromValues([$value]);
                }
            }

            return;
        }

        if (!$object instanceof DataObject) {
            return;
        }

        $values = $object->getData();

        if (!\is_array($values)) {
            return;
        }

        $this->eraseFromValues($values);

        foreach ($values as $name => $value) {
            if (\is_scalar($value)) {
                $object->setData($name, null);
            }
        }
    }

    /**
     * @param array<mixed> $values
     */
    private function eraseFromValues(array $values): void
    {
        foreach ($values as $value) {
            if (\is_object($value)) {
                $this->eraseFromObject($value);
            } elseif (\is_array($value)) {
                $this->eraseFromValues($value);
            }
        }
    }

    private function eraseFromNode(mixed $node): void
    {
        if (\is_array($node)) {
            array_walk($node, $this->eraseFromNode(...));

            return;
        }

        if (!$node instanceof stdClass) {
            return;
        }

        foreach (get_object_vars($node) as $name => $value) {
            if (\in_array($name, self::LISTS, true)) {
                $node->{$name} = [];
            } elseif (\is_scalar($value) && \in_array($name, self::AMOUNTS, true)) {
                $node->{$name} = 0;
            } else {
                $this->eraseFromNode($value);
            }
        }
    }
}
