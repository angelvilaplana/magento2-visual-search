<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

class ProductCategory
{
    /**
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * Get the IDs of the categories each product is assigned to.
     *
     * @param int[] $productIds
     * @return array<int, int[]>
     */
    public function getCategoryIds(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(
                $this->resourceConnection->getTableName('catalog_category_product'),
                ['product_id', 'category_id']
            )
            ->where('product_id IN (?)', $productIds);

        $categoryIds = [];
        foreach ($connection->fetchAll($select) as $row) {
            $categoryIds[(int) $row['product_id']][] = (int) $row['category_id'];
        }

        return $categoryIds;
    }
}
