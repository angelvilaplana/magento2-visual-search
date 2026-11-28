<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Plugin\OpenSearch;

use AngelVilaplana\VisualSearch\Model\Search\VisualSearchContext;
use Magento\Framework\Search\RequestInterface;
use Magento\OpenSearch\SearchAdapter\Mapper;

/**
 * Turns the catalog quick search into a search over the visual search results.
 *
 * The text clauses of the query are replaced by a filter on the product IDs and by one scoring clause per product,
 * so relevance follows visual similarity. Filters and aggregations built by Magento are kept, which is what makes
 * layered navigation, sorting and pagination work unchanged.
 */
class RestrictSearchToVisualResults
{
    private const QUICK_SEARCH_REQUEST = 'quick_search_container';

    /**
     * @param VisualSearchContext $context
     */
    public function __construct(
        private readonly VisualSearchContext $context
    ) {
    }

    /**
     * Restrict the quick search query to the visual search results.
     *
     * @param Mapper $subject
     * @param array<string,mixed> $query
     * @param RequestInterface $request
     * @return array<string,mixed>
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterBuildQuery(Mapper $subject, array $query, RequestInterface $request): array
    {
        if (!$this->context->isActive() || $request->getName() !== self::QUICK_SEARCH_REQUEST) {
            return $query;
        }

        $productIds = array_map('strval', $this->context->getProductIds());
        $bool = $query['body']['query']['bool'] ?? [];
        unset($bool['should'], $bool['minimum_should_match']);

        $bool['filter'][] = ['ids' => ['values' => $productIds]];
        $bool['should'] = array_map(
            static fn (string $productId, int $position): array => [
                'constant_score' => [
                    'filter' => ['ids' => ['values' => [$productId]]],
                    'boost' => count($productIds) - $position,
                ],
            ],
            $productIds,
            array_keys($productIds)
        );

        $query['body']['query'] = ['bool' => $bool];

        return $query;
    }
}
