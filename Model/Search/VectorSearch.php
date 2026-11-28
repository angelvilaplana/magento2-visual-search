<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Search;

use AngelVilaplana\VisualSearch\Model\Index\ClientProvider;
use AngelVilaplana\VisualSearch\Model\Index\IndexManager;
use Magento\Framework\Exception\LocalizedException;

class VectorSearch
{
    private const CANDIDATES_PER_RESULT = 10;

    /**
     * @param ClientProvider $clientProvider
     * @param IndexManager $indexManager
     */
    public function __construct(
        private readonly ClientProvider $clientProvider,
        private readonly IndexManager $indexManager
    ) {
    }

    /**
     * Get the products nearest to the vector with their cosine similarity, best match first.
     *
     * @param float[] $vector
     * @param int $storeId
     * @param int $limit
     * @param int[] $categoryIds Restrict the search to products of these categories.
     * @return array<int,float>
     * @throws LocalizedException
     */
    public function search(array $vector, int $storeId, int $limit, array $categoryIds = []): array
    {
        $knn = ['vector' => $vector, 'k' => $limit * self::CANDIDATES_PER_RESULT];
        if ($categoryIds !== []) {
            $knn['filter'] = ['terms' => [IndexManager::FIELD_CATEGORY_IDS => array_values($categoryIds)]];
        }

        $similarities = [];
        foreach ($this->query($storeId, $limit, $knn, [IndexManager::FIELD_PRODUCT_ID]) as $hit) {
            $similarities[(int) $hit['_source'][IndexManager::FIELD_PRODUCT_ID]] = $this->toSimilarity(
                (float) $hit['_score']
            );
        }

        return $similarities;
    }

    /**
     * Get the image embeddings of the products nearest to the vector, one per product.
     *
     * @param float[] $vector
     * @param int $storeId
     * @param int $count
     * @return float[][]
     * @throws LocalizedException
     */
    public function getNearestVectors(array $vector, int $storeId, int $count): array
    {
        $knn = ['vector' => $vector, 'k' => $count * self::CANDIDATES_PER_RESULT];

        return array_map(
            static fn (array $hit): array => $hit['_source'][IndexManager::FIELD_EMBEDDING],
            $this->query($storeId, $count, $knn, [IndexManager::FIELD_EMBEDDING])
        );
    }

    /**
     * Run a k-NN query collapsed by product on the live index of the store.
     *
     * @param int $storeId
     * @param int $size
     * @param array<string,mixed> $knn
     * @param string[] $source
     * @return array<array<string,mixed>>
     * @throws LocalizedException
     */
    private function query(int $storeId, int $size, array $knn, array $source): array
    {
        if (!$this->indexManager->isLive($storeId)) {
            return [];
        }

        $response = $this->clientProvider->getClient()->query([
            'index' => $this->indexManager->getAlias($storeId),
            'body' => [
                'size' => $size,
                '_source' => $source,
                'query' => ['knn' => [IndexManager::FIELD_EMBEDDING => $knn]],
                'collapse' => ['field' => IndexManager::FIELD_PRODUCT_ID],
            ],
        ]);

        return $response['hits']['hits'] ?? [];
    }

    /**
     * Convert an OpenSearch inner product score back to cosine similarity.
     *
     * OpenSearch maps an inner product to 1 + product when positive and to 1 / (1 - product) otherwise.
     *
     * @param float $score
     * @return float
     */
    private function toSimilarity(float $score): float
    {
        return $score >= 1 ? $score - 1 : 1 - 1 / $score;
    }
}
