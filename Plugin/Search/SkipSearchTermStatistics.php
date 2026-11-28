<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Plugin\Search;

use AngelVilaplana\VisualSearch\Model\Search\VisualSearchContext;
use Magento\Search\Model\Query;

/**
 * Keeps visual searches out of the search terms statistics, which only make sense for text queries.
 */
class SkipSearchTermStatistics
{
    /**
     * @param VisualSearchContext $context
     */
    public function __construct(
        private readonly VisualSearchContext $context
    ) {
    }

    /**
     * Skip saving the number of results of the empty text query used by visual search.
     *
     * @param Query $subject
     * @param callable $proceed
     * @param int $numResults
     * @return Query
     */
    public function aroundSaveNumResults(Query $subject, callable $proceed, $numResults): Query
    {
        if ($this->context->isActive()) {
            return $subject;
        }

        return $proceed($numResults);
    }
}
