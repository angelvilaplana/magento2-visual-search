<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Config\Source;

use Magento\Catalog\Model\Category as CategoryModel;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Lists every category below the root categories, labeled with its full path.
 */
class Category implements OptionSourceInterface
{
    private const PATH_SEPARATOR = ' > ';
    private const FIRST_STORE_LEVEL = 2;

    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    /**
     * Get the category options labeled with their full path.
     *
     * @return array<array<string,int|string>>
     */
    public function toOptionArray(): array
    {
        $collection = $this->collectionFactory->create()
            ->addAttributeToSelect('name')
            ->addAttributeToFilter('level', ['gteq' => self::FIRST_STORE_LEVEL])
            ->setOrder('path', 'ASC');

        $names = [];
        foreach ($collection as $category) {
            $names[(int) $category->getId()] = (string) $category->getName();
        }

        $options = [];
        foreach ($collection as $category) {
            $options[] = ['value' => (int) $category->getId(), 'label' => $this->getPathLabel($category, $names)];
        }

        return $options;
    }

    /**
     * Build a label with the names of the category and its store-level ancestors.
     *
     * @param CategoryModel $category
     * @param array<int,string> $names
     * @return string
     */
    private function getPathLabel(CategoryModel $category, array $names): string
    {
        $labels = [];
        foreach (array_map('intval', explode('/', (string) $category->getPath())) as $categoryId) {
            if (isset($names[$categoryId])) {
                $labels[] = $names[$categoryId];
            }
        }

        return implode(self::PATH_SEPARATOR, $labels);
    }
}
