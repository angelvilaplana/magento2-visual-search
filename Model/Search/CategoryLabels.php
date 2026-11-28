<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Search;

use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Provides the category names an image can be recognized as, with the IDs of the categories sharing each name.
 */
class CategoryLabels
{
    /**
     * @var array<int,array<string,int[]>>
     */
    private array $labels = [];

    /**
     * @param CollectionFactory $collectionFactory
     * @param StoreManagerInterface $storeManager
     * @param Config $config
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly Config $config
    ) {
    }

    /**
     * Get the category IDs grouped by store-level category name.
     *
     * @param int $storeId
     * @return array<string, int[]>
     * @throws LocalizedException
     */
    public function getLabels(int $storeId): array
    {
        return $this->labels[$storeId] ??= $this->loadLabels($storeId);
    }

    /**
     * Get the category names of the store as strings; PHP turns numeric array keys into integers.
     *
     * @param int $storeId
     * @return string[]
     * @throws LocalizedException
     */
    public function getNames(int $storeId): array
    {
        return array_map('strval', array_keys($this->getLabels($storeId)));
    }

    /**
     * Load the category IDs grouped by store-level category name.
     *
     * @param int $storeId
     * @return array<string, int[]>
     * @throws LocalizedException
     */
    private function loadLabels(int $storeId): array
    {
        $store = $this->storeManager->getStore($storeId);
        $rootCategoryId = (int) $this->storeManager->getGroup((string) $store->getStoreGroupId())->getRootCategoryId();

        $collection = $this->collectionFactory->create();
        $collection->setStoreId($storeId);
        $collection->addAttributeToSelect('name');
        $collection->addIsActiveFilter();
        $collection->addPathsFilter(sprintf('%d/%d/', Category::TREE_ROOT_ID, $rootCategoryId));

        $categoryIds = $this->config->getRecognitionCategoryIds($storeId);
        if ($categoryIds !== []) {
            $collection->addIdFilter($categoryIds);
        } else {
            $collection->addFieldToFilter('children_count', ['eq' => 0]);
        }

        $labels = [];
        foreach ($collection as $category) {
            $name = trim((string) $category->getName());
            if ($name !== '') {
                $labels[$name][] = (int) $category->getId();
            }
        }
        ksort($labels);

        return $labels;
    }
}
