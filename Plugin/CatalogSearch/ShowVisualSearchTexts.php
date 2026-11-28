<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Plugin\CatalogSearch;

use AngelVilaplana\VisualSearch\Model\Search\VisualSearchContext;
use Magento\CatalogSearch\Block\Result;
use Magento\Framework\Phrase;

/**
 * Replaces the texts of the search result page that refer to the query text.
 */
class ShowVisualSearchTexts
{
    /**
     * @param VisualSearchContext $context
     */
    public function __construct(
        private readonly VisualSearchContext $context
    ) {
    }

    /**
     * Use the visual search title for the page title and breadcrumb.
     *
     * @param Result $subject
     * @param Phrase|string $result
     * @return Phrase|string
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetSearchQueryText(Result $subject, Phrase|string $result): Phrase|string
    {
        return $this->context->isActive() ? __('Search results for your photo') : $result;
    }

    /**
     * Show the visual search message instead of the minimum query length warning.
     *
     * @param Result $subject
     * @param mixed $result
     * @return mixed
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetNoResultText(Result $subject, mixed $result): mixed
    {
        return $this->context->isActive() ? __('We could not find products similar to your image.') : $result;
    }
}
