<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Index;

use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Framework\Exception\LocalizedException;

/**
 * Manages one vector index per store, published through an alias to allow zero-downtime rebuilds.
 */
class IndexManager
{
    public const FIELD_PRODUCT_ID = 'product_id';
    public const FIELD_IMAGE_HASH = 'image_hash';
    public const FIELD_EMBEDDING = 'embedding';
    public const FIELD_CATEGORY_IDS = 'category_ids';

    private const INDEX_SUFFIX = 'visual_search';

    /**
     * @param ClientProvider $clientProvider
     * @param Config $config
     */
    public function __construct(
        private readonly ClientProvider $clientProvider,
        private readonly Config $config
    ) {
    }

    /**
     * Get the alias that always points to the live index of the store.
     *
     * @param int $storeId
     * @return string
     */
    public function getAlias(int $storeId): string
    {
        return sprintf('%s_%s_%d', $this->config->getIndexPrefix(), self::INDEX_SUFFIX, $storeId);
    }

    /**
     * Check whether the store has a live index.
     *
     * @param int $storeId
     * @return bool
     * @throws LocalizedException
     */
    public function isLive(int $storeId): bool
    {
        return $this->clientProvider->getClient()->existsAlias($this->getAlias($storeId));
    }

    /**
     * Create a new, unpublished index for the store and return its name.
     *
     * @param int $storeId
     * @param int $dimension
     * @return string
     * @throws LocalizedException
     */
    public function createIndex(int $storeId, int $dimension): string
    {
        $index = sprintf('%s_v%s', $this->getAlias($storeId), (string) hrtime(true));
        $this->clientProvider->getClient()->createIndex($index, [
            'settings' => ['index.knn' => true],
            'mappings' => [
                'properties' => [
                    self::FIELD_PRODUCT_ID => ['type' => 'integer'],
                    self::FIELD_IMAGE_HASH => ['type' => 'keyword'],
                    self::FIELD_CATEGORY_IDS => ['type' => 'integer'],
                    self::FIELD_EMBEDDING => [
                        'type' => 'knn_vector',
                        'dimension' => $dimension,
                        'method' => [
                            'name' => 'hnsw',
                            'engine' => 'faiss',
                            'space_type' => 'innerproduct',
                            'parameters' => ['m' => 16, 'ef_construction' => 128],
                        ],
                    ],
                ],
            ],
        ]);

        return $index;
    }

    /**
     * Point the store alias to the given index and drop the indices it previously pointed to.
     *
     * @param int $storeId
     * @param string $index
     * @return void
     * @throws LocalizedException
     */
    public function publish(int $storeId, string $index): void
    {
        $client = $this->clientProvider->getClient();
        $alias = $this->getAlias($storeId);
        $previousIndices = $client->existsAlias($alias) ? array_keys($client->getAlias($alias)) : [];

        $client->getOpenSearchClient()->indices()->updateAliases([
            'body' => [
                'actions' => array_merge(
                    array_map(
                        static fn (string $previous): array => ['remove' => ['alias' => $alias, 'index' => $previous]],
                        $previousIndices
                    ),
                    [['add' => ['alias' => $alias, 'index' => $index]]]
                ),
            ],
        ]);

        foreach ($previousIndices as $previous) {
            $client->deleteIndex($previous);
        }
    }

    /**
     * Delete an index that is not published.
     *
     * @param string $index
     * @return void
     * @throws LocalizedException
     */
    public function deleteIndex(string $index): void
    {
        $this->clientProvider->getClient()->deleteIndex($index);
    }

    /**
     * Write documents to an index or alias.
     *
     * @param string $index
     * @param array<array<string,mixed>> $documents
     * @return void
     * @throws LocalizedException
     */
    public function addDocuments(string $index, array $documents): void
    {
        if ($documents === []) {
            return;
        }

        $body = [];
        foreach ($documents as $document) {
            $body[] = ['index' => ['_index' => $index]];
            $body[] = $document;
        }

        $response = $this->clientProvider->getClient()->bulkQuery(['body' => $body]);
        if (!empty($response['errors'])) {
            throw new LocalizedException(__('Visual search documents could not be indexed.'));
        }
    }

    /**
     * Remove every document of the given products from the live index of the store.
     *
     * @param int $storeId
     * @param int[] $productIds
     * @return void
     * @throws LocalizedException
     */
    public function deleteProducts(int $storeId, array $productIds): void
    {
        if ($productIds === []) {
            return;
        }

        $this->clientProvider->getClient()->getOpenSearchClient()->deleteByQuery([
            'index' => $this->getAlias($storeId),
            'conflicts' => 'proceed',
            'body' => ['query' => ['terms' => [self::FIELD_PRODUCT_ID => array_values($productIds)]]],
        ]);
    }
}
