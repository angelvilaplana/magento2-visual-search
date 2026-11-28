<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Search;

/**
 * Holds the products found by a visual search while the catalog search result page renders them.
 *
 * The result page reuses the text search page; plugins check this context to replace the text query with these
 * products and leave every other search untouched.
 */
class VisualSearchContext
{
    /**
     * Text given to the catalog search so it runs without a query; it never reaches the search engine.
     */
    public const SEARCH_TEXT = 'visual-search';

    /**
     * @var int[]|null
     */
    private ?array $productIds = null;

    /**
     * Activate the context with the product IDs ordered by similarity.
     *
     * @param int[] $productIds
     * @return void
     */
    public function activate(array $productIds): void
    {
        $this->productIds = array_values(array_map('intval', $productIds));
    }

    /**
     * Check whether the current request renders visual search results.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->productIds !== null;
    }

    /**
     * Get the product IDs ordered by similarity.
     *
     * @return int[]
     */
    public function getProductIds(): array
    {
        return $this->productIds ?? [];
    }
}
