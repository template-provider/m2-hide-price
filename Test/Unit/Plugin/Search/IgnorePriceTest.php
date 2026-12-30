<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Unit\Plugin\Search;

use Magento\Framework\Api\Filter;
use Magento\Framework\Api\Search\FilterGroup;
use Magento\Framework\Api\Search\SearchCriteria;
use Magento\Framework\Api\Search\SearchCriteriaInterface;
use Magento\Framework\Api\Search\SearchResult;
use Magento\Framework\Api\Search\SearchResultInterface;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Search\Response\Aggregation;
use Magento\Framework\Search\Response\Bucket;
use Magento\Search\Api\SearchInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TemplateProvider\Hideprice\Model\Access;
use TemplateProvider\Hideprice\Plugin\Search\IgnorePrice;

#[CoversClass(IgnorePrice::class)]
final class IgnorePriceTest extends TestCase
{
    public function test_price_is_taken_out_of_question_and_answer(): void
    {
        $criteria = $this->criteria([['price'], ['price.from', 'color'], ['price_type', 'search_term']]);
        $criteria->setSortOrders([
            new SortOrder([SortOrder::FIELD => 'price']),
            new SortOrder([SortOrder::FIELD => 'name']),
        ]);

        $result = $this->search($criteria, canSeePrices: false);

        self::assertSame([['color'], ['price_type', 'search_term']], self::fields($criteria));
        self::assertSame(['name'], array_values(array_map(
            static fn (SortOrder $sortOrder): string => $sortOrder->getField(),
            $criteria->getSortOrders() ?? [],
        )));
        self::assertSame(['color_bucket'], $result->getAggregations()->getBucketNames());
    }

    public function test_sort_orders_of_the_storefront_have_the_field_as_key(): void
    {
        $criteria = $this->criteria([]);
        $criteria->setData(SearchCriteria::SORT_ORDERS, ['price' => 'ASC', 'entity_id' => 'DESC']);

        $this->search($criteria, canSeePrices: false);

        self::assertSame(['entity_id' => 'DESC'], $criteria->getSortOrders());
    }

    public function test_search_without_sort_orders_and_aggregations(): void
    {
        $criteria = $this->criteria([['price.to']]);
        $result = $this->plugin(canSeePrices: false)->aroundSearch(
            self::createStub(SearchInterface::class),
            static fn (): SearchResult => new SearchResult(),
            $criteria,
        );

        self::assertSame([], self::fields($criteria));
        self::assertNull($result->getAggregations());
    }

    public function test_nothing_changes_for_those_who_see_prices(): void
    {
        $criteria = $this->criteria([['price']]);

        $result = $this->search($criteria, canSeePrices: true);

        self::assertSame([['price']], self::fields($criteria));
        self::assertSame(['price_bucket', 'color_bucket'], $result->getAggregations()->getBucketNames());
    }

    private function search(SearchCriteria $criteria, bool $canSeePrices): SearchResultInterface
    {
        $result = new SearchResult();
        $result->setAggregations(new Aggregation([
            'price_bucket' => new Bucket('price_bucket', []),
            'color_bucket' => new Bucket('color_bucket', []),
        ]));

        return $this->plugin($canSeePrices)->aroundSearch(
            self::createStub(SearchInterface::class),
            static function (SearchCriteriaInterface $passed) use ($criteria, $result): SearchResult {
                self::assertSame($criteria, $passed);

                return $result;
            },
            $criteria,
        );
    }

    private function plugin(bool $canSeePrices): IgnorePrice
    {
        $access = self::createStub(Access::class);
        $access->method('canSeePrices')->willReturn($canSeePrices);

        return new IgnorePrice($access);
    }

    /**
     * @param list<list<string>> $groups
     */
    private function criteria(array $groups): SearchCriteria
    {
        $criteria = new SearchCriteria();
        $criteria->setFilterGroups(array_map(
            static fn (array $fields): FilterGroup => (new FilterGroup())->setFilters(array_map(
                static fn (string $field): Filter => (new Filter())->setField($field),
                $fields,
            )),
            $groups,
        ));

        return $criteria;
    }

    /**
     * @return array<array<string>>
     */
    private static function fields(SearchCriteria $criteria): array
    {
        return array_map(
            static fn (FilterGroup $group): array => array_map(static fn (Filter $filter): string => $filter->getField(), $group->getFilters() ?? []),
            $criteria->getFilterGroups(),
        );
    }
}
