<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\ResourceModel;

use Generator;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\MetadataPool;

/**
 * Reads the main image of catalog products and of their configurable children, attributed to the parent.
 *
 * Gallery detail shots (fabric, zippers, labels) are left out because they match unrelated products.
 */
class ProductImage
{
    private const IMAGE_ATTRIBUTE = 'image';
    private const NO_SELECTION = 'no_selection';
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param ResourceConnection $resourceConnection
     * @param MetadataPool $metadataPool
     * @param EavConfig $eavConfig
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly MetadataPool $metadataPool,
        private readonly EavConfig $eavConfig
    ) {
    }

    /**
     * Iterate over all product IDs in ascending batches.
     *
     * @param int $batchSize
     * @return Generator<int[]>
     */
    public function getProductIdBatches(int $batchSize): Generator
    {
        $connection = $this->resourceConnection->getConnection();
        $lastId = 0;
        do {
            $select = $connection->select()
                ->from($this->resourceConnection->getTableName('catalog_product_entity'), ['entity_id'])
                ->where('entity_id > ?', $lastId)
                ->order('entity_id ASC')
                ->limit($batchSize);
            $ids = array_map('intval', $connection->fetchCol($select));
            if ($ids !== []) {
                yield $ids;
                $lastId = end($ids);
            }
        } while (count($ids) === $batchSize);
    }

    /**
     * Get the IDs of the configurable products that contain any of the given products.
     *
     * @param int[] $productIds
     * @return int[]
     */
    public function getParentIds(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->distinct()
            ->from(['link' => $this->resourceConnection->getTableName('catalog_product_super_link')], [])
            ->join(
                ['parent' => $this->resourceConnection->getTableName('catalog_product_entity')],
                sprintf('parent.%s = link.parent_id', $this->getLinkField()),
                ['entity_id']
            )
            ->where('link.product_id IN (?)', $productIds);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Get the main image files of each product, including the main images of its configurable children.
     *
     * @param int[] $productIds
     * @return array<int, string[]>
     */
    public function getImageFiles(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select();
        $select->union([$this->selectOwnImages($productIds), $this->selectChildrenImages($productIds)]);

        $files = [];
        foreach ($connection->fetchAll($select) as $row) {
            $files[(int) $row['product_id']][] = (string) $row['file'];
        }

        return $files;
    }

    /**
     * Build the query for the main image of the products.
     *
     * @param int[] $productIds
     * @return Select
     */
    private function selectOwnImages(array $productIds): Select
    {
        return $this->selectMainImage('product')
            ->columns(['product_id' => 'product.entity_id'])
            ->where('product.entity_id IN (?)', $productIds);
    }

    /**
     * Build the query for the main image of configurable children, attributed to the parent product.
     *
     * @param int[] $productIds
     * @return Select
     */
    private function selectChildrenImages(array $productIds): Select
    {
        return $this->selectMainImage('child')
            ->columns(['product_id' => 'parent.entity_id'])
            ->join(
                ['link' => $this->resourceConnection->getTableName('catalog_product_super_link')],
                'link.product_id = child.entity_id',
                []
            )
            ->join(
                ['parent' => $this->resourceConnection->getTableName('catalog_product_entity')],
                sprintf('parent.%s = link.parent_id', $this->getLinkField()),
                []
            )
            ->where('parent.entity_id IN (?)', $productIds);
    }

    /**
     * Build the base query for the default-scope main image of the products aliased as given.
     *
     * @param string $productAlias
     * @return Select
     */
    private function selectMainImage(string $productAlias): Select
    {
        $linkField = $this->getLinkField();
        $attributeId = (int) $this->eavConfig->getAttribute(Product::ENTITY, self::IMAGE_ATTRIBUTE)->getId();

        return $this->resourceConnection->getConnection()->select()
            ->from(
                ['image' => $this->resourceConnection->getTableName('catalog_product_entity_varchar')],
                ['file' => 'image.value']
            )
            ->join(
                [$productAlias => $this->resourceConnection->getTableName('catalog_product_entity')],
                sprintf('%1$s.%2$s = image.%2$s', $productAlias, $linkField),
                []
            )
            ->where('image.attribute_id = ?', $attributeId)
            ->where('image.store_id = ?', self::DEFAULT_STORE_ID)
            ->where('image.value IS NOT NULL')
            ->where('image.value <> ?', self::NO_SELECTION);
    }

    /**
     * Get the column linking product rows to their EAV data (entity_id or row_id).
     *
     * @return string
     */
    private function getLinkField(): string
    {
        return $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
    }
}
