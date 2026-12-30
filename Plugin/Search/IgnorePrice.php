<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Plugin\Search;

use Magento\Framework\Api\Search\AggregationInterface;
use Magento\Framework\Api\Search\SearchCriteriaInterface;
use Magento\Framework\Api\Search\SearchResultInterface;
use Magento\Framework\Search\Response\Aggregation;
use Magento\Search\Api\SearchInterface;
use TemplateProvider\Hideprice\Model\Access;

/**
 * Filtering or sorting by price tells what a product costs, even when the price itself is not in the answer.
 * Storefront, REST and GraphQL all search through this interface.
 */
class IgnorePrice
{
    private const string PRICE = '/\Aprice(?:\.|\z)/';

    public function __construct(private readonly Access $access)
    {
    }

    /**
     * @param callable(SearchCriteriaInterface): SearchResultInterface $proceed
     */
    public function aroundSearch(
        SearchInterface $subject,
        callable $proceed,
        SearchCriteriaInterface $searchCriteria,
    ): SearchResultInterface {
        if ($this->access->canSeePrices()) {
            return $proceed($searchCriteria);
        }

        $this->removeFilters($searchCriteria);
        $this->removeSortOrders($searchCriteria);
        $result = $proceed($searchCriteria);
        $this->removeAggregation($result);

        return $result;
    }

    private function removeFilters(SearchCriteriaInterface $searchCriteria): void
    {
        $filterGroups = [];

        foreach ($searchCriteria->getFilterGroups() as $filterGroup) {
            $filters = array_filter(
                $filterGroup->getFilters() ?? [],
                fn (object $filter): bool => !$this->isPrice($filter->getField()),
            );

            if ([] !== $filters) {
                $filterGroups[] = $filterGroup->setFilters(array_values($filters));
            }
        }

        $searchCriteria->setFilterGroups($filterGroups);
    }

    /**
     * The storefront passes the sort orders as [field => direction], the APIs as objects.
     */
    private function removeSortOrders(SearchCriteriaInterface $searchCriteria): void
    {
        $sortOrders = $searchCriteria->getSortOrders() ?? [];

        foreach ($sortOrders as $key => $sortOrder) {
            if ($this->isPrice(\is_object($sortOrder) ? $sortOrder->getField() : $key)) {
                unset($sortOrders[$key]);
            }
        }

        $searchCriteria->setSortOrders($sortOrders);
    }

    private function removeAggregation(SearchResultInterface $result): void
    {
        $aggregations = $result->getAggregations();

        if ($aggregations instanceof AggregationInterface) {
            $buckets = array_diff_key($aggregations->getBuckets(), ['price_bucket' => true]);
            $result->setAggregations(new Aggregation($buckets));
        }
    }

    private function isPrice(mixed $field): bool
    {
        return \is_string($field) && 1 === preg_match(self::PRICE, $field);
    }
}
