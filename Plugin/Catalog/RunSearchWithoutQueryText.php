<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Plugin\Catalog;

use AngelVilaplana\VisualSearch\Model\Search\VisualSearchContext;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Layer\Search\CollectionFilter;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection as FulltextCollection;

/**
 * Gives the search layer collection a query text, because the catalog quick search returns no results without one.
 */
class RunSearchWithoutQueryText
{
    /**
     * @param VisualSearchContext $context
     */
    public function __construct(
        private readonly VisualSearchContext $context
    ) {
    }

    /**
     * Add the placeholder search text when rendering visual search results.
     *
     * @param CollectionFilter $subject
     * @param mixed $result
     * @param Collection $collection
     * @param Category $category
     * @return mixed
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterFilter(CollectionFilter $subject, mixed $result, Collection $collection, Category $category)
    {
        if ($this->context->isActive() && $collection instanceof FulltextCollection) {
            $collection->addSearchFilter(VisualSearchContext::SEARCH_TEXT);
        }

        return $result;
    }
}
