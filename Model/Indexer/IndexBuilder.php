<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Indexer;

use AngelVilaplana\VisualSearch\Model\EnabledStores;
use AngelVilaplana\VisualSearch\Model\Index\IndexManager;
use AngelVilaplana\VisualSearch\Model\ResourceModel\ProductImage;
use AngelVilaplana\VisualSearch\Model\Search\LabelCacheWarmer;
use Magento\Framework\Exception\LocalizedException;

class IndexBuilder
{
    private const PRODUCT_BATCH_SIZE = 100;

    /**
     * @param DocumentBuilder $documentBuilder
     * @param IndexManager $indexManager
     * @param ProductImage $productImage
     * @param EnabledStores $enabledStores
     * @param LabelCacheWarmer $labelCacheWarmer
     */
    public function __construct(
        private readonly DocumentBuilder $documentBuilder,
        private readonly IndexManager $indexManager,
        private readonly ProductImage $productImage,
        private readonly EnabledStores $enabledStores,
        private readonly LabelCacheWarmer $labelCacheWarmer
    ) {
    }

    /**
     * Rebuild the index of every enabled store into new indices and publish them when complete.
     *
     * The live indices keep serving searches until the rebuild succeeds; partial indices are removed on failure.
     *
     * @return void
     * @throws LocalizedException
     * @throws \Exception
     */
    public function rebuildAll(): void
    {
        $storeIds = $this->enabledStores->getIds();
        if ($storeIds === []) {
            return;
        }

        $indices = [];
        try {
            $dimension = null;
            foreach ($this->productImage->getProductIdBatches(self::PRODUCT_BATCH_SIZE) as $productIds) {
                foreach ($this->documentBuilder->build($productIds, $storeIds) as $storeId => $documents) {
                    if ($documents === []) {
                        continue;
                    }
                    $dimension ??= count($documents[0][IndexManager::FIELD_EMBEDDING]);
                    $indices[$storeId] ??= $this->indexManager->createIndex($storeId, $dimension);
                    $this->indexManager->addDocuments($indices[$storeId], $documents);
                }
            }

            if ($dimension === null) {
                return;
            }

            foreach ($storeIds as $storeId) {
                $indices[$storeId] ??= $this->indexManager->createIndex($storeId, $dimension);
            }
        } catch (\Exception $exception) {
            foreach ($indices as $index) {
                $this->indexManager->deleteIndex($index);
            }
            throw $exception;
        }

        foreach ($indices as $storeId => $index) {
            $this->indexManager->publish($storeId, $index);
        }

        $this->labelCacheWarmer->execute();
    }

    /**
     * Refresh the documents of the given products, and of their parents, in the live indices.
     *
     * @param int[] $productIds
     * @return void
     * @throws LocalizedException
     */
    public function rebuildProducts(array $productIds): void
    {
        $storeIds = array_values(array_filter(
            $this->enabledStores->getIds(),
            fn (int $storeId): bool => $this->indexManager->isLive($storeId)
        ));
        if ($storeIds === []) {
            return;
        }

        $productIds = array_unique(array_merge($productIds, $this->productImage->getParentIds($productIds)));
        foreach (array_chunk($productIds, self::PRODUCT_BATCH_SIZE) as $batch) {
            $documentsByStore = $this->documentBuilder->build($batch, $storeIds);
            foreach ($storeIds as $storeId) {
                $this->indexManager->deleteProducts($storeId, $batch);
                $this->indexManager->addDocuments(
                    $this->indexManager->getAlias($storeId),
                    $documentsByStore[$storeId] ?? []
                );
            }
        }
    }
}
