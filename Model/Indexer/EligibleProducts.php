<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Indexer;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;

/**
 * Selects the products that can appear in search results of a store.
 */
class EligibleProducts
{
    /**
     * @param CollectionFactory $collectionFactory
     * @param Visibility $visibility
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly Visibility $visibility
    ) {
    }

    /**
     * Return the subset of product IDs that are enabled, searchable and assigned to the store website.
     *
     * @param int[] $productIds
     * @param int $storeId
     * @return int[]
     */
    public function filter(array $productIds, int $storeId): array
    {
        if ($productIds === []) {
            return [];
        }

        $collection = $this->collectionFactory->create()
            ->setStoreId($storeId)
            ->addStoreFilter($storeId)
            ->addIdFilter($productIds)
            ->addAttributeToFilter('status', ['eq' => Status::STATUS_ENABLED])
            ->addAttributeToFilter('visibility', ['in' => $this->visibility->getVisibleInSearchIds()]);

        return array_map('intval', $collection->getAllIds());
    }
}
